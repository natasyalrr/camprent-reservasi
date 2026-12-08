<?php
require_once __DIR__ . '/../includes/user_flow.php';
require_once __DIR__ . '/../includes/booking_history.php';
require_once __DIR__ . '/../includes/payment_validation.php';
require_once __DIR__ . '/../includes/refund_policy.php';
require_role(['user']);
$statuses = ['pending','confirmed','rented','completed','cancelled','rejected'];
$filter = uf_input($_GET,'status'); if (!in_array($filter,$statuses,true)) $filter = '';
$bookings = history_bookings($filter ?: null); $summary = history_summary();
$bookingFlash = $_SESSION['booking_flash'] ?? null; $cancelFlash = $_SESSION['cancellation_flash'] ?? null;
unset($_SESSION['booking_flash'],$_SESSION['cancellation_flash']);
$paymentFlash = $_SESSION['payment_flash'] ?? null; unset($_SESSION['payment_flash']);
if (!empty($bookingFlash['success'])) unset($_SESSION['user_cart']);
$pageTitle='Riwayat Sewa'; $activeNav='riwayat'; $bodyClass='bg-surface font-body-md text-on-surface min-h-screen';
require __DIR__ . '/../includes/layout_user_top.php'; uf_header($pageTitle); ?>
<main class="pt-20 pb-24 px-margin max-w-5xl mx-auto space-y-4"><h1 class="font-headline-lg-mobile text-headline-lg-mobile text-primary font-bold">Riwayat &amp; Pesanan Sewa</h1>
<?php if ($paymentFlash) uf_notice($paymentFlash['message'], (bool)$paymentFlash['success']); if ($bookingFlash) uf_notice($bookingFlash['message'].(!empty($bookingFlash['booking_code'])?' Kode: '.$bookingFlash['booking_code']:''),(bool)$bookingFlash['success']); if ($cancelFlash) uf_notice($cancelFlash['message'],(bool)$cancelFlash['success']); ?>
<div class="flex gap-2 flex-wrap"><?php foreach (array_merge([''],$statuses) as $st): ?><a class="rounded-full px-3 py-2 text-sm <?= $st===$filter?'bg-primary text-on-primary':'bg-surface-container' ?>" href="<?= e(uf_url('user/riwayat.php',['status'=>$st])) ?>"><?= e($st===''?'Semua Status':history_booking_label($st)) ?> (<?= (int)$summary[$st?:'total'] ?>)</a><?php endforeach; ?></div>
<?php if (!$bookings): ?><section class="rounded-xl bg-surface-container-lowest p-6">Belum ada reservasi pada status ini. <a class="font-bold text-primary" href="<?= e(url('user/katalog.php')) ?>">Lihat katalog</a></section><?php endif; ?>
<?php foreach ($bookings as $b): $detail = history_booking_detail((int)$b['id']); if (!$detail) continue; $b = $detail; $awaiting = dummy_payment_awaiting($detail['payments']); $payCandidate = false; try { dummy_payment_candidate($b, $detail['payments'], !$b['can_cancel']); dummy_payment_require_new_submission($detail['payments'][0]); $payCandidate = true; } catch (DomainException $ignored) {} ?>
<article class="bg-surface-container-lowest rounded-xl p-4 shadow-sm space-y-3"><div class="flex flex-wrap items-start justify-between gap-2"><div><p class="font-bold text-primary break-all"><?= e($b['booking_code']) ?></p><p class="text-sm text-on-surface-variant"><?= e($b['basecamp_name']) ?> · <?= e($b['start_date']) ?> s/d <?= e($b['end_date']) ?> (<?= (int)$b['total_days'] ?> hari)</p></div><span class="rounded-full px-3 py-1 text-sm font-semibold <?= in_array($b['booking_status'],['confirmed','rented','completed'],true)?'bg-secondary-container text-on-secondary-container':(in_array($b['booking_status'],['cancelled','rejected'],true)?'bg-error-container text-on-error-container':'bg-tertiary-fixed text-on-tertiary-fixed') ?>"><?= e(history_booking_label($b['booking_status'])) ?></span></div>
<ul class="space-y-2"><?php foreach ($detail['items'] as $item): ?><li class="flex justify-between gap-2 text-sm bg-surface-container-low rounded-lg p-2"><span><?= (int)$item['quantity'] ?> × <?= e($item['item_name']) ?></span><strong><?= rupiah((float)$item['subtotal']) ?></strong></li><?php endforeach; ?></ul>
<div class="flex justify-between font-bold"><span>Total</span><span><?= rupiah((float)$b['total_amount']) ?></span></div><p class="text-sm">Pembayaran sewa: <strong><?= e(dummy_payment_display_label($b, $detail['payments'])) ?></strong></p>
<?php if ($b['booking_status']==='pending' && $b['can_cancel'] && $b['payment_status']==='pending'): ?><p class="text-sm">Tunggu konfirmasi reservasi Staff sebelum membayar.</p><?php endif; ?>
<?php if ($awaiting): ?><p class="text-sm">Konfirmasi pembayaran telah dikirim. Tunggu keputusan Staff sebelum mengajukan pembatalan.</p><?php endif; ?>
<?php if ($payCandidate && !$awaiting): ?><a class="block rounded-xl bg-secondary-container text-center py-2 font-bold" href="<?= e(uf_url('user/pembayaran.php',['code'=>$b['booking_code']])) ?>">Bayar via Transfer / QRIS</a><?php elseif ($awaiting): ?><a class="block rounded-xl bg-secondary-container text-center py-2 font-bold" href="<?= e(uf_url('user/pembayaran.php',['code'=>$b['booking_code']])) ?>">Lihat status verifikasi</a><?php endif; ?>
<details class="text-sm rounded-lg bg-surface-container-low p-3"><summary class="font-semibold cursor-pointer">Detail pembayaran &amp; deposit</summary><?php if (!$detail['payments']): ?><p>Belum ada record pembayaran.</p><?php endif; foreach ($detail['payments'] as $p): $pm = dummy_payment_submission($p); ?><p class="mt-2 break-all"><?= e($p['payment_code']) ?> · <?= e($pm ? dummy_payment_method_label($pm['method']) : $p['payment_method']) ?> · <?= rupiah((float)$p['amount']) ?> · <?= e(($p['payment_status']==='pending' ? dummy_payment_display_label($b, [$p]) : history_payment_label($p['payment_status']))) ?></p><?php endforeach; if (!$detail['deposits']): ?><p class="mt-2">Belum ada record deposit.</p><?php endif; foreach ($detail['deposits'] as $d): ?><p class="mt-2">Deposit <?= rupiah((float)$d['deposit_amount']) ?> · potongan <?= rupiah((float)$d['deduction_amount']) ?> · refund <?= rupiah((float)$d['refund_amount']) ?> · <?= e($d['deposit_status']) ?></p><?php endforeach; ?></details>
<?php if ($detail['return']):
    $ret = $detail['return'];
    $returnLabels = ['complete'=>'Lengkap', 'damaged'=>'Ada kerusakan', 'missing'=>'Ada kehilangan', 'partial'=>'Sebagian'];
    $claimLabels = ['pending'=>'Belum Dibayar', 'paid'=>'Lunas / diselesaikan', 'waived'=>'Dibebaskan Admin'];
