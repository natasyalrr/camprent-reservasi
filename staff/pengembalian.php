<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/staff_remaining.php';
remaining_role(['staff', 'admin']);
$pageTitle = "Pengembalian & Kerusakan";
$bodyClass = "bg-surface font-body-md text-on-surface antialiased";
$activeMenu = 'pengembalian';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/staff_helpers.php';

$pdo = db();
$today = date('Y-m-d');

$rented = $pdo->query(
    "SELECT b.id, b.booking_code, b.renter_name, b.renter_phone, b.start_date, b.end_date, bc.city AS basecamp,
            (SELECT COALESCE(SUM(d.deposit_amount), 0) FROM deposit_records d
              WHERE d.booking_id = b.id AND d.deposit_status = 'received') AS deposit
     FROM bookings b JOIN basecamps bc ON bc.id = b.basecamp_id
     WHERE b.booking_status = 'rented'
     ORDER BY b.end_date ASC, b.id ASC"
)->fetchAll();

$rentedItems = [];
if ($rented) {
    $ids = array_column($rented, 'id');
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $s = $pdo->prepare("SELECT booking_id, item_name, quantity FROM booking_items WHERE booking_id IN ($ph) ORDER BY id");
    $s->execute($ids);
    foreach ($s->fetchAll() as $it) {
        $rentedItems[$it['booking_id']][] = $it['quantity'] . 'x ' . $it['item_name'];
    }
}

$selId = is_string($_GET['booking'] ?? null) ? (int) $_GET['booking'] : 0;
$sel = null;
foreach ($rented as $r) {
    if ((int) $r['id'] === $selId) {
        $sel = $r;
    }
}
$selDemand = [];
$selNames = [];
if ($sel) {
    $selDemand = booking_demand($pdo, (int) $sel['id']);
    if ($selDemand) {
        $ph = implode(',', array_fill(0, count($selDemand), '?'));
        $s = $pdo->prepare("SELECT id, name, sku FROM equipment WHERE id IN ($ph)");
        $s->execute(array_keys($selDemand));
        foreach ($s->fetchAll() as $e) {
            $selNames[$e['id']] = $e;
        }
    }
}

