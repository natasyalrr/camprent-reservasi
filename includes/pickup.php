<?php

declare(strict_types=1);

require_once __DIR__ . '/booking_history.php';

/**
 * Memeriksa kode booking milik pengguna
 * yang sedang login.
 */
function pickup_find_booking(
    string $bookingCode
): ?array {
    $userId = history_user_id();

    $bookingCode = strtoupper(trim($bookingCode));

    if (
        $bookingCode === '' ||
        strlen($bookingCode) > 32 ||
        !preg_match('/^[A-Z0-9-]+$/', $bookingCode)
    ) {
        return null;
    }

    $stmt = db()->prepare("
        SELECT
            b.id,
            b.booking_code,
            b.user_id,
            b.renter_name,
            b.start_date,
            b.end_date,
            b.total_days,
            b.total_amount,
            b.booking_status,
            b.payment_status,

            bc.city AS basecamp_city,
            bc.branch_name AS basecamp_name,
            bc.address AS basecamp_address,
            bc.opening_hours,
            bc.phone AS basecamp_phone,

            p.pickup_code,
            p.pickup_status,
            p.picked_up_at,
            p.checklist_confirmed,

            EXISTS (
                SELECT 1
                FROM cancellations c
                WHERE c.booking_id = b.id
                  AND c.status IN (
                      'pending', 'approved'
                  )
            ) AS has_cancellation

        FROM bookings b

        INNER JOIN basecamps bc
            ON bc.id = b.basecamp_id

        LEFT JOIN pickup_records p
            ON p.booking_id = b.id

        WHERE b.booking_code = ?
          AND b.user_id = ?

        LIMIT 1
    ");

    $stmt->execute([
        $bookingCode,
        $userId
    ]);

    $booking = $stmt->fetch();

    return $booking ?: null;
}

/**
 * Memeriksa kelayakan kartu pengambilan.
 *
 * Pemeriksaan ini tidak mengubah status booking
 * dan tidak melakukan serah terima alat.
 */
function pickup_check_eligibility(
    array $booking
): array {
    if (
        ($booking['pickup_status'] ?? null)
            === 'handed_over'
    ) {
        return [
            'eligible' => false,
            'message' => 'Alat sudah diserahkan.'
        ];
    }

    if (
        ($booking['booking_status'] ?? '')
            !== 'confirmed'
    ) {
        return [
            'eligible' => false,
            'message' =>
                'Reservasi belum siap untuk pengambilan.'
        ];
    }

    if (
        ($booking['payment_status'] ?? '')
            !== 'paid'
    ) {
        return [
            'eligible' => false,
            'message' =>
                'Pembayaran belum lunas.'
        ];
    }

    if (!empty($booking['has_cancellation'])) {
        return [
            'eligible' => false,
            'message' =>
                'Reservasi memiliki pengajuan pembatalan aktif.'
        ];
    }

    return [
        'eligible' => true,
        'message' =>
            'Kartu dapat ditampilkan untuk verifikasi staff.'
    ];
}

/**
 * Verifikasi kode booking dan menyediakan
 * data kartu pengambilan.
 */
function pickup_verify_code(
    string $bookingCode
): array {
    $booking = pickup_find_booking($bookingCode);

    if ($booking === null) {
        return [
            'valid' => false,
            'eligible' => false,
            'message' =>
                'Kode booking tidak ditemukan.',
            'booking' => null
        ];
    }

    $eligibility = pickup_check_eligibility(
        $booking
    );

    // Mengambil detail barang milik pengguna.
    $stmt = db()->prepare("
        SELECT
            item_name,
            equipment_id,
            package_id,
            quantity
        FROM booking_items
        WHERE booking_id = ?
        ORDER BY id ASC
    ");

    $stmt->execute([$booking['id']]);

    $booking['items'] = $stmt->fetchAll();

    $booking['has_cancellation'] =
        (bool) $booking['has_cancellation'];

    $booking['checklist_confirmed'] =
        (bool) $booking['checklist_confirmed'];

    // Kode pengambilan terpisah hanya ditampilkan
    // jika sudah ada dan reservasi memenuhi syarat.
    if (!$eligibility['eligible']) {
        $booking['pickup_code'] = null;
    }

    return [
        'valid' => true,
        'eligible' => $eligibility['eligible'],
        'message' => $eligibility['message'],
        'booking' => $booking
    ];
}
