<?php
/** Staff/Admin: konfirmasi pembayaran dummy setelah konfirmasi reservasi. */
require_once __DIR__ . '/../../includes/staff_remaining.php';
require_once __DIR__ . '/../../includes/payment_validation.php';
remaining_post(['staff','admin']);
try { $id = remaining_id(); }
catch (DomainException $e) { staff_flash($e->getMessage(),'error'); redirect('staff/reservasi.php'); }
remaining_run('staff/reservasi.php?detail='.$id.'#detail-reservasi', function(PDO $pdo) use ($id): string {
    if (remaining_input('simulation_confirmed') !== '1') throw new DomainException('Konfirmasi simulasi wajib dicentang.');
    // Sama dengan urutan lock pembatalan dan handover: booking dahulu.
    $s = $pdo->prepare('SELECT * FROM bookings WHERE id=? FOR UPDATE');
    $s->execute([$id]); $booking = $s->fetch();
    if (!$booking) throw new DomainException('Reservasi tidak ditemukan.');
    $s = $pdo->prepare("SELECT id FROM cancellations WHERE booking_id=? AND status IN ('pending','approved') FOR UPDATE");
    $s->execute([$id]); $cancel = (bool)$s->fetch(); $s->closeCursor();
    $s = $pdo->prepare('SELECT * FROM payments WHERE booking_id=? ORDER BY id FOR UPDATE');
    $s->execute([$id]); $payment = dummy_payment_candidate($booking, $s->fetchAll(), $cancel);
    $s = $pdo->prepare("UPDATE payments SET payment_status='paid', paid_at=NOW(), notes=CONCAT_WS(' ',NULLIF(notes,''),'Pembayaran dummy divalidasi Staff/Admin; bukan uang asli.') WHERE id=? AND payment_status='pending'");
    $s->execute([$payment['id']]);
    if ($s->rowCount() !== 1) throw new DomainException('Pembayaran sudah berubah.');
    $s = $pdo->prepare("UPDATE bookings SET payment_status='paid' WHERE id=? AND payment_status='pending' AND booking_status='confirmed'");
    $s->execute([$id]);
    if ($s->rowCount() !== 1) throw new DomainException('Status reservasi sudah berubah.');
    log_action($pdo,'payment.dummy_validate','payments',$payment['id'],['payment_status'=>'pending'],['payment_status'=>'paid','booking_id'=>$id,'amount'=>$payment['amount'],'simulation'=>true]);
    log_action($pdo,'booking.payment_validate','bookings',$id,['payment_status'=>'pending'],['payment_status'=>'paid','simulation'=>true]);
    return 'Pembayaran simulasi berhasil divalidasi. Tidak ada transaksi uang asli.';
});
