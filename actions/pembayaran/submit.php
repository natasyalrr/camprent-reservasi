<?php
/** User menyampaikan konfirmasi pembayaran simulasi; tidak melunasi tagihan. */
require_once __DIR__ . '/../../includes/staff_remaining.php';
require_once __DIR__ . '/../../includes/payment_validation.php';
remaining_post(['user']);
$back = 'user/riwayat.php';
$pdo = null;
try {
    $id = remaining_id();
    $method = remaining_input('method');
    if (!in_array($method, ['transfer','qris'], true) || remaining_input('simulation_confirmed') !== '1') throw new DomainException('Pilih metode dan centang konfirmasi simulasi.');
    $pdo = db();
    $pdo->beginTransaction();
    $s = $pdo->prepare('SELECT * FROM bookings WHERE id=? AND user_id=? FOR UPDATE');
    $s->execute([$id, current_user()['id']]); $booking = $s->fetch();
    if (!$booking) throw new DomainException('Reservasi tidak ditemukan.');
    $back = 'user/pembayaran.php?'.http_build_query(['code'=>$booking['booking_code'], 'metode'=>$method]);
    $s = $pdo->prepare("SELECT id FROM cancellations WHERE booking_id=? AND status IN ('pending','approved') FOR UPDATE");
    $s->execute([$id]); $cancel = (bool)$s->fetch(); $s->closeCursor();
    $s = $pdo->prepare('SELECT * FROM payments WHERE booking_id=? ORDER BY id FOR UPDATE');
    $s->execute([$id]); $payment = dummy_payment_candidate($booking, $s->fetchAll(), $cancel);
    $old = dummy_payment_submission($payment);
    dummy_payment_require_new_submission($payment);
    // Token baru per pengajuan, sehingga keputusan Staff dari halaman lama tidak bisa berlaku pada pengajuan ulang.
    $token = bin2hex(random_bytes(16));
    $notes = dummy_payment_note($payment, 'submitted', $method, $token);
    $s = $pdo->prepare("UPDATE payments SET notes=? WHERE id=? AND payment_status='pending'");
    $s->execute([$notes, $payment['id']]);
    if ($s->rowCount() !== 1) throw new DomainException('Pembayaran sudah berubah.');
    log_action($pdo,'payment.dummy_submit','payments',$payment['id'],$old,['state'=>'submitted','method'=>$method,'booking_id'=>$id,'amount'=>$payment['amount'],'simulation'=>true]);
    $pdo->commit();
    $_SESSION['payment_flash'] = ['success'=>true,'message'=>'Konfirmasi pembayaran simulasi berhasil dikirim. Tunggu verifikasi Staff.'];
} catch (Throwable $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    if (!$e instanceof DomainException) error_log('Konfirmasi pembayaran: '.$e->getMessage());
    $_SESSION['payment_flash'] = ['success'=>false,'message'=>$e instanceof DomainException ? $e->getMessage() : 'Konfirmasi gagal. Coba lagi.'];
}
redirect($back);
