<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/staff_remaining.php';
remaining_role(['staff', 'admin']);
$pageTitle = "Reservasi";
$bodyClass = "bg-surface font-body-md text-on-surface antialiased";
$activeMenu = 'reservasi';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/staff_helpers.php';

$pdo = db();
$counts = array_fill_keys(['pending','confirmed','rented','completed','rejected','cancelled'], 0);
foreach ($pdo->query('SELECT booking_status, COUNT(*) n FROM bookings GROUP BY booking_status')->fetchAll() as $c) {
    $counts[$c['booking_status']] = (int) $c['n'];
}
$today = (int) $pdo->query('SELECT COUNT(*) FROM bookings WHERE created_at >= CURDATE() AND created_at < CURDATE() + INTERVAL 1 DAY')->fetchColumn();
$basecamps = $pdo->query('SELECT id, city FROM basecamps ORDER BY city')->fetchAll();
$get = static fn($k) => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
$q = $get('q'); $status = $get('status'); $basecamp = $get('basecamp');
if (!isset($counts[$status])) $status = '';
if (!in_array($basecamp, array_column($basecamps, 'id'), true)) $basecamp = '';
$from = $get('from'); $to = $get('to');
foreach (['from','to'] as $key) {
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $$key);
    if (!$d || $d->format('Y-m-d') !== $$key) $$key = '';
}
if ($from !== '' && $to !== '' && $from > $to) { [$from, $to] = [$to, $from]; }
$where = ['1=1']; $params = [];
if ($q !== '') { $where[] = '(b.booking_code LIKE ? OR b.renter_name LIKE ? OR b.renter_phone LIKE ?)'; $params = array_merge($params, array_fill(0,3,'%'.$q.'%')); }
if ($status !== '') { $where[] = 'b.booking_status = ?'; $params[] = $status; }
if ($basecamp !== '') { $where[] = 'b.basecamp_id = ?'; $params[] = $basecamp; }
if ($from !== '') { $where[] = 'b.end_date >= ?'; $params[] = $from; }
if ($to !== '') { $where[] = 'b.start_date <= ?'; $params[] = $to; }
$condition = implode(' AND ', $where);
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings b WHERE $condition");
$stmt->execute($params); $total = (int) $stmt->fetchColumn();
$size = 10; $pages = max(1, (int) ceil($total / $size));
$page = min($pages, max(1, (int) $get('page'))); $offset = ($page - 1) * $size;
$stmt = $pdo->prepare("SELECT b.*, EXISTS (SELECT 1 FROM cancellations c WHERE c.booking_id = b.id AND c.status IN ('pending','approved')) AS has_cancellation,
    bc.city AS basecamp FROM bookings b JOIN basecamps bc ON bc.id=b.basecamp_id WHERE $condition ORDER BY (b.booking_status='pending') DESC, b.created_at DESC, b.id DESC LIMIT $size OFFSET $offset");
$stmt->execute($params); $rows = $stmt->fetchAll();
$link = static fn(array $changes = []) => url('staff/reservasi.php?' . http_build_query(array_merge(['q'=>$q,'status'=>$status,'basecamp'=>$basecamp,'from'=>$from,'to'=>$to,'page'=>$page], $changes)));
$detail = null; $detailItems = [];
$id = filter_var($get('detail'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
if ($id) {
    $stmt = $pdo->prepare('SELECT b.*, bc.city AS basecamp FROM bookings b JOIN basecamps bc ON bc.id=b.basecamp_id WHERE b.id=?');
    $stmt->execute([$id]); $detail = $stmt->fetch();
    if ($detail) { $stmt = $pdo->prepare('SELECT item_name, quantity FROM booking_items WHERE booking_id=? ORDER BY id'); $stmt->execute([$id]); $detailItems=$stmt->fetchAll(); }
}

require_once __DIR__ . '/../includes/payment_validation.php';
$paymentCandidate = null;
$paymentMeta = null;
$operationalDate = date('Y-m-d');
$summary = staff_reservation_summary($pdo, $operationalDate);
$scheduleExpired = $detail && $detail['end_date'] < $operationalDate;
$detailPayments = [];
$paymentIssue = '';
$pickupDetail = null;
$hasCancellation = false;

if ($detail) {
    $stmt = $pdo->prepare(
        'SELECT * FROM pickup_records
         WHERE booking_id = ?
         LIMIT 1'
    );

    $stmt->execute([$detail['id']]);
    $pickupDetail = $stmt->fetch() ?: null;

    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM cancellations
         WHERE booking_id = ?
         AND status IN ('pending', 'approved')"
    );

    $stmt->execute([$detail['id']]);
    $hasCancellation = (int) $stmt->fetchColumn() > 0;
    $stmt = $pdo->prepare('SELECT * FROM payments WHERE booking_id=? ORDER BY id');
    $stmt->execute([$detail['id']]);
    $detailPayments = $stmt->fetchAll();
    if ($detail['booking_status'] === 'confirmed' && $detail['payment_status'] === 'pending') {
        try {
            $candidate = dummy_payment_candidate($detail, $detailPayments, $hasCancellation, true);
            $paymentMeta = dummy_payment_submission($candidate);
            if (($paymentMeta['state'] ?? '') === 'submitted') $paymentCandidate = $candidate;
            else $paymentIssue = 'Menunggu penyewa mengirim konfirmasi pembayaran.';
        } catch (DomainException $e) {
            $paymentIssue = $hasCancellation || (count($detailPayments) === 1
                && $detailPayments[0]['payment_method'] === 'dummy'
                && $detailPayments[0]['payment_status'] === 'pending')
                ? $e->getMessage()
                : 'Data pembayaran belum sesuai. Periksa riwayat pembayaran reservasi ini.';
        }
        if ($scheduleExpired && !$paymentCandidate && !$hasCancellation) {
            $paymentIssue = 'Jadwal sewa telah berakhir. Pembayaran tidak dapat disetujui.';
        }
    }
}

$items = [];
$paymentRows = [];
if ($rows) {
    $ids = array_column($rows, 'id');
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $s = $pdo->prepare("SELECT booking_id, item_name, quantity FROM booking_items WHERE booking_id IN ($ph) ORDER BY id");
    $s->execute($ids);
    foreach ($s->fetchAll() as $it) {
        $items[$it['booking_id']][] = $it['quantity'] . 'x ' . $it['item_name'];
    }
    $s = $pdo->prepare("SELECT booking_id, payment_method, payment_status, notes FROM payments WHERE booking_id IN ($ph)");
    $s->execute($ids);
    foreach ($s->fetchAll() as $p) $paymentRows[$p['booking_id']][] = $p;
}

$statusUi = [
    'pending'   => ['Menunggu Keputusan', 'bg-tertiary-fixed text-on-tertiary-fixed'],
    'confirmed' => ['Dikonfirmasi', 'bg-secondary-fixed text-on-secondary-fixed'],
    'rented'    => ['Sedang Disewa', 'bg-primary-fixed text-on-primary-fixed'],
    'completed' => ['Selesai', 'bg-surface-container-high text-on-surface-variant'],
    'rejected'  => ['Ditolak', 'bg-error-container text-on-error-container'],
    'cancelled' => ['Dibatalkan', 'bg-error-container text-on-error-container'],
];
$payUi = [
    'paid'     => ['Lunas', 'bg-secondary-fixed text-on-secondary-fixed', 'check_circle'],
    'pending'  => ['Menunggu Bayar', 'bg-tertiary-fixed text-on-tertiary-fixed', 'schedule'],
    'unpaid'   => ['Belum Bayar', 'bg-surface-container-high text-on-surface-variant', 'hourglass_empty'],
    'refunded' => ['Refund', 'bg-surface-container-high text-on-surface-variant', 'undo'],
];
require __DIR__ . '/../includes/layout_staff_top.php';
?>
<main class="cr-reservasi relative pt-16 min-h-screen bg-surface w-full px-space-xl py-space-xl"><div class="flex flex-col w-full">
<?php if (!$detail): ?><?= staff_flash_render() ?><?php endif; ?>
<!-- Top Breadcrumb & Page Introduction Header -->
<div class="flex flex-col gap-space-xs mb-space-lg">
<nav class="flex items-center gap-2 text-on-surface-variant font-label-md text-label-md">
<span class="hover:text-primary transition-colors cursor-pointer">Operasional</span>
<span class="material-symbols-outlined text-[14px]">chevron_right</span>
<span class="text-primary font-bold">Manajemen Reservasi</span>
<span class="material-symbols-outlined text-[14px]">chevron_right</span>
<span class="text-outline text-label-sm">Daftar Reservasi</span>
</nav>
<div class="flex flex-col lg:flex-row lg:items-end justify-between gap-space-md pt-space-xs">
<div>
<h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight leading-tight">
          Manajemen Reservasi &amp; Booking Sewa
        </h1>
<p class="font-body-md text-body-md text-on-surface-variant max-w-3xl mt-1">
          Verifikasi pesanan masuk, pantau status pembayaran, serah terima gear basecamp, dan kelola penerbitan surat jalan.
        </p>
</div>
<div class="flex items-center gap-space-sm flex-wrap">
<button class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-surface-container-high text-on-surface hover:bg-surface-container-highest transition-colors font-label-lg text-label-lg shadow-sm"
type="button"
onclick="window.location.href='<?= e(url('actions/laporan/export.php?type=reservasi')) ?>'">
<span class="material-symbols-outlined text-[18px] text-primary">download</span>
<span>Ekspor Laporan (.CSV)</span>
</button>
<button class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-surface-container-high text-on-surface hover:bg-surface-container-highest transition-colors font-label-lg text-label-lg shadow-sm" type="button"
onclick="window.open('<?= e(url('actions/reservasi/print-jadwal.php' . ($basecamp !== '' ? '?basecamp=' . urlencode($basecamp) : ''))) ?>', '_blank')"
title="Cetak jadwal serah terima hari ini">
<span class="material-symbols-outlined text-[18px] text-primary">print</span>
<span>Cetak Jadwal Serah</span>
</button>
</div>
</div>
</div>
<!-- KPI Metrik Ringkas Grid (4 Cards) -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-space-md mb-space-xl">
<!-- Total Booking -->
<div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm relative overflow-hidden flex flex-col justify-between">
<div class="flex items-start justify-between">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant font-bold">Total Booking Hari Ini</span>
<span class="font-headline-md text-headline-md text-on-surface mt-1"><?= $today ?> Reservasi</span>
</div>
<div class="w-10 h-10 rounded-lg bg-surface-container flex items-center justify-center text-primary">
<span class="material-symbols-outlined text-[22px]">calendar_month</span>
</div>
</div>
<div class="mt-4 flex items-center gap-1.5 text-on-surface-variant font-label-sm text-label-sm">
<span>Booking dibuat hari ini</span>
</div>
</div>
<!-- Menunggu Konfirmasi -->
<div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm relative overflow-hidden flex flex-col justify-between">
<div class="flex items-start justify-between">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-tertiary font-bold">Menunggu Konfirmasi</span>
<span class="font-headline-md text-headline-md text-tertiary-container mt-1"><?= $summary['actionable'] ?> Pesanan</span>
</div>
<div class="w-10 h-10 rounded-lg bg-tertiary-fixed flex items-center justify-center text-tertiary">
<span class="material-symbols-outlined text-[22px]">pending_actions</span>
</div>
</div>
<div class="mt-4 flex items-center justify-between">
<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-tertiary-fixed text-on-tertiary-fixed font-label-sm text-label-sm font-bold">
<span class="w-1.5 h-1.5 rounded-full bg-tertiary-container animate-pulse"></span>
          <?= $summary['expired'] ? $summary['expired'] . ' lewat jadwal, perlu ditinjau' : ($summary['actionable'] ? 'Jadwal masih berlaku' : 'Tidak ada antrean') ?>
        </span>
</div>
</div>
<!-- Siap Ambil / Siap Serah -->
<div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm relative overflow-hidden flex flex-col justify-between">
<div class="flex items-start justify-between">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary font-bold">Siap Ambil Hari Ini</span>
<span class="font-headline-md text-headline-md text-secondary mt-1"><?= $summary['ready'] ?> Pesanan</span>
</div>
<div class="w-10 h-10 rounded-lg bg-secondary-fixed flex items-center justify-center text-on-secondary-fixed-variant">
<span class="material-symbols-outlined text-[22px]">package_2</span>
</div>
</div>
<div class="mt-4 flex items-center justify-between">
<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm font-bold">
          <?= $summary['ready'] ? 'Lunas dan terjadwal' : 'Belum ada antrean' ?>
        </span>
<span class="font-label-sm text-label-sm text-outline">Semua basecamp</span>
</div>
</div>
<!-- Sedang Disewa Lapangan -->
<div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm relative overflow-hidden flex flex-col justify-between">
<div class="flex items-start justify-between">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-primary font-bold">Sedang Disewa Lapangan</span>
<span class="font-headline-md text-headline-md text-primary mt-1"><?= $counts['rented'] ?> Booking</span>
</div>
<div class="w-10 h-10 rounded-lg bg-primary-fixed flex items-center justify-center text-on-primary-fixed-variant">
<span class="material-symbols-outlined text-[22px]">terrain</span>
</div>
</div>
<div class="mt-4 flex items-center justify-between">
<div class="w-full bg-surface-container-high rounded-full h-1.5 overflow-hidden">
<div class="bg-primary h-full rounded-full" style="width: <?= array_sum($counts) ? round($counts['rented'] / array_sum($counts) * 100) : 0 ?>%;"></div>
</div>
<span class="font-label-sm text-label-sm text-on-surface-variant font-bold ml-2"><?= array_sum($counts) ? round($counts['rented'] / array_sum($counts) * 100) : 0 ?>%</span>
</div>
</div>
</div>
<!-- Filter, Search & Status Segment Toolbar -->
<div class="cr-filters bg-surface-container-lowest rounded-xl p-space-md shadow-sm mb-space-lg flex flex-col gap-space-md">
<form method="get" class="flex flex-wrap items-end gap-3">
<label class="flex flex-col gap-1 flex-1">Cari reservasi<input class="px-3 py-2 rounded-lg bg-surface-container-low" name="q" value="<?= e($q) ?>" placeholder="Kode, nama, atau WA"></label>
<input type="hidden" name="status" value="<?= e($status) ?>">
<label class="flex flex-col gap-1">Basecamp<select name="basecamp" class="px-3 py-2 rounded-lg bg-surface-container-low"><option value="">Semua</option><?php foreach ($basecamps as $bc): ?><option value="<?= e($bc['id']) ?>" <?= $basecamp === $bc['id'] ? 'selected' : '' ?>><?= e($bc['city']) ?></option><?php endforeach; ?></select></label>
<label class="flex flex-col gap-1">Jadwal dari<input type="date" name="from" value="<?= e($from) ?>" class="px-3 py-2 rounded-lg bg-surface-container-low"></label>
<label class="flex flex-col gap-1">Jadwal sampai<input type="date" name="to" value="<?= e($to) ?>" class="px-3 py-2 rounded-lg bg-surface-container-low"></label>
<button type="submit" class="px-4 py-2 rounded-lg bg-primary text-on-primary">Cari</button>
<a href="<?= e(url('staff/reservasi.php')) ?>" class="px-4 py-2 rounded-lg bg-surface-container">Reset</a>
</form>
<div class="flex items-center gap-2 overflow-x-auto pb-1 text-label-md font-label-md">
<?php foreach (array_merge([''=>['Semua Status']], $statusUi) as $key=>$ui): ?>
<a href="<?= e($link(['status'=>$key,'page'=>1])) ?>" class="px-3.5 py-1.5 rounded-full shrink-0 <?= $status === $key ? 'bg-primary text-on-primary font-bold' : 'bg-surface-container text-on-surface-variant' ?>"><?= e($ui[0]) ?> (<?= $key === '' ? array_sum($counts) : $counts[$key] ?>)</a>
<?php endforeach; ?>
</div>
<p class="text-label-sm text-on-surface-variant">Kartu di atas merangkum semua basecamp. Tab status juga memuat reservasi yang jadwalnya sudah berakhir.</p>
</div>
<!-- Main Reservation Table Container -->
<div class="cr-list bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden mb-space-xl">
<div class="overflow-x-auto">
<table class="w-full text-left border-collapse">
<thead>
<tr class="bg-surface-container text-on-surface-variant font-label-sm text-label-sm uppercase tracking-wider">
<th class="py-3.5 px-space-md font-bold">KODE &amp; WAKTU</th>
<th class="py-3.5 px-space-md font-bold">PENYEWA &amp; KONTAK</th>
<th class="py-3.5 px-space-md font-bold">JADWAL &amp; DURASI</th>
<th class="py-3.5 px-space-md font-bold">UNIT PERLENGKAPAN</th>
<th class="py-3.5 px-space-md font-bold">BIAYA SEWA</th>
<th class="py-3.5 px-space-md font-bold">PEMBAYARAN</th>
<th class="py-3.5 px-space-md font-bold">STATUS SEWA</th>
<th class="py-3.5 px-space-md font-bold text-right">AKSI CEPAT</th>
</tr>
</thead>
<tbody class="divide-y divide-surface-container font-body-sm text-body-sm">
<?php foreach ($rows as $r):
    [$stLabel, $stCls] = $statusUi[$r['booking_status']] ?? [$r['booking_status'], 'bg-surface-container text-on-surface'];
    [$pyLabel, $pyCls, $pyIcon] = $payUi[$r['payment_status']] ?? [$r['payment_status'], 'bg-surface-container text-on-surface', 'info'];
    if (in_array($r['payment_status'], ['pending','unpaid'], true)) $pyLabel = dummy_payment_display_label($r, $paymentRows[$r['id']] ?? []);
    $its = $items[$r['id']] ?? [];
    $isPending = $r['booking_status'] === 'pending';
?>
<tr class="<?= $isPending ? 'bg-secondary-fixed/15 hover:bg-secondary-fixed/25' : 'hover:bg-surface-container-low' ?> transition-colors">
<td class="py-4 px-space-md align-top">
<div class="flex flex-col">
<span class="font-label-lg text-label-lg font-bold text-on-surface">#<?= e($r['booking_code']) ?></span>
<span class="text-outline text-label-sm font-label-sm mt-0.5"><?= e(waktu_pendek($r['created_at'])) ?></span>
<span class="mt-1 text-label-sm font-label-sm px-1.5 py-0.5 rounded bg-surface-container-high text-on-surface-variant inline-block w-max"><?= e($r['basecamp']) ?></span>
</div>
</td>
<td class="py-4 px-space-md align-top">
<div class="flex items-start gap-2.5">
<div class="w-9 h-9 rounded-full bg-primary-container text-on-primary-container font-bold flex items-center justify-center text-label-md shrink-0"><?= e(inisial($r['renter_name'])) ?></div>
<div class="flex flex-col">
<span class="font-label-lg text-label-lg font-bold text-on-surface"><?= e($r['renter_name']) ?></span>
<div class="flex items-center gap-1 text-outline font-label-sm text-label-sm mt-0.5">
<span class="material-symbols-outlined text-[14px] text-primary">verified</span>
<span><?= e($r['renter_phone']) ?></span>
</div>
<span class="text-label-sm font-label-sm text-on-surface-variant"><?= e($r['destination_mountain'] ?? '-') ?></span>
</div>
</div>
</td>
<td class="py-4 px-space-md align-top">
<div class="flex flex-col">
<span class="font-label-md text-label-md font-bold text-on-surface"><?= e(rentang_tanggal($r['start_date'], $r['end_date'])) ?></span>
<span class="text-primary font-bold font-label-sm text-label-sm mt-0.5 flex items-center gap-1">
<span class="material-symbols-outlined text-[14px]">timelapse</span> <?= (int) $r['total_days'] ?> Hari Sewa
</span>
</div>
</td>
<td class="py-4 px-space-md align-top">
<div class="flex flex-col gap-1 max-w-[200px]">
<?php if (isset($its[0])): ?><span class="text-on-surface font-medium truncate font-label-md text-label-md">• <?= e($its[0]) ?></span><?php endif; ?>
<?php if (isset($its[1])): ?><span class="text-on-surface-variant truncate font-label-sm text-label-sm">• <?= e($its[1]) ?></span><?php endif; ?>
<?php if (count($its) > 2): ?><span class="text-outline font-label-sm text-label-sm">+ <?= count($its) - 2 ?> item lainnya</span><?php endif; ?>
</div>
</td>
<td class="py-4 px-space-md align-top">
<div class="flex flex-col">
<span class="font-label-lg text-label-lg font-bold text-on-surface"><?= e(rupiah((float) $r['total_amount'])) ?></span>
<span class="text-label-sm font-label-sm text-outline">Sewa: <?= e(rupiah((float) $r['subtotal'])) ?></span>
</div>
</td>
<td class="py-4 px-space-md align-top">
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full <?= $pyCls ?> font-bold font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[14px]"><?= $pyIcon ?></span> <?= e($pyLabel) ?>
</span>
</td>
<td class="py-4 px-space-md align-top">
<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full <?= $stCls ?> font-bold font-label-sm text-label-sm"><?= e($isPending && $r['end_date'] < $operationalDate ? 'Jadwal berakhir' : $stLabel) ?></span>
</td>
<td class="py-4 px-space-md align-top text-right">
<?php if ($isPending && $r['has_cancellation']): ?>
<a class="text-primary font-bold" href="<?= e(url('staff/pembatalan.php')) ?>">Tinjau pembatalan</a>
<?php elseif ($isPending): ?>
<form method="post" action="<?= e(url('actions/reservasi/confirm.php')) ?>" class="flex items-center justify-end gap-1.5">
<?= csrf_field() ?>
<input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
<input type="hidden" name="note" value="">
<?php if ($r['end_date'] >= $operationalDate): ?>
<button name="decision" value="confirm" class="px-2.5 py-1.5 rounded-lg bg-primary text-on-primary font-label-sm text-label-sm font-bold hover:bg-secondary transition-colors" type="submit">Konfirmasi</button>
<?php endif; ?>
<button name="decision" value="reject" class="px-2.5 py-1.5 rounded-lg bg-error-container text-on-error-container font-label-sm text-label-sm font-bold" type="submit" onclick="var n = prompt('Alasan penolakan:'); if (!n) { return false; } this.form.note.value = n;">Tolak</button>
</form>
<?php endif; ?>
<a class="cr-detail inline-block mt-2 text-primary font-bold" href="<?= e($link(['detail'=>$r['id']])) ?>#detail-reservasi">Detail</a>
</td>
</tr>
<?php endforeach; ?>
<?php if (!$rows): ?>
<tr><td colspan="8" class="py-8 text-center text-on-surface-variant font-body-md text-body-md">Tidak ada reservasi yang ditemukan.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
<!-- Table Pagination Footer -->
<div class="cr-pages px-space-md py-3.5 bg-surface-container-low flex items-center justify-between gap-3">
<span>Menampilkan <?= $total ? $offset+1 : 0 ?>–<?= min($offset+$size,$total) ?> dari <?= $total ?> reservasi</span>
<div class="flex items-center gap-3">
<?php if ($page > 1): ?><a href="<?= e($link(['page'=>$page-1])) ?>" class="text-primary font-bold">Sebelumnya</a><?php endif; ?>
<span>Halaman <?= $page ?> / <?= $pages ?></span>
<?php if ($page < $pages): ?><a href="<?= e($link(['page'=>$page+1])) ?>" class="text-primary font-bold">Selanjutnya</a><?php endif; ?>
</div></div></div>
<?php if ($detail): ?>
<div id="detail-reservasi" class="scroll-mt-20 bg-surface-container-lowest rounded-2xl shadow-xl overflow-hidden mb-space-xl">
<?= staff_flash_render() ?>
<div class="bg-[#1f3d2b] text-surface px-space-lg py-4 flex justify-between items-center">
<h2 class="font-headline-sm">Detail Reservasi #<?= e($detail['booking_code']) ?></h2>
<div class="flex items-center gap-4">
<?php if (in_array($detail['booking_status'], ['confirmed', 'rented', 'completed'], true)): ?>
<a href="<?= e(url('actions/reservasi/print-surat-jalan.php?id=' . (int) $detail['id'])) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-secondary-fixed font-bold"><span class="material-symbols-outlined text-[18px]">print</span>Cetak Surat Jalan</a>
<?php endif; ?>
<a href="<?= e($link()) ?>" class="text-secondary-fixed">Tutup</a>
</div>
</div>
<div class="p-space-lg grid grid-cols-1 lg:grid-cols-2 gap-space-md">
<div class="bg-surface-container-low rounded-xl p-space-md space-y-2">
<h3 class="font-bold text-primary">Data Penyewa &amp; Jadwal</h3>
<p>Nama: <?= e($detail['renter_name']) ?></p><p>Email: <?= e($detail['renter_email']) ?></p><p>Telepon: <?= e($detail['renter_phone']) ?></p>
<p>Basecamp: <?= e($detail['basecamp']) ?></p><p>Tujuan: <?= e($detail['destination_mountain'] ?? '-') ?></p>
<p>Jadwal: <?= e(rentang_tanggal($detail['start_date'],$detail['end_date'])) ?></p>
<p>Catatan: <?= e($detail['notes'] ?? '-') ?></p>
</div>
<div class="bg-surface-container-low rounded-xl p-space-md space-y-2">
<h3 class="font-bold text-primary">Perlengkapan &amp; Biaya</h3>
<?php foreach ($detailItems as $it): ?><p><?= (int)$it['quantity'] ?> × <?= e($it['item_name']) ?></p><?php endforeach; ?>
<p>Subtotal: <?= e(rupiah((float)$detail['subtotal'])) ?></p><p>Total: <?= e(rupiah((float)$detail['total_amount'])) ?></p>
<p>Status: <?= e($statusUi[$detail['booking_status']][0] ?? $detail['booking_status']) ?></p>
<p>Pembayaran: <?= e(dummy_payment_display_label($detail, $detailPayments)) ?></p>

<?php if ($paymentCandidate): ?>
<form method="post" action="<?= e(url('actions/pembayaran/validate.php')) ?>" class="rounded-xl bg-surface-container-lowest p-3 space-y-2">
<?= csrf_field() ?>
<input type="hidden" name="id" value="<?= (int)$detail['id'] ?>">
<p class="font-bold text-primary">Verifikasi konfirmasi pembayaran User</p>
<input type="hidden" name="submission_token" value="<?= e($paymentMeta['token']) ?>">
<p>Metode: <?= e(dummy_payment_method_label($paymentMeta['method'])) ?></p>
<p>Konfirmasi User: <?= e($paymentMeta['at']) ?> WIB</p>
<?php if ($scheduleExpired): ?><p class="text-error">Jadwal berakhir. Konfirmasi hanya dapat ditolak.</p><?php endif; ?>
<p><?= e($paymentCandidate['payment_code']) ?> · <?= e(rupiah((float)$paymentCandidate['amount'])) ?></p>
<label class="flex items-center gap-2"><input type="checkbox" name="simulation_confirmed" value="1" required> Saya mengonfirmasi pembayaran.</label>
<?php if (!$scheduleExpired): ?><button class="bg-primary text-on-primary rounded-lg px-4 py-2 font-bold" type="submit" name="decision" value="approve">Validasi Pembayaran</button><?php endif; ?>
<button class="bg-error-container text-on-error-container rounded-lg px-4 py-2 font-bold" type="submit" name="decision" value="reject">Tolak Konfirmasi</button>
</form>
<?php elseif ($paymentIssue !== ''): ?><p class="text-sm text-error"><?= e($paymentIssue) ?></p><?php endif; ?>
<?php foreach ($detailPayments as $dp): $dm = dummy_payment_submission($dp); if ($dm && $dm['state'] === 'approved'): ?><p class="text-sm">Metode tervalidasi: <?= e(dummy_payment_method_label($dm['method'])) ?> · <?= e($dm['at']) ?> WIB</p><?php endif; endforeach; ?>
<?php if (in_array($detail['booking_status'], ['confirmed', 'rented'], true)):
    $depStmt = $pdo->prepare("SELECT deposit_amount, deduction_amount, refund_amount, deposit_status FROM deposit_records WHERE booking_id = ? ORDER BY id DESC LIMIT 1");
    $depStmt->execute([(int) $detail['id']]);
    $depRow = $depStmt->fetch();
    $depLocked = $depRow && $depRow['deposit_status'] !== 'pending' && !($depRow['deposit_status'] === 'received' && (float) $depRow['deduction_amount'] == 0.0 && (float) $depRow['refund_amount'] == 0.0);
?>
<form method="post" action="<?= e(url('actions/reservasi/deposit.php')) ?>" class="rounded-xl bg-surface-container-lowest p-3 space-y-2">
<?= csrf_field() ?>
<input type="hidden" name="id" value="<?= (int)$detail['id'] ?>">
<p class="font-bold text-primary">Deposit jaminan</p>
<p class="text-sm">Saat ini: <strong><?= $depRow && $depRow['deposit_status'] === 'received' ? e(rupiah((float)$depRow['deposit_amount'])) . ' (diterima)' : 'belum dicatat' ?></strong></p>
<?php if ($hasCancellation): ?>
<p class="text-sm">Selesaikan pengajuan pembatalan sebelum mengubah deposit.</p>
<?php elseif ($detail['booking_status'] === 'confirmed' && $scheduleExpired): ?>
<p class="text-sm">Jadwal pengambilan telah berakhir. Deposit tidak dapat diubah.</p>
<?php elseif ($detail['payment_status'] !== 'paid'): ?>
<p class="text-sm text-error">
    Pembayaran sewa harus lunas sebelum deposit dapat dicatat atau diubah.
</p>
<?php elseif ($depLocked): ?><p class="text-sm text-on-surface-variant">Deposit sudah diproses saat pengembalian dan tidak dapat diubah.</p>
<?php else: ?>
<label class="block text-sm font-semibold">Nominal (Rp, tanpa titik atau koma)<input type="number" name="amount" min="1" max="10000000" step="1" required value="<?= $depRow && $depRow['deposit_status'] === 'received' ? (int)$depRow['deposit_amount'] : '' ?>" class="block w-full mt-1 rounded-lg p-2 bg-surface-container-low"></label>
<label class="block text-sm font-semibold">Catatan (opsional)<input type="text" name="note" maxlength="300" class="block w-full mt-1 rounded-lg p-2 bg-surface-container-low"></label>
<button class="bg-primary text-on-primary rounded-lg px-4 py-2 font-bold" type="submit"><?= $depRow && $depRow['deposit_status'] === 'received' ? 'Ubah Deposit' : 'Catat Deposit' ?></button>
<?php endif; ?>
</form>
<?php endif; ?>

<hr class="my-4 border-outline-variant">

<h3 class="font-bold text-primary">
    Serah Terima Peralatan
</h3>

<?php if ($pickupDetail): ?>

    <p>
        Status pickup:
        <strong>
            <?= e([
                'pending' => 'Menunggu Pengambilan',
                'verified' => 'Terverifikasi',
                'handed_over' => 'Sudah Diserahkan'
            ][$pickupDetail['pickup_status']]
                ?? $pickupDetail['pickup_status']) ?>
        </strong>
    </p>

    <?php if ($pickupDetail['picked_up_at']): ?>
        <p>
            Waktu pengambilan:
            <?= e($pickupDetail['picked_up_at']) ?>
        </p>
    <?php endif; ?>

<?php endif; ?>

<?php if (
    $detail['booking_status'] === 'confirmed'
    && $detail['payment_status'] === 'paid'
    && !$hasCancellation
    && ($pickupDetail['pickup_status'] ?? '')
        !== 'handed_over'
): ?>

    <?php if ($scheduleExpired): ?>
        <p>Jadwal sewa telah berakhir. Alat tidak dapat diserahkan.</p>
    <?php elseif (!$pickupDetail): ?>

        <form method="post"
              action="<?= e(url(
                  'actions/reservasi/handover.php'
              )) ?>">

            <?= csrf_field() ?>

            <input type="hidden"
                   name="id"
                   value="<?= (int) $detail['id'] ?>">

            <input type="hidden"
                   name="decision"
                   value="generate">

            <button type="submit"
                    class="px-4 py-2 rounded-lg
                           bg-primary text-on-primary
                           font-bold">
                Buat Kode Serah Terima
            </button>

        </form>

    <?php elseif ($detail['start_date'] > $operationalDate): ?>
        <p>Jadwal serah terima <?= e(rentang_tanggal($detail['start_date'], $detail['end_date'])) ?>.</p>
    <?php else: ?>

        <form method="post"
              action="<?= e(url(
                  'actions/reservasi/handover.php'
              )) ?>"
              class="space-y-3 mt-3"
              onsubmit="return confirm(
                  'Konfirmasi serah terima peralatan?'
              );">

            <?= csrf_field() ?>

            <input type="hidden"
                   name="id"
                   value="<?= (int) $detail['id'] ?>">

            <input type="hidden"
                   name="decision"
                   value="handover">

            <label class="block font-bold">
                Kode Serah Terima

                <input type="text"
                       name="pickup_code"
                       maxlength="50"
                       required
                       autocomplete="off"
                       placeholder="Masukkan Kode Serah Terima dari penyewa"
                       class="w-full mt-1 px-3 py-2
                              rounded-lg bg-surface
                              border border-outline">
            </label>

            <label class="flex items-start gap-2">
                <input type="checkbox"
                       name="checklist_confirmed"
                       value="1"
                       required
                       class="mt-1 accent-primary">

                <span>
                    Identitas penyewa, jumlah,
                    kelengkapan, dan kondisi fisik
                    peralatan sudah diperiksa.
                </span>
            </label>

            <label class="block font-bold">
                Catatan Serah Terima

                <textarea name="note"
                          maxlength="1000"
                          rows="3"
                          placeholder="Catatan opsional"
                          class="w-full mt-1 px-3 py-2
                                 rounded-lg bg-surface
                                 border border-outline"></textarea>
            </label>

            <button type="submit"
                    class="w-full px-4 py-3 rounded-lg
                           bg-primary text-on-primary
                           font-bold">
                Konfirmasi Serah Terima
            </button>

        </form>

    <?php endif; ?>

