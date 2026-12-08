<?php
// Instruksi pembayaran SANDBOX (dummy): tidak ada transaksi uang sungguhan.
require_once __DIR__ . '/../includes/user_flow.php';
require_once __DIR__ . '/../includes/booking_history.php';
require_once __DIR__ . '/../includes/payment_validation.php';
require_role(['user']);
header('Cache-Control: no-store, private');
$code = uf_input($_GET, 'code');
$booking = null;
foreach (history_bookings(null) as $row) {
    if ($row['booking_code'] === $code) { $booking = $row; break; }
}
$method = uf_input($_GET, 'metode', 'transfer');
if (!in_array($method, ['transfer', 'qris'], true)) $method = 'transfer';
$flash = $_SESSION['payment_flash'] ?? null; unset($_SESSION['payment_flash']);
$detail = $booking ? history_booking_detail((int)$booking['id']) : null;
$booking = $detail;
$payments = $detail['payments'] ?? [];
$meta = count($payments) === 1 ? dummy_payment_submission($payments[0]) : null;
$canSubmit = false; $issue = '';
if ($booking) {
    try {
        dummy_payment_candidate($booking, $payments, !$booking['can_cancel']);
        dummy_payment_require_new_submission($payments[0]);
        $canSubmit = true;
    } catch (DomainException $e) { $issue = $e->getMessage(); }
    if (!$canSubmit && $meta) $method = $meta['method'];
}
$va = '8800 ' . substr(preg_replace('/\D/', '', md5($code)), 0, 4) . ' ' . substr(preg_replace('/\D/', '', md5($code . 'x')), 0, 8);
$pageTitle = 'Pembayaran'; $activeNav = 'riwayat'; $bodyClass = 'bg-surface font-body-md text-on-surface min-h-screen';
require __DIR__ . '/../includes/layout_user_top.php'; uf_header($pageTitle); ?>
<main class="pt-16 pb-24 max-w-3xl mx-auto space-y-4 px-4">
<?php if ($flash) uf_notice($flash['message'], (bool)$flash['success']); ?>
<?php if (!$booking): ?>
  <?php uf_notice('Reservasi tidak ditemukan.', false); ?>
  <a class="block text-center rounded-xl bg-primary text-on-primary py-3 font-bold" href="<?= e(uf_url('user/riwayat.php')) ?>">Kembali ke Riwayat</a>
