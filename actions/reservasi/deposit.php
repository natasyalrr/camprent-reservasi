<?php
/**
 * Staff/Admin mencatat atau mengubah deposit jaminan sebuah reservasi.
 * Field POST: csrf, id (booking), amount (rupiah), note (opsional).
 * Hanya untuk reservasi confirmed/rented. Deposit yang sudah dipotong atau
 * dikembalikan tidak dapat diubah.
 */
require_once __DIR__ . '/../../includes/staff_remaining.php';
remaining_post(['staff', 'admin']);

$user = current_user();
$back = staff_reservation_detail_back();

remaining_run($back, function (PDO $pdo) use ($user): string {
    $id = remaining_id();
    $note = remaining_input('note');
    $raw = remaining_input('amount');
    if (!ctype_digit($raw) || (int) $raw < 1 || (int) $raw > 10000000) {
        throw new DomainException('Masukkan nominal Rp1 sampai Rp10.000.000 dalam angka tanpa titik atau koma.');
    }
    if (mb_strlen($note) > 300) {
        throw new DomainException('Catatan maksimal 300 karakter.');
    }
    $amount = (int) $raw;

    $stmt = $pdo->prepare('SELECT id, booking_status, payment_status, end_date FROM bookings WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $booking = $stmt->fetch();
    if (!$booking) {
        throw new DomainException('Reservasi tidak ditemukan.');
    }
    if (!in_array($booking['booking_status'], ['confirmed', 'rented'], true)) {
        throw new DomainException('Deposit hanya dapat dicatat untuk reservasi yang dikonfirmasi atau sedang disewa.');
    }
    if ($booking['payment_status'] !== 'paid') {
        throw new DomainException(
            'Deposit hanya dapat dicatat atau diubah setelah pembayaran sewa lunas.'
        );
    }
    // Alat yang masih di tangan penyewa dapat dikembalikan terlambat.
    if ($booking['booking_status'] === 'confirmed' && $booking['end_date'] < date('Y-m-d')) {
        throw new DomainException('Jadwal pengambilan telah berakhir. Deposit tidak dapat diubah.');
    }
    if (staff_has_active_cancellation($pdo, $id)) {
        throw new DomainException('Selesaikan pengajuan pembatalan sebelum mengubah deposit.');
    }

    $stmt = $pdo->prepare("SELECT * FROM deposit_records WHERE booking_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE");
    $stmt->execute([$id]);
    $dep = $stmt->fetch();

    if ($dep && $dep['deposit_status'] === 'received' && (float) $dep['deduction_amount'] == 0.0 && (float) $dep['refund_amount'] == 0.0) {
        $pdo->prepare('UPDATE deposit_records SET deposit_amount = ?, processed_by = ?, notes = ? WHERE id = ?')
            ->execute([$amount, $user['id'], $note !== '' ? $note : $dep['notes'], $dep['id']]);
        log_action($pdo, 'deposit.updated', 'deposit_records', (int) $dep['id'],
            ['deposit_amount' => (float) $dep['deposit_amount']], ['deposit_amount' => $amount, 'booking_id' => $id]);
        return 'Deposit diperbarui menjadi Rp' . number_format($amount, 0, ',', '.') . '.';
    }
    if ($dep && $dep['deposit_status'] !== 'pending') {
        throw new DomainException('Deposit reservasi ini sudah diproses dan tidak dapat diubah.');
    }

    if ($dep && $dep['deposit_status'] === 'pending') {
        $pdo->prepare("UPDATE deposit_records SET deposit_amount = ?, deposit_status = 'received', received_at = NOW(), processed_by = ?, notes = ? WHERE id = ?")
            ->execute([$amount, $user['id'], $note !== '' ? $note : null, $dep['id']]);
        $depId = (int) $dep['id'];
    } else {
        $pdo->prepare("INSERT INTO deposit_records (booking_id, deposit_amount, deposit_status, received_at, processed_by, notes) VALUES (?, ?, 'received', NOW(), ?, ?)")
            ->execute([$id, $amount, $user['id'], $note !== '' ? $note : null]);
        $depId = (int) $pdo->lastInsertId();
    }
    log_action($pdo, 'deposit.received', 'deposit_records', $depId, null, ['deposit_amount' => $amount, 'booking_id' => $id]);
    return 'Deposit Rp' . number_format($amount, 0, ',', '.') . ' dicatat sebagai diterima.';
});
