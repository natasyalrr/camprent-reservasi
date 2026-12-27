<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/**
 * Mengambil ID pengguna dari sesi login.
 * ID pengguna tidak boleh berasal dari input formulir.
 */
function history_user_id(): int
{
    $user = current_user();

    if (
        !$user ||
        ($user['role'] ?? '') !== 'user' ||
        (int) ($user['id'] ?? 0) <= 0
    ) {
        throw new DomainException(
            'Silakan login sebagai pengguna.'
        );
    }

    $stmt = db()->prepare("
        SELECT id
        FROM users
        WHERE id = ?
          AND role = 'user'
          AND is_active = 1
    ");

    $stmt->execute([$user['id']]);

    if (!$stmt->fetch()) {
        throw new DomainException(
            'Akun pengguna tidak tersedia.'
        );
    }

    return (int) $user['id'];
}

/**
 * Mengambil seluruh riwayat reservasi
 * milik pengguna yang sedang login.
 *
 * Mendukung filter status reservasi.
 */
function history_bookings(
    ?string $status = null,
    ?int $bookingId = null
): array {
    $userId = history_user_id();

    $allowedStatuses = [
        'pending',
        'confirmed',
        'rented',
        'rejected',
        'cancelled',
        'completed'
    ];

    if (
        $status !== null &&
        !in_array($status, $allowedStatuses, true)
    ) {
        throw new DomainException(
            'Filter status tidak valid.'
        );
    }

    $sql = "
        SELECT
            b.*,
            bc.city AS basecamp_city,
            bc.branch_name AS basecamp_name,
            bc.address AS basecamp_address,

            c.id AS cancellation_id,
            c.status AS cancellation_status,
            c.reason AS cancellation_reason,
            c.refund_amount,
            c.refund_status,

            CASE
                WHEN b.booking_status IN (
                    'pending', 'confirmed'
                )
                AND NOT EXISTS (
                    SELECT 1
                    FROM cancellations cx
                    WHERE cx.booking_id = b.id
                      AND cx.status IN (
                          'pending', 'approved'
                      )
                )
                THEN 1
                ELSE 0
            END AS can_cancel

        FROM bookings b

        INNER JOIN basecamps bc
            ON bc.id = b.basecamp_id

        LEFT JOIN cancellations c
            ON c.id = (
                SELECT c2.id
                FROM cancellations c2
                WHERE c2.booking_id = b.id
                ORDER BY c2.id DESC
                LIMIT 1
            )

        WHERE b.user_id = ?
    ";

    $params = [$userId];

    if ($status !== null) {
        $sql .= " AND b.booking_status = ?";
        $params[] = $status;
    }

    if ($bookingId !== null) {
        $sql .= " AND b.id = ?";
        $params[] = $bookingId;
    }

    $sql .= " ORDER BY b.created_at DESC, b.id DESC";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    $bookings = $stmt->fetchAll();

    foreach ($bookings as &$booking) {
        $booking['can_cancel'] =
        (bool) $booking['can_cancel']
        && $booking['end_date'] >= date('Y-m-d');
    }

    unset($booking);

    return $bookings;
}

/**
 * Mengambil detail reservasi beserta barang,
 * pembayaran, pembatalan, deposit, pengembalian, dan klaim ganti rugi.
 *
 * Reservasi milik pengguna lain tidak dapat diakses.
 */
function history_booking_detail(
    int $bookingId
): ?array {
    if ($bookingId <= 0) {
        return null;
    }

    $bookings = history_bookings(null, $bookingId);

    if (!$bookings) {
        return null;
    }

    $booking = $bookings[0];
    $pdo = db();

    // Detail alat dan paket yang disewa.
    $stmt = $pdo->prepare("
        SELECT
            id,
            equipment_id,
            package_id,
            item_name,
            quantity,
            daily_rate,
            subtotal
        FROM booking_items
        WHERE booking_id = ?
        ORDER BY id ASC
    ");

    $stmt->execute([$bookingId]);

    $booking['items'] = $stmt->fetchAll();

    // Riwayat pembayaran.
    $stmt = $pdo->prepare("
        SELECT
            payment_code,
            payment_method,
            amount,
            payment_status,
            paid_at,
            notes,
            created_at
        FROM payments
        WHERE booking_id = ?
        ORDER BY id DESC
    ");

    $stmt->execute([$bookingId]);

    $booking['payments'] = $stmt->fetchAll();

    // Riwayat pengajuan pembatalan.
    $stmt = $pdo->prepare("
        SELECT
            id,
            reason,
            status,
            refund_amount,
            refund_status,
            refund_notes,
            reviewed_at,
            created_at
        FROM cancellations
        WHERE booking_id = ?
        ORDER BY id DESC
    ");

    $stmt->execute([$bookingId]);

    $booking['cancellations'] = $stmt->fetchAll();

    // Informasi deposit dan pengembalian deposit.
    $stmt = $pdo->prepare("
        SELECT
            deposit_amount,
            deduction_amount,
            refund_amount,
            deposit_status,
            received_at,
            refunded_at
        FROM deposit_records
        WHERE booking_id = ?
        ORDER BY id DESC
    ");

    $stmt->execute([$bookingId]);

    $booking['deposits'] = $stmt->fetchAll();

    // Hasil pengembalian hanya untuk reservasi milik akun aktif.
    $stmt = $pdo->prepare("
        SELECT r.id, r.returned_at, r.return_status
        FROM returns r
        INNER JOIN bookings b ON b.id = r.booking_id
        WHERE r.booking_id = ? AND b.user_id = ?
    ");
    $stmt->execute([$bookingId, (int) $booking['user_id']]);
    $booking['return'] = $stmt->fetch() ?: null;

    // Nominal replacement_amount adalah sisa klaim setelah potongan deposit.
    $stmt = $pdo->prepare("
        SELECT d.damage_type, d.quantity, d.description,
               d.replacement_amount, d.compensation_status, d.resolved_at,
               e.name AS equipment_name
        FROM damage_reports d
        INNER JOIN returns r ON r.id = d.return_id
        INNER JOIN bookings b ON b.id = r.booking_id
        INNER JOIN equipment e ON e.id = d.equipment_id
        WHERE r.booking_id = ? AND b.user_id = ?
        ORDER BY d.id ASC
    ");
    $stmt->execute([$bookingId, (int) $booking['user_id']]);
    $booking['damage_reports'] = $stmt->fetchAll();

    return $booking;
}

/**
 * Ringkasan jumlah reservasi berdasarkan status.
 */
function history_summary(): array
{
    $userId = history_user_id();

    $summary = [
        'total' => 0,
        'pending' => 0,
        'confirmed' => 0,
        'rented' => 0,
        'rejected' => 0,
        'cancelled' => 0,
        'completed' => 0
    ];

    $stmt = db()->prepare("
        SELECT
            booking_status,
            COUNT(*) AS total
        FROM bookings
        WHERE user_id = ?
        GROUP BY booking_status
    ");

    $stmt->execute([$userId]);

    foreach ($stmt->fetchAll() as $row) {
        $status = $row['booking_status'];
        $total = (int) $row['total'];

        $summary[$status] = $total;
        $summary['total'] += $total;
    }

    return $summary;
}

/**
 * Label status reservasi dalam bahasa Indonesia.
 */
function history_booking_label(string $status): string
{
    return [
        'pending' => 'Menunggu Konfirmasi',
        'confirmed' => 'Dikonfirmasi',
        'rented' => 'Sedang Disewa',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
        'completed' => 'Selesai'
    ][$status] ?? $status;
}

/**
 * Label status pembayaran.
 */
function history_payment_label(string $status): string
{
    return [
        'unpaid' => 'Belum Dibayar',
        'pending' => 'Menunggu Pembayaran',
        'paid' => 'Lunas',
        'failed' => 'Gagal',
        'refunded' => 'Dana Dikembalikan'
    ][$status] ?? $status;
}

/**
 * Label status pengajuan pembatalan.
 */
function history_cancellation_label(
    ?string $status
): string {
    return [
        'pending' => 'Menunggu Persetujuan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak'
    ][$status ?? ''] ?? 'Tidak Ada Pengajuan';
}