$claims = $pdo->query(
    "SELECT dr.id, dr.damage_type, dr.quantity, dr.description, dr.replacement_amount,
            e.name AS equipment_name, b.booking_code, b.renter_name
     FROM damage_reports dr
     JOIN returns r ON r.id = dr.return_id
     JOIN bookings b ON b.id = r.booking_id
     JOIN equipment e ON e.id = dr.equipment_id
     WHERE dr.compensation_status = 'pending'
     ORDER BY dr.created_at DESC, dr.id DESC
     LIMIT 100"
)->fetchAll();
$due = count(array_filter($rented, fn($r) => $r['end_date'] === $today));
$lateCount = count(array_filter($rented, fn($r) => $r['end_date'] < $today));
$claimSummary = $pdo->query("SELECT COUNT(*) AS n, COALESCE(SUM(quantity),0) AS units, COALESCE(SUM(replacement_amount),0) AS amount FROM damage_reports WHERE compensation_status = 'pending'")->fetch(PDO::FETCH_ASSOC);
$timeFilter = is_string($_GET['waktu'] ?? null) ? $_GET['waktu'] : '';
if (!in_array($timeFilter, ['', 'today', 'late', 'future'], true)) $timeFilter = '';
$visibleRented = array_filter($rented, fn($r) => match ($timeFilter) {
    'today' => $r['end_date'] === $today,
    'late' => $r['end_date'] < $today,
    'future' => $r['end_date'] > $today,
    default => true,
});
$history = $pdo->query("SELECT b.booking_code, b.renter_name, r.returned_at, r.return_status FROM returns r JOIN bookings b ON b.id = r.booking_id ORDER BY r.returned_at DESC, r.id DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
require __DIR__ . '/../includes/layout_staff_top.php';
?>
<main class="relative pt-16 min-h-screen bg-surface w-full px-space-xl py-space-xl"><div class="flex flex-col w-full gap-space-xl">
  <?= staff_flash_render() ?>
<!-- Page Header & Ambient Banner -->
<section class="relative overflow-hidden rounded-xl bg-surface-container-low p-space-lg shadow-sm">
<div class="absolute -right-16 -top-16 h-64 w-64 rounded-full bg-secondary-fixed/40 blur-3xl pointer-events-none"></div>
<div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-space-md">
<div class="space-y-1">
<div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-surface-container-high text-primary font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[16px]">assignment_return</span>
<span>Logistik &amp; Kendali Mutu Alat</span>
</div>
<h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">Pengembalian Alat &amp; Manajemen Kerusakan / Kehilangan</h1>
<p class="font-body-md text-body-md text-on-surface-variant max-w-3xl">
          Pemeriksaan fisik unit kembali, validasi kelengkapan, dan penagihan denda kerusakan untuk armada ekspedisi Nusantara.
        </p>
</div>
<div class="flex items-center gap-space-sm shrink-0">
<button class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-surface-container-highest text-on-surface font-label-lg text-label-lg hover:bg-surface-container-high transition-colors" type="button" onclick="document.getElementById('riwayat').scrollIntoView()">
<span class="material-symbols-outlined text-[18px]">history</span>
<span>Riwayat Arsip</span>
</button>
<button class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-primary text-on-primary font-label-lg text-label-lg shadow-sm hover:bg-primary-container transition-transform active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed" type="button" disabled title="Pemindaian barcode belum tersedia">
<span class="material-symbols-outlined text-[18px]">qr_code_scanner</span>
<span>Pindai Barcode Unit</span>
</button>
</div>
</div>
</section>
<!-- Metric Summary Cards -->
<section class="grid grid-cols-1 md:grid-cols-3 gap-space-lg">
<!-- Card 1 -->
<div class="relative overflow-hidden rounded-xl bg-surface-container-lowest p-space-lg shadow-sm flex items-start justify-between">
<div class="space-y-2">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant">Menunggu Kembali Hari Ini</span>
<div class="flex items-baseline gap-2">
<span class="font-display text-display leading-none text-primary"><?= $due ?></span>
<span class="font-label-md text-label-md text-on-surface-variant">pesanan sewa</span>
</div>
<div class="inline-flex items-center gap-1.5 font-label-sm text-label-sm text-secondary">
<span class="material-symbols-outlined text-[16px]">check_circle</span>
<span><?= count($rented) ?> pesanan sedang disewa</span>
</div>
</div>
<div class="w-12 h-12 rounded-xl bg-secondary-container text-on-secondary-container flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[24px]">inventory</span>
</div>
</div>
<!-- Card 2 -->
<div class="relative overflow-hidden rounded-xl bg-surface-container-lowest p-space-lg shadow-sm flex items-start justify-between">
<div class="space-y-2">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant">Terlambat Kembali</span>
<div class="flex items-baseline gap-2">
<span class="font-display text-display leading-none text-error"><?= $lateCount ?></span>
<span class="font-label-md text-label-md text-error">pesanan menunggak</span>
</div>
<div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-error-container text-on-error-container font-label-sm text-label-sm">
<span class="w-1.5 h-1.5 rounded-full bg-error animate-ping"></span>
<span>Membutuhkan follow-up segera</span>
</div>
</div>
<div class="w-12 h-12 rounded-xl bg-error-container text-error flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[24px]">alarm_on</span>
</div>
</div>
<!-- Card 3 -->
<div class="relative overflow-hidden rounded-xl bg-surface-container-lowest p-space-lg shadow-sm flex items-start justify-between">
<div class="space-y-2">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant">Klaim Kerusakan Terbuka</span>
<div class="flex items-baseline gap-2">
<span class="font-display text-display leading-none text-tertiary"><?= (int) $claimSummary['units'] ?></span>
<span class="font-label-md text-label-md text-tertiary">unit dalam rekonsiliasi</span>
</div>
<div class="inline-flex items-center gap-1.5 font-label-sm text-label-sm text-on-surface-variant">
<span class="material-symbols-outlined text-[16px] text-tertiary">handyman</span>
<span>Nilai klaim tercatat: <?= e(rupiah((float) $claimSummary['amount'])) ?></span>
</div>
</div>
<div class="w-12 h-12 rounded-xl bg-tertiary-fixed text-on-tertiary-fixed flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[24px]">construction</span>
</div>
</div>
</section>
<!-- Section 1: Active Returning Table -->
<section class="flex flex-col gap-space-md">
<div class="flex items-center justify-between">
<div class="flex items-center gap-3">
<div class="w-2.5 h-6 rounded-full bg-primary"></div>
<div>
<h2 class="font-headline-sm text-headline-sm text-on-surface tracking-tight">Daftar Sewa Aktif &amp; Sedang Kembali</h2>
<p class="font-body-sm text-body-sm text-on-surface-variant">Pantau pesanan yang masuk gerbang drop-off pos pemeriksaan</p>
</div>
</div>
<div class="inline-flex items-center gap-2 bg-surface-container px-3 py-1.5 rounded-lg text-on-surface-variant font-label-md text-label-md">
<span class="material-symbols-outlined text-[16px]">filter_list</span>
<span><form method="get" class="flex items-center gap-2">
<select name="waktu" class="bg-surface-container rounded-lg p-2">
<?php foreach ([''=>'Semua jadwal','today'=>'Jatuh tempo hari ini','late'=>'Terlambat','future'=>'Belum jatuh tempo'] as $key=>$label): ?>
<option value="<?= e($key) ?>" <?= $timeFilter === $key ? 'selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
</select><button type="submit" class="font-bold">Filter</button>
</form></span>
</div>
</div>
<div class="overflow-x-auto rounded-xl bg-surface-container-lowest shadow-sm">
<table class="w-full text-left border-collapse">
<thead>
<tr class="bg-surface-container-low font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant">
<th class="py-3.5 px-space-md">Kode Booking</th>
<th class="py-3.5 px-space-md">Penyewa</th>
<th class="py-3.5 px-space-md">Periode Sewa</th>
<th class="py-3.5 px-space-md">Item yang Dipinjam</th>
<th class="py-3.5 px-space-md">Status Waktu</th>
<th class="py-3.5 px-space-md">Deposit Tersedia</th>
<th class="py-3.5 px-space-md text-right">Aksi Operasional</th>
</tr>
</thead>
<tbody class="divide-y divide-surface-container font-body-sm text-body-sm text-on-surface">
<?php foreach ($visibleRented as $r):
    $its = $rentedItems[$r['id']] ?? [];
    $late = (int) floor((strtotime($today) - strtotime($r['end_date'])) / 86400);
    $isSel = $sel && (int) $sel['id'] === (int) $r['id'];
?>
<tr class="<?= $isSel ? 'bg-secondary-fixed/15 hover:bg-secondary-fixed/25' : 'hover:bg-surface-container-low' ?> transition-colors">
<td class="py-4 px-space-md font-label-lg text-label-lg font-bold text-primary">
<?= e($r['booking_code']) ?>
<span class="block font-label-sm text-label-sm text-on-surface-variant font-normal"><?= e($r['basecamp']) ?></span>
</td>
<td class="py-4 px-space-md">
<span class="font-label-lg text-label-lg text-on-surface block"><?= e($r['renter_name']) ?></span>
<span class="text-on-surface-variant font-body-sm text-body-sm"><?= e($r['renter_phone']) ?></span>
</td>
<td class="py-4 px-space-md whitespace-nowrap">
<span class="block"><?= e(rentang_tanggal($r['start_date'], $r['end_date'])) ?></span>
</td>
<td class="py-4 px-space-md">
<div class="flex flex-col gap-1 max-w-xs">
<?php foreach ($its as $label): ?>
<span class="inline-flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-primary"></span><?= e($label) ?></span>
<?php endforeach; ?>
</div>
</td>
<td class="py-4 px-space-md whitespace-nowrap">
<?php if ($late > 0): ?>
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-error-container text-on-error-container font-label-md text-label-md font-bold">
<span class="material-symbols-outlined text-[14px]">warning</span> Terlambat <?= $late ?> Hari
</span>
<?php elseif ($late === 0): ?>
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-tertiary-fixed text-on-tertiary-fixed font-label-md text-label-md font-bold">
<span class="material-symbols-outlined text-[14px]">schedule</span> Jatuh Tempo Hari Ini
</span>
<?php else: ?>
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-md text-label-md font-bold">
<span class="material-symbols-outlined text-[14px]">check_circle</span> Sesuai Jadwal
</span>
<?php endif; ?>
</td>
<td class="py-4 px-space-md font-label-lg text-label-lg font-bold text-on-surface"><?= e(rupiah((float) $r['deposit'])) ?></td>
<td class="py-4 px-space-md text-right whitespace-nowrap">
<a href="<?= e(url('staff/pengembalian.php?booking=' . (int) $r['id'])) ?>#inspeksi" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-primary text-on-primary font-label-md text-label-md shadow-sm hover:bg-primary-container transition-all">
<span class="material-symbols-outlined text-[16px]">fact_check</span>
<span>Periksa Pengembalian</span>
</a>
</td>
</tr>
<?php endforeach; ?>
<?php if (!$visibleRented): ?>
<tr><td colspan="7" class="py-8 text-center text-on-surface-variant font-body-md text-body-md">Tidak ada sewa sesuai filter.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
</section>
<?php if (!$sel): ?>
<section id="inspeksi" class="rounded-2xl bg-surface-container-lowest p-space-xl shadow-sm text-on-surface-variant font-body-md text-body-md flex items-center gap-3">
<span class="material-symbols-outlined text-primary">fact_check</span>
<span>Pilih booking dari tabel di atas (tombol <strong>Periksa Pengembalian</strong>) untuk memulai pemeriksaan fisik.</span>
</section>
<?php else: $inCls = 'bg-surface-container-low text-on-surface font-label-md text-label-md px-2.5 py-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary'; ?>
<section id="inspeksi" class="relative rounded-2xl bg-surface-container-lowest p-space-xl shadow-xl overflow-hidden">
<div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-primary via-secondary to-tertiary-fixed-dim"></div>
<form method="post" action="<?= e(url('actions/pengembalian/process.php')) ?>" id="form-kembali" data-deposit="<?= (float) $sel['deposit'] ?>">
<?= csrf_field() ?>
<input type="hidden" name="booking_id" value="<?= (int) $sel['id'] ?>">
<div class="flex flex-col lg:flex-row lg:items-center justify-between pb-space-lg mb-space-lg gap-space-md">
<div class="flex items-center gap-space-md">
<div class="w-12 h-12 rounded-xl bg-primary-container text-on-primary flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[28px]">biotech</span>
</div>
<div>
<span class="px-2 py-0.5 rounded-full bg-primary text-on-primary font-label-sm text-label-sm font-bold">MODE INSPEKSI AKTIF</span>
<h2 class="font-headline-md text-headline-md text-on-surface mt-1">Pemeriksaan Fisik Pengembalian - Kode Booking <?= e($sel['booking_code']) ?></h2>
<div class="flex items-center gap-4 mt-0.5 text-on-surface-variant font-body-sm text-body-sm">
<span>Penyewa: <strong class="text-on-surface"><?= e($sel['renter_name']) ?></strong> (<?= e($sel['renter_phone']) ?>)</span>
<span>•</span>
<span>Petugas: <strong class="text-on-surface"><?= e(current_user()['nama'] ?? 'Staff') ?></strong></span>
</div>
</div>
</div>
<a href="<?= e(url('staff/pengembalian.php')) ?>" class="px-3 py-1.5 rounded-lg bg-surface-container font-label-sm text-label-sm text-on-surface-variant self-start lg:self-center">Tutup</a>
</div>
<div class="overflow-x-auto rounded-xl bg-surface-container-low mb-space-lg">
<table class="w-full text-left border-collapse">
<thead>
<tr class="bg-surface-container-high font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant">
<th class="py-3 px-space-md">Item Peralatan</th>
<th class="py-3 px-space-md">Dipinjam</th>
<th class="py-3 px-space-md">Kembali / Rusak / Hilang</th>
<th class="py-3 px-space-md">Kondisi (jika utuh)</th>
<th class="py-3 px-space-md">Biaya Ganti Rusak / Hilang (Rp)</th>
<th class="py-3 px-space-md">Deskripsi (wajib jika rusak/hilang)</th>
</tr>
</thead>
<tbody class="divide-y divide-surface-container font-body-sm text-body-sm">
<?php foreach ($selDemand as $eid => $qty): $n = 'item[' . e($eid) . ']'; ?>
<tr class="bg-surface-container-lowest">
<td class="py-4 px-space-md">
<span class="font-label-lg text-label-lg font-bold text-on-surface block"><?= e($selNames[$eid]['name'] ?? $eid) ?></span>
<span class="text-on-surface-variant font-label-sm text-label-sm">SKU: <?= e($selNames[$eid]['sku'] ?? '-') ?></span>
</td>
<td class="py-4 px-space-md font-label-md text-label-md text-on-surface"><?= (int) $qty ?> Unit</td>
<td class="py-4 px-space-md">
<div class="flex items-center gap-1.5">
<input class="<?= $inCls ?> w-16" type="number" min="0" name="<?= $n ?>[returned]" placeholder="<?= (int) $qty ?>" title="Jumlah kembali (kosong = sisanya setelah dikurangi hilang)"/>
<input class="<?= $inCls ?> w-16" type="number" min="0" name="<?= $n ?>[damaged]" placeholder="0" title="Jumlah rusak"/>
<input class="<?= $inCls ?> w-16" type="number" min="0" name="<?= $n ?>[missing]" placeholder="0" title="Jumlah hilang"/>
</div>
</td>
<td class="py-4 px-space-md">
<select class="<?= $inCls ?> font-bold" name="<?= $n ?>[condition]">
<option>Prima</option><option>Perlu Cuci</option><option>Servis Ringan</option>
</select>
</td>
<td class="py-4 px-space-md">
<div class="flex items-center gap-1.5">
<input class="<?= $inCls ?> w-28 calc-cost" type="number" min="0" name="<?= $n ?>[damaged_cost]" placeholder="Rusak" title="Total biaya unit rusak"/>
<input class="<?= $inCls ?> w-28 calc-cost" type="number" min="0" name="<?= $n ?>[missing_cost]" placeholder="Hilang" title="Total biaya unit hilang"/>
</div>
</td>
<td class="py-4 px-space-md">
<textarea class="<?= $inCls ?> w-full min-w-[200px]" rows="2" name="<?= $n ?>[notes]" placeholder="Contoh: frame nomor 3 patah"></textarea>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg mb-space-lg">
<div class="lg:col-span-7 bg-surface-container-low p-space-lg rounded-xl space-y-2">
<label class="font-label-md text-label-md text-on-surface font-bold flex items-center gap-1.5">
<span class="material-symbols-outlined text-[18px] text-primary">edit_note</span>
Keterangan Akhir Pemeriksaan (Log Operasional)
</label>
<textarea class="w-full bg-surface-container-lowest text-on-surface p-3 rounded-lg font-body-sm text-body-sm focus:outline-none focus:ring-2 focus:ring-primary" rows="3" name="notes"></textarea>
<span class="font-label-sm text-label-sm text-on-surface-variant">Catatan ini tersimpan di riwayat booking dan Catatan Tindakan.</span>
</div>
<div class="lg:col-span-5 bg-surface-container-high p-space-lg rounded-xl flex flex-col gap-space-sm">
<div class="flex items-center justify-between">
<h3 class="font-headline-sm text-headline-sm text-on-surface">Rekapitulasi Deposit &amp; Denda</h3>
<span class="material-symbols-outlined text-[20px] text-secondary">receipt_long</span>
</div>
<div class="space-y-2 font-body-sm text-body-sm">
<div class="flex justify-between text-on-surface-variant"><span>Deposit Diterima</span><span class="font-bold text-on-surface"><?= e(rupiah((float) $sel['deposit'])) ?></span></div>
<div class="flex justify-between text-error"><span>Biaya Ganti Kerusakan/Kehilangan</span><span class="font-bold" id="rekap-biaya">-Rp0</span></div>
<div class="flex justify-between text-on-surface-variant"><span>Dipotong dari Deposit</span><span class="font-bold text-on-surface" id="rekap-potong">-Rp0</span></div>
</div>
<div class="bg-surface-container-lowest p-space-md rounded-xl">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant block">Sisa Deposit Dikembalikan</span>
<span class="font-headline-md text-headline-md text-primary font-bold" id="rekap-sisa">Rp0</span>
<span class="block font-label-sm text-label-sm text-error" id="rekap-kurang"></span>
</div>
</div>
</div>
<div class="flex flex-col sm:flex-row items-center justify-between gap-space-md pt-space-md">
<div class="flex items-center gap-2 text-on-surface-variant font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[18px] text-secondary">security_update_good</span>
<span>Unit rusak/hilang otomatis keluar dari stok layak sewa, dan booking ditutup (selesai).</span>
</div>
<div class="flex items-start gap-3 p-4 mb-4 rounded-xl border border-outline-variant bg-surface-container-low">
    <input
        type="checkbox"
        name="refund_confirmed"
        id="refund_confirmed"
        value="1"
        class="w-5 h-5 mt-1 accent-green-700 cursor-pointer"
    >
    <label for="refund_confirmed" class="text-sm cursor-pointer">
        Saya mengonfirmasi bahwa sisa deposit telah
        dikembalikan kepada penyewa.
    </label>
</div>
<button class="px-6 py-2.5 rounded-lg bg-primary text-on-primary font-label-lg text-label-lg shadow-sm hover:bg-primary-container transition-transform active:scale-95 flex items-center gap-2" type="submit" onclick="return confirm('Selesaikan pengembalian dan tutup transaksi ini?')">
<span class="material-symbols-outlined text-[18px]">verified</span>
<span>Selesaikan Pengembalian &amp; Tutup Transaksi</span>
</button>
</div>
</form>
<script>
(function () {
  var form = document.getElementById('form-kembali');
  if (!form) { return; }
  var deposit = parseFloat(form.getAttribute('data-deposit')) || 0;
  function rp(n) { return 'Rp' + Math.round(n).toLocaleString('id-ID'); }
  function hitung() {
    var total = 0;
    form.querySelectorAll('.calc-cost').forEach(function (el) { total += parseFloat(el.value) || 0; });
    var potong = Math.min(deposit, total);
    document.getElementById('rekap-biaya').textContent = '-' + rp(total);
    document.getElementById('rekap-potong').textContent = '-' + rp(potong);
    document.getElementById('rekap-sisa').textContent = rp(deposit - potong);
    document.getElementById('rekap-kurang').textContent = total > deposit ? 'Kurang ' + rp(total - deposit) + ' menjadi kewajiban ganti penyewa.' : '';
  }
  form.addEventListener('input', hitung);
  hitung();
})();
</script>
</section>
<?php endif; ?>
<!-- Section 3: Unresolved Damage and Loss Claims Table -->
<section class="flex flex-col gap-space-md">
<div class="flex items-center justify-between">
<div class="flex items-center gap-3">
<div class="w-2.5 h-6 rounded-full bg-tertiary"></div>
<div>
<h2 class="font-headline-sm text-headline-sm text-on-surface tracking-tight">Laporan Kerusakan &amp; Kehilangan Belum Tuntas</h2>
<p class="font-body-sm text-body-sm text-on-surface-variant">Daftar kasus insiden peralatan luar ruang yang masih menunggu penyelesaian penagihan atau verifikasi fisik lanjutan</p>
</div>
</div>
<div class="flex items-center gap-2">
<button class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-surface-container text-on-surface-variant font-label-sm text-label-sm hover:bg-surface-container-high"
type="button"
onclick="window.location.href='<?= e(url('actions/laporan/export.php?type=pengembalian')) ?>'">
<span class="material-symbols-outlined text-[16px]">file_download</span>
<span>Ekspor Pengembalian CSV</span>
</button>
</div>
</div>
<div class="overflow-x-auto rounded-xl bg-surface-container-lowest shadow-sm">
<table class="w-full text-left border-collapse">
<thead>
<tr class="bg-surface-container-low font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant">
<th class="py-3.5 px-space-md">Kode Booking</th>
<th class="py-3.5 px-space-md">Penyewa</th>
<th class="py-3.5 px-space-md">Alat Rusak / Hilang</th>
<th class="py-3.5 px-space-md">Kondisi &amp; Bagian Rusak</th>
<th class="py-3.5 px-space-md">Biaya Kewajiban Ganti</th>
<th class="py-3.5 px-space-md">Status Pelunasan</th>
<th class="py-3.5 px-space-md text-right">Aksi</th>
</tr>
</thead>
<tbody class="divide-y divide-surface-container font-body-sm text-body-sm text-on-surface">
<?php foreach ($claims as $k): $hilang = $k['damage_type'] === 'missing'; ?>
<tr class="hover:bg-surface-container-low transition-colors<?= $hilang ? ' bg-tertiary-fixed/10' : '' ?>">
<td class="py-4 px-space-md font-label-lg text-label-lg font-bold text-on-surface"><?= e($k['booking_code']) ?></td>
<td class="py-4 px-space-md"><span class="font-label-lg text-label-lg text-on-surface block"><?= e($k['renter_name']) ?></span></td>
<td class="py-4 px-space-md"><span class="font-label-md text-label-md text-on-surface"><?= (int) $k['quantity'] ?>x <?= e($k['equipment_name']) ?></span></td>
<td class="py-4 px-space-md"><span class="text-on-surface-variant"><?= $hilang ? 'Hilang: ' : 'Rusak: ' ?><?= e($k['description']) ?></span></td>
<td class="py-4 px-space-md font-label-lg text-label-lg font-bold text-on-surface"><?= e(rupiah((float) $k['replacement_amount'])) ?></td>
<td class="py-4 px-space-md whitespace-nowrap">
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-tertiary-fixed text-on-tertiary-fixed font-label-md text-label-md font-bold">
<span class="material-symbols-outlined text-[14px]">pending</span> Belum Dibayar
</span>
</td>
<td class="py-4 px-space-md text-right whitespace-nowrap">
<form method="post" action="<?= e(url('actions/pengembalian/compensation.php')) ?>" class="inline-flex items-center gap-1.5">
<?= csrf_field() ?>
<input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
<button name="decision" value="paid" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-primary text-on-primary font-label-md text-label-md hover:bg-primary-container transition-colors" type="submit" onclick="return confirm('Konfirmasi pembayaran ganti rugi diterima?')">
<span class="material-symbols-outlined text-[16px]">paid</span>
<span>Konfirmasi Pembayaran Ganti Rugi</span>
</button>
<?php if ((current_user()['role'] ?? '') === 'admin'): ?>
<button name="decision" value="waived" class="px-3 py-1.5 rounded-lg bg-surface-container-highest text-on-surface font-label-md text-label-md hover:bg-surface-container-high transition-colors" type="submit" onclick="return confirm('Bebaskan klaim ini?')">Bebaskan</button>
<?php endif; ?>
</form>
</td>
</tr>
<?php endforeach; ?>
<?php if (!$claims): ?>
<tr><td colspan="7" class="py-8 text-center text-on-surface-variant font-body-md text-body-md">Tidak ada klaim yang belum tuntas.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
</section>
<section id="riwayat" class="rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
<h2 class="font-headline-sm text-headline-sm mb-4">Riwayat Pengembalian (20 terbaru)</h2>
<div class="overflow-x-auto"><table class="w-full text-left"><thead><tr><th>Kode Booking</th><th>Penyewa</th><th>Waktu Kembali</th><th>Status</th></tr></thead><tbody>
<?php foreach ($history as $h): ?>
<tr class="border-b border-surface-container"><td class="py-3"><?= e($h['booking_code']) ?></td><td><?= e($h['renter_name']) ?></td><td><?= e((string) $h['returned_at']) ?></td><td><?= e($h['return_status']) ?></td></tr>
<?php endforeach; ?>
<?php if (!$history): ?><tr><td colspan="4" class="py-4">Belum ada riwayat pengembalian.</td></tr><?php endif; ?>
</tbody></table></div></section>
</div></main>
<?php require __DIR__ . '/../includes/layout_staff_bottom.php'; ?>
