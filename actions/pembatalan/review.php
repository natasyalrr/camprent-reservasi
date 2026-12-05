<?php
/**
 * Staff approve/reject pembatalan.
 * approved → booking cancelled, stok lepas (otomatis, karena hanya booking aktif yang menahan stok),
 *            refund/deposit dicatat; rejected → booking tetap berjalan. Semua tercatat di audit_logs.
 *
 * Field POST: csrf, id, decision (approve|reject), note (wajib untuk reject),
 *             refund_amount (kosong = batas pembayaran lunas tercatat), refund_processed (1 = sudah diproses)
 */
require_once __DIR__ . '/../../includes/staff_remaining.php';
remaining_post(['staff', 'admin']);

$pdo  = db();
$user = current_user();
$back = 'staff/pembatalan.php';

function review_fail(string $message, string $back): never
{
    staff_flash($message, 'error');
    redirect($back);
}

try {
    $id = remaining_id();
    $decision = remaining_input('decision');
    $note = remaining_input('note');
    $processed = remaining_input('refund_processed') === '1';
    $refundInput = remaining_input('refund_amount');
} catch (DomainException $e) {
    review_fail($e->getMessage(), $back);
}

if ($id <= 0) {
    review_fail('ID pembatalan tidak valid.', $back);
}
if (!in_array($decision, ['approve', 'reject'], true)) {
    review_fail('Keputusan harus approve atau reject.', $back);
}
if (mb_strlen($note) > 500) {
    review_fail('Catatan maksimal 500 karakter.', $back);
}
if ($decision === 'reject' && mb_strlen($note) < 3) {
    review_fail('Alasan penolakan wajib diisi.', $back);
}
if ($decision === 'approve' && $refundInput !== '' && !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $refundInput)) {
    review_fail('Nominal refund tidak valid.', $back);
}

try {
    $pdo->beginTransaction();
    $abort = function (string $message) use ($pdo, $back): never {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        review_fail($message, $back);
    };

    $stmt = $pdo->prepare('SELECT * FROM cancellations WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $cancel = $stmt->fetch();
    if (!$cancel) {
        $abort('Pengajuan pembatalan tidak ditemukan.');
    }
    if ($cancel['status'] !== 'pending') {
        $abort('Pengajuan ini sudah diputuskan (' . $cancel['status'] . ').');
    }

    $stmt = $pdo->prepare('SELECT * FROM bookings WHERE id = ? FOR UPDATE');
    $stmt->execute([$cancel['booking_id']]);
    $booking = $stmt->fetch();
    if (!$booking) {
        $abort('Booking tidak ditemukan.');
    }
    $who   = $user['nama'] ?? 'staff';
    $stamp = date('Y-m-d H:i');

    if ($decision === 'reject') {
        $pdo->prepare(
            "UPDATE cancellations SET status = 'rejected', refund_amount = 0, refund_status = 'not_required',
                    refund_notes = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?"
        )->execute([$note, $user['id'], $id]);
        $pdo->prepare('UPDATE bookings SET notes = ? WHERE id = ?')->execute([
            trim(((string) $booking['notes']) . "\n[$stamp Pembatalan ditolak oleh $who] $note"), $booking['id'],
        ]);
        log_action($pdo, 'cancellation.reject', 'cancellations', $id,
            ['status' => 'pending'], ['status' => 'rejected', 'note' => $note, 'booking_id' => (int) $booking['id']]);
        $pdo->commit();
        staff_flash('Pembatalan ditolak. Booking tetap berjalan.');
        redirect($back);
    }

    // Approve
    if (!in_array($booking['booking_status'], ['pending', 'confirmed'], true)) {
        $abort('Booking berstatus ' . $booking['booking_status'] . ' tidak dapat dibatalkan.');
    }

    // Refund sewa hanya berdasarkan pembayaran yang tercatat lunas.
    $stmt = $pdo->prepare("SELECT id, amount FROM payments WHERE booking_id = ? AND payment_status = 'paid' FOR UPDATE");
    $stmt->execute([$booking['id']]);
    $paidCents = 0;
    foreach ($stmt->fetchAll() as $payment) {
        $paidCents += (int) round((float) $payment['amount'] * 100);
    }
    $totalCents = (int) round((float) $booking['total_amount'] * 100);
    $maxCents = min($paidCents, $totalCents);
    $refundCents = $refundInput === '' ? $maxCents : (int) round((float) $refundInput * 100);
    if ($refundCents > $maxCents) {
        $abort('Refund melebihi pembayaran lunas yang tercatat. Verifikasi data pembayaran terlebih dahulu.');
    }
    if ($booking['payment_status'] === 'refunded') {
        $abort('Booking sudah berstatus refunded. Periksa riwayat pembayaran.');
    }
    if ($booking['payment_status'] === 'paid' && $paidCents === 0) {
        $abort('Booking berstatus paid tetapi tidak memiliki catatan pembayaran lunas. Verifikasi terlebih dahulu.');
    }
    if ($processed && $refundCents === 0) {
        $abort('Refund nol tidak dapat ditandai sudah ditransfer.');
    }
    $refund = $refundCents / 100;
    $refundStatus = $refundCents === 0 ? 'not_required' : ($processed ? 'processed' : 'pending');
    // Enum pembayaran tidak memiliki status partially_refunded.
    $fullRefund = $refundStatus === 'processed' && $refundCents === $paidCents;
    $paymentStatus = $fullRefund ? 'refunded' : $booking['payment_status'];

    $pdo->prepare(
        "UPDATE cancellations SET status = 'approved', refund_amount = ?, refund_status = ?,
                refund_notes = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?"
    )->execute([$refund, $refundStatus, $note !== '' ? $note : null, $user['id'], $id]);

    $entry = "[$stamp Pembatalan disetujui oleh $who]" . ($note !== '' ? " $note" : '');
    $pdo->prepare("UPDATE bookings SET booking_status = 'cancelled', payment_status = ?, notes = ? WHERE id = ?")
        ->execute([$paymentStatus, trim(((string) $booking['notes']) . "\n" . $entry), $booking['id']]);

    if ($fullRefund) {
        $pdo->prepare("UPDATE payments SET payment_status = 'refunded' WHERE booking_id = ? AND payment_status = 'paid'")
            ->execute([$booking['id']]);
    }

    // Deposit terpisah dari refund sewa. Jangan tandai dikembalikan
    // sebelum pengembalian dana deposit benar-benar diverifikasi.
    $stmt = $pdo->prepare("SELECT id FROM deposit_records WHERE booking_id = ? AND deposit_status = 'received' FOR UPDATE");
    $stmt->execute([$booking['id']]);
    $hasDeposit = (bool) $stmt->fetchColumn();

    log_action($pdo, 'cancellation.approve', 'cancellations', $id,
        ['status' => 'pending', 'booking_status' => $booking['booking_status']],
        ['status' => 'approved', 'booking_status' => 'cancelled', 'booking_id' => (int) $booking['id'],
         'refund_amount' => $refund, 'refund_status' => $refundStatus, 'deposit_requires_review' => $hasDeposit]);
    $pdo->commit();

    staff_flash('Pembatalan disetujui. Booking dibatalkan dan stok dilepas.' . ($hasDeposit ? ' Deposit masih perlu diselesaikan secara terpisah.' : '') . ($refundStatus === 'pending' ? ' Refund masih menunggu transfer.' : ''));
    redirect($back);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    review_fail('Terjadi kesalahan pada server.', $back);
}