?>
<section class="rounded-lg bg-surface-container-low p-3 text-sm space-y-2">
    <h2 class="font-bold text-primary">Hasil Pengembalian &amp; Ganti Rugi</h2>
    <p>Kondisi pengembalian: <strong><?= e($returnLabels[$ret['return_status']] ?? $ret['return_status']) ?></strong></p>
    <p>Waktu kembali: <?= e($ret['returned_at']) ?></p>
    <?php if (!$detail['damage_reports']): ?>
        <p>Tidak ada laporan kerusakan atau kehilangan yang tercatat.</p>
    <?php else: $outstanding = 0.0; $pendingClaims = 0; ?>
        <?php foreach ($detail['damage_reports'] as $claim):
            $pending = $claim['compensation_status'] === 'pending';
            if ($pending) { $outstanding += (float)$claim['replacement_amount']; $pendingClaims++; }
        ?>
        <div class="rounded-lg p-3 space-y-1 <?= $pending ? 'bg-error-container text-on-error-container' : 'bg-surface-container-lowest' ?>">
            <p class="font-bold"><?= e($claim['equipment_name']) ?> — <?= $claim['damage_type'] === 'missing' ? 'Hilang' : 'Rusak' ?> (<?= (int)$claim['quantity'] ?> unit)</p>
            <p class="break-words"><?= e($claim['description']) ?></p>
            <p>Nominal klaim setelah potongan deposit: <strong><?= rupiah((float)$claim['replacement_amount']) ?></strong></p>
            <p>Status ganti rugi: <strong><?= e($claimLabels[$claim['compensation_status']] ?? $claim['compensation_status']) ?></strong></p>
            <?php if ($claim['resolved_at']): ?><p>Diselesaikan: <?= e($claim['resolved_at']) ?></p><?php endif; ?>
        </div>
        <?php endforeach; ?>
        <p class="font-bold">Sisa tagihan ganti rugi: <?= rupiah($outstanding) ?></p>
        <?php if ($pendingClaims): ?>
            <p>Masih ada klaim menunggu penyelesaian. Hubungi Staff untuk konfirmasi. Pembayaran sewa berbeda dari ganti rugi. Jangan transfer uang sungguhan untuk demo.</p>
        <?php else: ?><p>Seluruh klaim yang tercatat telah diselesaikan atau dibebaskan.</p><?php endif; ?>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php foreach ($detail['cancellations'] as $c): ?>
