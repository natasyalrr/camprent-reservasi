<?php
require_once __DIR__ . '/staff_remaining.php';

function staff_report_data(
    string $from,
    string $to,
    string $basecamp = '',
    string $category = ''
): array {

    remaining_role(['staff', 'admin']);

    // Validasi periode.
    foreach ([$from, $to] as $date) {

        $valid = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if (!$valid || $valid->format('Y-m-d') !== $date) {
            throw new DomainException('Tanggal tidak valid.');
        }
    }

    if ($from > $to) {
        throw new DomainException('Periode tidak valid.');
    }

    $pdo = db();

    // Validasi basecamp.
    if ($basecamp !== '') {

        $stmt = $pdo->prepare(
            'SELECT id FROM basecamps WHERE id = ?'
        );

        $stmt->execute([$basecamp]);

        if (!$stmt->fetchColumn()) {
            throw new DomainException('Basecamp tidak ditemukan.');
        }
    }

    // Validasi kategori alat (opsional, hanya memengaruhi data stok).
    if ($category !== '') {

        $stmt = $pdo->prepare(
            'SELECT id FROM categories WHERE id = ?'
        );

        $stmt->execute([$category]);

        if (!ctype_digit($category) || !$stmt->fetchColumn()) {
            throw new DomainException('Kategori tidak ditemukan.');
        }
    }

    // Ringkasan booking harian.
    $stmt = $pdo->prepare("
        SELECT
            DATE(b.created_at) AS day,
            COUNT(*) AS bookings,
            COALESCE(SUM(
                CASE
                    WHEN b.payment_status = 'paid'
                    AND b.booking_status NOT IN ('cancelled', 'rejected')
                    THEN b.total_amount
                    ELSE 0
                END
            ), 0) AS paid_amount
        FROM bookings b
        WHERE b.created_at >= ?
          AND b.created_at < DATE_ADD(?, INTERVAL 1 DAY)
          AND (? = '' OR b.basecamp_id = ?)
        GROUP BY DATE(b.created_at)
        ORDER BY day
    ");

    $stmt->execute([$from, $to, $basecamp, $basecamp]);

    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Ringkasan pembatalan.
    $stmt = $pdo->prepare("
        SELECT
            c.status,
            COUNT(*) AS total,
            COALESCE(SUM(c.refund_amount), 0) AS refund_amount
        FROM cancellations c
        JOIN bookings b ON b.id = c.booking_id
        WHERE c.created_at >= ?
          AND c.created_at < DATE_ADD(?, INTERVAL 1 DAY)
          AND (? = '' OR b.basecamp_id = ?)
        GROUP BY c.status
        ORDER BY c.status
    ");

    $stmt->execute([$from, $to, $basecamp, $basecamp]);

    $cancellations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Kondisi stok saat ini.
    $stmt = $pdo->prepare("
        SELECT
            e.name,
            s.basecamp_id,
            s.total_units,
            s.unavailable_units,
            s.total_units - s.unavailable_units AS serviceable_units
        FROM equipment_stocks s
        JOIN equipment e ON e.id = s.equipment_id
        WHERE (? = '' OR s.basecamp_id = ?)
          AND (? = '' OR e.category_id = ?)
        ORDER BY e.name, s.basecamp_id
    ");

    $stmt->execute([$basecamp, $basecamp, $category, $category]);

    $stock = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Distribusi status booking.
    $stmt = $pdo->prepare("
        SELECT
            b.booking_status AS status,
            COUNT(*) AS total
        FROM bookings b
        WHERE b.created_at >= ?
          AND b.created_at < DATE_ADD(?, INTERVAL 1 DAY)
          AND (? = '' OR b.basecamp_id = ?)
        GROUP BY b.booking_status
    ");

    $stmt->execute([$from, $to, $basecamp, $basecamp]);

    $statuses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Rincian pembayaran dan durasi.
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total_bookings,
            COALESCE(AVG(b.total_days), 0) AS avg_days,
            COALESCE(SUM(
                CASE
                    WHEN b.payment_status = 'paid'
                    AND b.booking_status NOT IN ('cancelled', 'rejected')
                    THEN 1
                    ELSE 0
                END
            ), 0) AS paid_count
        FROM bookings b
        WHERE b.created_at >= ?
          AND b.created_at < DATE_ADD(?, INTERVAL 1 DAY)
          AND (? = '' OR b.basecamp_id = ?)
    ");

    $stmt->execute([$from, $to, $basecamp, $basecamp]);

    $metrics = $stmt->fetch(PDO::FETCH_ASSOC);

    // Refund yang benar-benar berstatus processed.
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(c.refund_amount), 0)
        FROM cancellations c
        JOIN bookings b ON b.id = c.booking_id
        WHERE c.created_at >= ?
          AND c.created_at < DATE_ADD(?, INTERVAL 1 DAY)
          AND c.refund_status = 'processed'
          AND (? = '' OR b.basecamp_id = ?)
    ");

    $stmt->execute([$from, $to, $basecamp, $basecamp]);

    $processedRefund = (float) $stmt->fetchColumn();

    return compact(
        'bookings',
        'cancellations',
        'stock',
        'statuses',
        'metrics',
        'processedRefund'
    );
}
