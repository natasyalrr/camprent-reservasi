<?php
/** Staff/Admin: keputusan atas konfirmasi pembayaran dummy dari User. */
require_once __DIR__ . '/../../includes/staff_remaining.php';
require_once __DIR__ . '/../../includes/payment_validation.php';
remaining_post(['staff','admin']);
try { $id = remaining_id(); }
catch (DomainException $e) { staff_flash($e->getMessage(),'error'); redirect('staff/reservasi.php'); }
remaining_run('staff/reservasi.php?detail='.$id.'#detail-reservasi', function(PDO $pdo) use ($id): string {
    $decision = remaining_input('decision');
    if (!in_array($decision, ['approve','reject'], true) || remaining_input('simulation_confirmed') !== '1') throw new DomainException('Pilih keputusan dan centang konfirmasi simulasi.');
    $s = $pdo->prepare('SELECT * FROM bookings WHERE id=? FOR UPDATE');
    $s->execute([$id]); $booking = $s->fetch();
    if (!$booking) throw new DomainException('Reservasi tidak ditemukan.');
    $s = $pdo->prepare("SELECT id FROM cancellations WHERE booking_id=? AND status IN ('pending','approved') FOR UPDATE");
    $s->execute([$id]); $cancel = (bool)$s->fetch(); $s->closeCursor();
    $s = $pdo->prepare('SELECT * FROM payments WHERE booking_id=? ORDER BY id FOR UPDATE');
    $s->execute([$id]); $payments = $s->fetchAll();
    // Penolakan juga diperbolehkan setelah jadwal berakhir agar pengajuan tidak buntu.
    $payment = dummy_payment_candidate($booking, $payments, $cancel, $decision === 'reject');
    $meta = dummy_payment_require_submission($payment, remaining_input('submission_token'));
    $state = $decision === 'approve' ? 'approved' : 'rejected';
    $notes = dummy_payment_note($payment, $state, $meta['method'], $meta['token']);
    if ($decision === 'reject') {
        $s = $pdo->prepare("UPDATE payments SET notes=? WHERE id=? AND payment_status='pending'");
        $s->execute([$notes, $payment['id']]);
        if ($s->rowCount() !== 1) throw new DomainException('Pembayaran sudah berubah.');
        log_action($pdo,'payment.dummy_reject','payments',$payment['id'],['state'=>'submitted'],['state'=>'rejected','method'=>$meta['method'],'booking_id'=>$id,'simulation'=>true]);
        return 'Konfirmasi ditolak. User dapat mengirim ulang selama jadwal masih berlaku.';
    }
    $s = $pdo->prepare("UPDATE payments SET payment_status='paid', paid_at=NOW(), notes=? WHERE id=? AND payment_status='pending'");
    $s->execute([$notes, $payment['id']]);
    if ($s->rowCount() !== 1) throw new DomainException('Pembayaran sudah berubah.');
    $s = $pdo->prepare("UPDATE bookings SET payment_status='paid' WHERE id=? AND payment_status='pending' AND booking_status='confirmed'");
    $s->execute([$id]);
    if ($s->rowCount() !== 1) throw new DomainException('Status reservasi sudah berubah.');
    log_action($pdo,'payment.dummy_validate','payments',$payment['id'],['payment_status'=>'pending','state'=>'submitted'],['payment_status'=>'paid','state'=>'approved','method'=>$meta['method'],'booking_id'=>$id,'amount'=>$payment['amount'],'simulation'=>true]);
    log_action($pdo,'booking.payment_validate','bookings',$id,['payment_status'=>'pending'],['payment_status'=>'paid','simulation'=>true]);
    return 'Pembayaran simulasi berhasil divalidasi. Tidak ada transaksi uang asli.';
});