<?php elseif ($detail['booking_status'] === 'rented'): ?>

    <p class="text-primary font-bold">
        Reservasi sedang disewa.
    </p>

    <a href="<?= e(url('staff/pengembalian.php')) ?>"
       class="inline-block mt-2 text-primary font-bold">
        Buka Halaman Pengembalian
    </a>

<?php elseif ($detail['booking_status'] === 'completed'): ?>

    <p>Transaksi penyewaan telah selesai.</p>

<?php else: ?>

    <p class="text-on-surface-variant">
        Reservasi belum memenuhi syarat serah terima.
    </p>

<?php endif; ?>
</div></div>
</div>
<?php endif; ?>
<!-- Operational Flow Quick Guidelines Note Card -->
<div class="bg-surface-container rounded-xl p-space-md flex flex-col md:flex-row items-start md:items-center justify-between gap-space-md">
<div class="flex items-center gap-space-sm">
<div class="w-10 h-10 rounded-full bg-secondary-fixed text-primary flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[20px]">security</span>
</div>
<div>
<h3 class="font-label-lg text-label-lg text-on-surface font-bold">SOP Serah Terima Basecamp Nusantara</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant">
          Pastikan fisik tenda diuji resleting dan frame alumunium di depan penyewa sebelum penandatanganan Surat Jalan Fisik.
        </p>
</div>
</div>
<div class="flex items-center gap-3 shrink-0">
<a class="font-label-sm text-label-sm font-bold text-primary hover:underline flex items-center gap-1" aria-disabled="true" title="Panduan belum tersedia">
<span>Panduan Checklist QC Gear belum tersedia</span>
<span class="material-symbols-outlined text-[14px]">arrow_forward</span>
</a>
</div>
</div>
</div></main>
<?php require __DIR__ . '/../includes/layout_staff_bottom.php'; ?>