<?php else: ?>
  <section class="bg-surface-container-lowest rounded-2xl p-5 shadow-sm space-y-3">
    <h1 class="font-headline-sm text-primary font-bold">Pembayaran Reservasi</h1>
    <p class="break-all font-bold"><?= e($booking['booking_code']) ?></p>
    <div class="flex justify-between text-lg text-primary"><span>Total tagihan</span><strong><?= rupiah((float)$booking['total_amount']) ?></strong></div>
    <p class="text-sm">Status: <strong><?= e(dummy_payment_display_label($booking, $payments)) ?></strong></p>
  </section>
  <?php if ($meta): ?>
    <p class="text-sm">Metode terakhir: <?= e(dummy_payment_method_label($meta['method'])) ?> · <?= e($meta['at']) ?> WIB</p>
  <?php endif; ?>
  <?php if ($canSubmit): ?>
  <nav class="grid grid-cols-2 gap-2" aria-label="Metode pembayaran">
    <?php foreach (['transfer' => 'Transfer Bank', 'qris' => 'QRIS'] as $k => $label): ?>
      <a href="<?= e(uf_url('user/pembayaran.php', ['code' => $code, 'metode' => $k])) ?>" class="text-center rounded-xl py-3 font-bold <?= $method === $k ? 'bg-primary text-on-primary' : 'bg-surface-container-low' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <section class="bg-surface-container-lowest rounded-2xl p-5 shadow-sm space-y-3">
  <?php if ($method === 'transfer'): ?>
    <h2 class="font-bold text-primary">Transfer Bank (Virtual Account Dummy)</h2>
    <div class="bg-surface-container-low rounded-xl p-3 space-y-1">
      <p class="text-sm">Bank</p><p class="font-bold">Bank CampRent (Sandbox)</p>
      <p class="text-sm">Nomor Virtual Account</p><p class="font-mono font-bold select-all"><?= e($va) ?></p>
      <p class="text-sm">Atas nama</p><p class="font-bold">CampRent Demo</p>
      <p class="text-sm">Nominal</p><p class="font-bold"><?= rupiah((float)$booking['total_amount']) ?></p>
    </div>
    <ol class="list-decimal pl-5 text-sm space-y-1">
      <li>Gunakan nomor dan nominal di atas sebagai ilustrasi transfer.</li>
      <li>Centang konfirmasi simulasi di bawah.</li>
      <li>Kirim konfirmasi dan tunggu verifikasi Staff.</li>
    </ol>
  <?php else: ?>
    <h2 class="font-bold text-primary">QRIS (Dummy)</h2>
    <svg viewBox="0 0 21 21" class="w-48 h-48 mx-auto bg-white p-2 rounded-xl" role="img" aria-label="QR dummy" shape-rendering="crispEdges">
      <?php
      $seed = md5($code); $n = 21;
      $finder = function ($ox, $oy) { return ($ox < 7 && $oy < 7) || ($ox >= 14 && $oy < 7) || ($ox < 7 && $oy >= 14); };
      for ($y = 0; $y < $n; $y++) for ($x = 0; $x < $n; $x++) {
          $on = false;
          if ($finder($x, $y)) {
              $lx = $x % 14 % 7; $ly = $y % 14 % 7; if ($x >= 14) $lx = $x - 14; if ($y >= 14) $ly = $y - 14;
              $on = $lx == 0 || $lx == 6 || $ly == 0 || $ly == 6 || ($lx >= 2 && $lx <= 4 && $ly >= 2 && $ly <= 4);
          } elseif (!(($x == 7 || $x == 13) && $y < 8) && !($y == 7 || $y == 13)) {
              $on = (hexdec($seed[($x * 7 + $y * 3) % 32]) + $x + $y) % 3 === 0;
          }
          if ($on) echo '<rect x="' . $x . '" y="' . $y . '" width="1" height="1"/>';
      } ?>
    </svg>
    <p class="text-sm text-center">Nominal: <strong><?= rupiah((float)$booking['total_amount']) ?></strong></p>
    <ol class="list-decimal pl-5 text-sm space-y-1">
      <li>QR ini hanya ilustrasi, bukan QRIS yang dapat dibayar.</li>
      <li>Centang konfirmasi simulasi di bawah.</li>
      <li>Kirim konfirmasi dan tunggu verifikasi Staff.</li>
    </ol>
  <?php endif; ?>
    <p class="text-sm rounded-lg bg-secondary-container p-3"><strong>Sandbox:</strong> VA dan QR ini hanya simulasi. Jangan transfer uang sungguhan. Staff memvalidasi pembayaran melalui aplikasi.</p>
  </section>
  <form method="post" action="<?= e(url('actions/pembayaran/submit.php')) ?>" class="bg-surface-container-lowest rounded-2xl p-5 shadow-sm space-y-3">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$booking['id'] ?>">
    <input type="hidden" name="method" value="<?= e($method) ?>">
    <h2 class="font-bold text-primary">Konfirmasi Pembayaran</h2>
    <p><?= e(dummy_payment_method_label($method)) ?> · <?= rupiah((float)$booking['total_amount']) ?></p>
    <label class="flex gap-2 items-start"><input type="checkbox" name="simulation_confirmed" value="1" required> Saya telah melakukan simulasi pembayaran sesuai nominal tagihan. Tidak ada uang sungguhan yang ditransfer.</label>
    <button type="submit" class="w-full rounded-xl bg-primary text-on-primary py-3 font-bold">Konfirmasi Sudah Bayar</button>
  </form>
  <?php elseif (dummy_payment_awaiting($payments)): ?>
    <?php uf_notice('Konfirmasi sudah dikirim. Tunggu verifikasi Staff; pembayaran belum lunas.', true); ?>
  <?php elseif ($booking['payment_status'] === 'paid'): ?>
    <?php uf_notice('Pembayaran sudah lunas.', true); ?>
  <?php else: ?>
    <?php uf_notice($issue ?: 'Pembayaran belum dapat diproses.', false); ?>
  <?php endif; ?>
  <a class="block text-center rounded-xl bg-surface-container-low py-3 font-bold" href="<?= e(uf_url('user/riwayat.php')) ?>">Kembali ke Riwayat</a>
<?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/layout_user_bottom.php'; ?>
