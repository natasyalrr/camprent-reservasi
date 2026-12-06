<?php

declare(strict_types=1);

require_once __DIR__ . '/catalog.php';

/**
 * Validasi tanggal penyewaan dan basecamp.
 */
function availability_context(
    string $basecampId,
    string $startDate,
    string $endDate
): array {
    $timezone = new DateTimeZone('Asia/Jakarta');

    $start = DateTimeImmutable::createFromFormat(
        '!Y-m-d', $startDate, $timezone
    );

    $end = DateTimeImmutable::createFromFormat(
        '!Y-m-d', $endDate, $timezone
    );

    if (
        $start === false ||
        $end === false ||
        $start->format('Y-m-d') !== $startDate ||
        $end->format('Y-m-d') !== $endDate
    ) {
        throw new DomainException(
            'Format tanggal tidak valid.'
        );
    }

    $today = new DateTimeImmutable('today', $timezone);

    if ($start < $today) {
        throw new DomainException(
            'Tanggal mulai tidak boleh sebelum hari ini.'
        );
    }

    if ($end < $start) {
        throw new DomainException(
            'Tanggal selesai tidak valid.'
        );
    }

    $totalDays = (int) $start->diff($end)->days + 1;

    if ($totalDays > 14) {
        throw new DomainException(
            'Durasi penyewaan maksimal 14 hari.'
        );
    }

    $stmt = db()->prepare("
        SELECT id
        FROM basecamps
        WHERE id = ?
          AND is_active = 1
    ");

    $stmt->execute([$basecampId]);

    if (!$stmt->fetch()) {
        throw new DomainException(
            'Basecamp tidak tersedia.'
        );
    }

    return [
        'basecamp_id' => $basecampId,
        'start' => $start,
        'end' => $end,
        'total_days' => $totalDays
    ];
}

/**
 * Menghitung stok alat setiap hari.
 * Digunakan untuk alat satuan maupun paket.
 */
function availability_calculate_equipment(
    string $equipmentId,
    array $context
): array {
    $basecampId = $context['basecamp_id'];
    $start = $context['start'];
    $end = $context['end'];

    $stmt = db()->prepare("
        SELECT total_units, unavailable_units
        FROM equipment_stocks
        WHERE equipment_id = ?
          AND basecamp_id = ?
    ");

    $stmt->execute([
        $equipmentId,
        $basecampId
    ]);

    $stock = $stmt->fetch();

    $totalUnits = (int) ($stock['total_units'] ?? 0);

    $unavailableUnits = (int) (
        $stock['unavailable_units'] ?? 0
    );

    $usableUnits = max(
        0, $totalUnits - $unavailableUnits
    );

    // Mengambil reservasi alat satuan dan paket
    // yang bertabrakan dengan rentang tanggal sewa.
    $stmt = db()->prepare("
        SELECT
            b.start_date,
            b.end_date,
            bi.quantity AS reserved_units
        FROM booking_items bi
        JOIN bookings b ON b.id = bi.booking_id
        WHERE bi.equipment_id = ?
          AND b.basecamp_id = ?
          AND b.booking_status IN (
              'pending', 'confirmed', 'rented'
          )
          AND b.start_date <= ?
          AND b.end_date >= ?

        UNION ALL

        SELECT
            b.start_date,
            b.end_date,
            bi.quantity * pi.quantity AS reserved_units
        FROM booking_items bi
        JOIN bookings b ON b.id = bi.booking_id
        JOIN package_items pi
            ON pi.package_id = bi.package_id
        WHERE pi.equipment_id = ?
          AND b.basecamp_id = ?
          AND b.booking_status IN (
              'pending', 'confirmed', 'rented'
          )
          AND b.start_date <= ?
          AND b.end_date >= ?
    ");

    $params = [
        $equipmentId,
        $basecampId,
        $end->format('Y-m-d'),
        $start->format('Y-m-d')
    ];

    $stmt->execute(
        array_merge($params, $params)
    );

    $reservations = $stmt->fetchAll();

    $dailyStocks = [];
    $minimumAvailable = $usableUnits;

    for (
        $day = $start;
        $day <= $end;
        $day = $day->modify('+1 day')
    ) {
        $date = $day->format('Y-m-d');
        $reservedUnits = 0;

        foreach ($reservations as $reservation) {
            if (
                $reservation['start_date'] <= $date &&
                $reservation['end_date'] >= $date
            ) {
                $reservedUnits += (int)
                    $reservation['reserved_units'];
            }
        }

        $availableUnits = max(
            0, $usableUnits - $reservedUnits
        );

        $minimumAvailable = min(
            $minimumAvailable,
            $availableUnits
        );

        $dailyStocks[] = [
            'date' => $date,
            'reserved_units' => $reservedUnits,
            'available_units' => $availableUnits
        ];
    }

    return [
        'equipment_id' => $equipmentId,
        'basecamp_id' => $basecampId,
        'start_date' => $start->format('Y-m-d'),
        'end_date' => $end->format('Y-m-d'),
        'total_days' => $context['total_days'],
        'total_units' => $totalUnits,
        'unavailable_units' => $unavailableUnits,
        'available_units' => $minimumAvailable,
        'daily_stocks' => $dailyStocks
    ];
}

/**
 * Informasi ketersediaan alat satuan.
 */
function availability_equipment(
    string $equipmentId,
    string $basecampId,
    string $startDate,
    string $endDate
): array {
    $equipment = catalog_equipment(
        null, '', $equipmentId
    );

    if (!$equipment) {
        throw new DomainException(
            'Alat tidak tersedia.'
        );
    }

    $context = availability_context(
        $basecampId,
        $startDate,
        $endDate
    );

    return availability_calculate_equipment(
        $equipmentId,
        $context
    );
}

/**
 * Menghitung jumlah paket yang dapat disewa
 * berdasarkan seluruh komponen alat.
 */
function availability_package(
    string $packageId,
    string $basecampId,
    string $startDate,
    string $endDate
): array {
    $package = catalog_package_detail($packageId);

    if ($package === null || !$package['items']) {
        throw new DomainException(
            'Paket tidak tersedia.'
        );
    }

    $context = availability_context(
        $basecampId,
        $startDate,
        $endDate
    );

    $availablePackages = PHP_INT_MAX;
    $components = [];

    foreach ($package['items'] as $item) {
        $requiredQuantity = (int) $item['quantity'];

        if ($requiredQuantity <= 0) {
            throw new DomainException(
                'Jumlah komponen paket tidak valid.'
            );
        }

        $stock = availability_calculate_equipment(
            $item['equipment_id'],
            $context
        );

        $possiblePackages = intdiv(
            $stock['available_units'],
            $requiredQuantity
        );

        $availablePackages = min(
            $availablePackages,
            $possiblePackages
        );

        $components[] = [
            'equipment_id' => $item['equipment_id'],
            'name' => $item['name'],
            'required_quantity' => $requiredQuantity,
            'available_units' => $stock['available_units'],
            'possible_packages' => $possiblePackages
        ];
    }

    return [
        'package_id' => $packageId,
        'package_name' => $package['name'],
        'basecamp_id' => $basecampId,
        'start_date' => $startDate,
        'end_date' => $endDate,
        'total_days' => $context['total_days'],
        'available_units' => $availablePackages,
        'components' => $components
    ];
}