<div class="rounded-lg bg-surface-container-low p-3 text-sm space-y-1">
<p class="font-bold">Pembatalan: <?= e(history_cancellation_label($c['status'])) ?></p>
<p>Alasan: <?= e($c['reason']) ?></p>
<?php if ($c['status'] === 'pending'): ?>
<?php try { $estimate = refund_policy($b, $detail['payments']); ?>
<p>Estimasi refund (75% jika lunas): <strong><?= e(refund_rupiah($estimate['refund'])) ?></strong></p>
<p>Estimasi potongan: <?= e(refund_rupiah($estimate['deduction'])) ?></p>
<p>Nominal final menunggu persetujuan Staff.</p>
<?php } catch (DomainException $ex) { ?><p>Nominal refund menunggu pemeriksaan pembayaran oleh Staff.</p><?php } ?>
<?php elseif ($c['status'] === 'approved'): ?>
<p>Refund disetujui: <strong><?= e(refund_rupiah(dummy_payment_cents((string)$c['refund_amount']))) ?></strong></p>
<?php $paidCents = refund_paid_cents($detail['payments']); $recordedRefund = dummy_payment_cents((string)$c['refund_amount']); ?>
<?php if ($paidCents > 0 && $recordedRefund <= $paidCents): ?><p>Biaya sewa yang tidak dikembalikan: <?= e(refund_rupiah($paidCents - $recordedRefund)) ?></p><?php endif; ?>
<p>Status refund: <?= e(['not_required'=>'Tidak diperlukan','pending'=>'Menunggu penyelesaian Staff','processed'=>'Selesai (simulasi)'][$c['refund_status']] ?? $c['refund_status']) ?></p>
<?php else: ?><p>Tidak ada refund karena pembatalan ditolak.</p><?php endif; ?>
<?php if (!empty($c['refund_notes'])): ?><p><?= e($c['refund_notes']) ?></p><?php endif; ?>
</div><?php endforeach; ?>
<?php if ($b['booking_status']==='confirmed' && $b['payment_status']==='paid' && $b['can_cancel']): ?><a class="block rounded-xl bg-primary text-on-primary text-center py-3 font-bold" href="<?= e(uf_url('user/kartu-pengambilan.php',['code'=>$b['booking_code']])) ?>">Lihat Kartu Pengambilan</a><?php endif; ?>
<?php if ($b['can_cancel'] && !$awaiting): ?><details class="text-sm"><summary class="cursor-pointer text-error font-semibold">Ajukan Pembatalan</summary><p class="mt-2">Jika pembatalan disetujui setelah lunas, refund biaya sewa 75% dan potongan 25%. Jika belum bayar, tidak ada refund. Deposit terpisah.</p><form class="mt-2 space-y-2" method="post" action="<?= e(url('actions/booking/cancel.php')) ?>" onsubmit="return confirm('Ajukan pembatalan reservasi ini?');"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>"><label class="block">Alasan pembatalan<textarea name="reason" required minlength="5" maxlength="1000" rows="3" class="block w-full rounded-lg bg-surface-container-low p-3"></textarea></label><button class="rounded-lg bg-error-container text-on-error-container px-4 py-2 font-semibold">Kirim pengajuan</button></form></details><?php endif; ?></article><?php endforeach; ?></main><?php require __DIR__ . '/../includes/layout_user_bottom.php'; ?>
