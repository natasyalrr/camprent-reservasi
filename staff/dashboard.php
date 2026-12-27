<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/staff_remaining.php';
remaining_role(['staff', 'admin']);
$pageTitle = "Dashboard Staff";
$bodyClass = "bg-surface font-body-md text-body-md text-on-surface antialiased";
$activeMenu = 'dashboard';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/staff_helpers.php';

$pdo = db();
$tgl = fn(string $d): string => date('j', strtotime($d)) . ' ' . bulan_pendek((int) date('n', strtotime($d)));
$one = fn(string $sql) => $pdo->query($sql)->fetchColumn();

// KPI
$operationalDate = date('Y-m-d');
$summary = staff_reservation_summary($pdo, $operationalDate);
$readyWhere = staff_ready_pickup_where();
$kpiReady = $summary['ready'];
$kpiPending = $summary['actionable'];
$kpiPendingValue = $summary['amount'];
$kpiCancel = (int) $one("SELECT COUNT(*) FROM cancellations WHERE status = 'pending'");
$kpiRented = (int) $one("SELECT COUNT(*) FROM bookings WHERE booking_status = 'rented'");
$schedule = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE booking_status IN ('confirmed','rented') AND ? BETWEEN start_date AND end_date");
$schedule->execute([$operationalDate]);
$kpiSewa = (int) $schedule->fetchColumn();
$row = $pdo->query(
    "SELECT COUNT(*) n, COALESCE(SUM(total_amount), 0) s FROM bookings
     WHERE payment_status = 'paid' AND booking_status IN ('confirmed','rented','completed')
       AND created_at >= CURDATE() - INTERVAL 29 DAY
       AND created_at < CURDATE() + INTERVAL 1 DAY"
)->fetch();
$kpiRevenue = (float) $row['s'];
$kpiAvg = (int) $row['n'] > 0 ? $kpiRevenue / (int) $row['n'] : 0;

// Grafik 14 hari: jumlah sewa aktif per hari (lunas/berjalan dan masih pending)
$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(booking_status IN ('confirmed','rented','completed')), 0) a,
            COALESCE(SUM(booking_status = 'pending'), 0) p
     FROM bookings
     WHERE ? BETWEEN start_date AND end_date AND booking_status IN ('pending','confirmed','rented','completed')"
);
$chart = [];
$maxCount = 0;
$peakDate = null;
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $stmt->execute([$d]);
    $r = $stmt->fetch();
    $a = (int) $r['a'];
    $p = (int) $r['p'];
    $chart[] = ['date' => $d, 'a' => $a, 'p' => $p, 'n' => $a + $p];
    if ($a + $p > $maxCount) {
        $maxCount = $a + $p;
        $peakDate = $d;
    }
}
$scaleMax = max(4, (int) (ceil($maxCount / 4) * 4));
$axis = [$scaleMax, (int) round($scaleMax * 3 / 4), (int) round($scaleMax / 2), (int) round($scaleMax / 4), 0];
$avgDay = round(array_sum(array_column($chart, 'n')) / 14, 1);
$chartRange = rentang_tanggal($chart[0]['date'], $chart[13]['date']);
$peakLabel = $peakDate ? $tgl($peakDate) : '-';

$unitsOut = (int) $one(
    "SELECT COALESCE(SUM(q), 0) FROM (
        SELECT bi.quantity AS q FROM booking_items bi JOIN bookings b ON b.id = bi.booking_id
         WHERE bi.equipment_id IS NOT NULL AND b.booking_status IN ('confirmed','rented') AND CURDATE() BETWEEN b.start_date AND b.end_date
        UNION ALL
        SELECT bi.quantity * pi.quantity FROM booking_items bi
          JOIN package_items pi ON pi.package_id = bi.package_id
          JOIN bookings b ON b.id = bi.booking_id
         WHERE b.booking_status IN ('confirmed','rented') AND CURDATE() BETWEEN b.start_date AND b.end_date
     ) x"
);
$unitsTotal = (int) $one('SELECT COALESCE(SUM(total_units - unavailable_units), 0) FROM equipment_stocks');
$util = $unitsTotal > 0 ? round($unitsOut / $unitsTotal * 100, 1) : 0;

// Antrean siap ambil
$queueStmt = $pdo->prepare(
    "SELECT b.id, b.booking_code, b.renter_name, b.start_date, bc.city
     FROM bookings b JOIN basecamps bc ON bc.id = b.basecamp_id
     WHERE $readyWhere ORDER BY b.start_date ASC, b.id ASC LIMIT 5"
);
$queueStmt->execute([$operationalDate]);
$queue = $queueStmt->fetchAll();

// Peringatan stok
$alerts = $pdo->query(
    "SELECT e.name,
            SUM(s.total_units) AS t,
            SUM(s.unavailable_units) AS u
     FROM equipment e
     JOIN equipment_stocks s ON s.equipment_id = e.id
     WHERE e.is_active = 1
     GROUP BY e.id, e.name
     HAVING SUM(s.unavailable_units) > 0
         OR (SUM(s.total_units) - SUM(s.unavailable_units)) <= 2
     ORDER BY (SUM(s.total_units) - SUM(s.unavailable_units)) ASC
     LIMIT 5"
)->fetchAll();


// Filter transaksi terbaru.
$search = is_string($_GET['q'] ?? null)
    ? trim($_GET['q']) : '';

$filterStatus = is_string($_GET['status'] ?? null)
    ? $_GET['status'] : '';

$filterBasecamp = is_string($_GET['basecamp'] ?? null)
    ? $_GET['basecamp'] : '';

$basecamps = $pdo->query(
    "SELECT id, city FROM basecamps ORDER BY city"
)->fetchAll(PDO::FETCH_ASSOC);

$totalBookings = (int) $pdo->query(
    "SELECT COUNT(*) FROM bookings"
)->fetchColumn();

$sql = "
    SELECT
        b.id,
        b.booking_code,
        b.renter_name,
        b.renter_phone,
        b.destination_mountain,
        b.start_date,
        b.end_date,
        b.total_days,
        b.total_amount,
        b.booking_status,
        b.payment_status,
        b.created_at,
        EXISTS (SELECT 1 FROM cancellations c WHERE c.booking_id = b.id AND c.status IN ('pending','approved')) AS has_cancellation,
        bc.city AS basecamp
    FROM bookings b
    JOIN basecamps bc ON bc.id = b.basecamp_id
    WHERE 1=1
";

$params = [];

if ($search !== '') {

    $sql .= " AND (
        b.booking_code LIKE ?
        OR b.renter_name LIKE ?
    )";

    $keyword = '%' . $search . '%';

    $params[] = $keyword;
    $params[] = $keyword;
}

if ($filterStatus !== '') {

    $sql .= " AND b.booking_status = ?";
    $params[] = $filterStatus;

}

if ($filterBasecamp !== '') {

    $sql .= " AND b.basecamp_id = ?";
    $params[] = $filterBasecamp;

}

$sql .= " ORDER BY b.created_at DESC, b.id DESC LIMIT 8";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$recent = $stmt->fetchAll(PDO::FETCH_ASSOC);
$allIds = array_unique(array_merge(array_column($queue, 'id'), array_column($recent, 'id')));
$items = [];
if ($allIds) {
    $ph = implode(',', array_fill(0, count($allIds), '?'));
    $s = $pdo->prepare("SELECT booking_id, item_name, quantity FROM booking_items WHERE booking_id IN ($ph) ORDER BY id");
    $s->execute(array_values($allIds));
    foreach ($s->fetchAll() as $it) {
        $items[$it['booking_id']][] = $it['quantity'] . 'x ' . $it['item_name'];
    }
}
$statusUi = [
    'pending'   => ['Menunggu Keputusan', 'bg-tertiary-fixed text-on-tertiary-fixed'],
    'confirmed' => ['Dikonfirmasi', 'bg-secondary-fixed text-on-secondary-fixed'],
    'rented'    => ['Sedang Disewa', 'bg-primary-fixed text-on-primary-fixed'],
    'completed' => ['Selesai', 'bg-surface-container-high text-on-surface-variant'],
    'rejected'  => ['Ditolak', 'bg-error-container text-on-error-container'],
    'cancelled' => ['Dibatalkan', 'bg-error-container text-on-error-container'],
];
$payUi = ['paid' => 'Lunas', 'pending' => 'Menunggu bayar', 'unpaid' => 'Belum bayar', 'refunded' => 'Refund'];
require __DIR__ . '/../includes/layout_staff_top.php';
?>
<main class="w-full pt-16 bg-surface"><div class="flex flex-col w-full">
<?= staff_flash_render() ?>
<!-- Top Operational Banner & Controls -->
<div class="w-full px-8 pt-6 pb-6 flex flex-col gap-6">
<!-- Breadcrumb & Header Title Area -->
<div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
<div class="flex flex-col gap-1.5">
<h1 class="font-headline-lg text-headline-lg text-on-surface font-semibold tracking-tight">Dashboard Operasional</h1>
</div>
<!-- Action Buttons -->
<div class="flex items-center flex-wrap gap-2.5">
<button class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-surface-container hover:bg-surface-container-high text-on-surface text-label-lg font-semibold transition-colors shadow-sm" id="btn-refresh">
<span class="material-symbols-outlined text-[19px] transition-transform duration-500" id="refresh-icon">refresh</span>
<span>Muat Ulang Data</span>
</button>
<button class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-surface-container hover:bg-surface-container-high text-on-surface text-label-lg font-semibold transition-colors shadow-sm"
type="button"
onclick="window.location.href='<?= e(url('actions/laporan/export.php?type=harian')) ?>'">
<span class="material-symbols-outlined text-[19px] text-secondary">file_download</span>
<span>Ekspor Laporan Harian (.CSV)</span>
</button>
<button class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-primary hover:bg-primary-container text-on-primary text-label-lg font-bold transition-all shadow-md active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed"
    type="button"
    disabled
    title="Fitur reservasi manual belum tersedia">

    <span class="material-symbols-outlined text-[20px]">add_circle</span>
    <span>Buat Reservasi Manual (Walk-in)</span>

</button>
</div>
</div>
<!-- 4 Main KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
<!-- KPI 1: Sewa Hari Ini -->
<div class="bg-surface-container-lowest rounded-xl p-5 shadow-sm flex flex-col justify-between transition-all hover:shadow-md relative overflow-hidden group">
<div class="absolute -right-4 -bottom-4 w-24 h-24 rounded-full bg-secondary-fixed/30 pointer-events-none group-hover:scale-110 transition-transform"></div>
<div class="flex items-start justify-between gap-3">
<div class="flex flex-col">
<span class="font-label-md text-label-md text-on-surface-variant font-medium">Jadwal Sewa Hari Ini</span>
<span class="font-headline-md text-headline-md text-on-surface font-bold mt-1"><?= (int) $kpiSewa ?> Booking</span>
</div>
<div class="w-11 h-11 rounded-xl bg-secondary-container text-on-secondary-fixed flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[22px]" style="font-variation-settings: 'FILL' 1;">camping</span>
</div>
</div>
<div class="mt-4 pt-3 flex flex-col gap-1.5">
<div class="inline-flex items-center gap-1.5 self-start px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-fixed font-label-sm text-label-sm font-bold">
<span class="material-symbols-outlined text-[14px]">trending_up</span>
<span><?= $kpiReady ?> Siap Ambil Hari Ini</span>
</div>
<span class="font-label-sm text-label-sm text-on-surface-variant">Di lapangan (semua jadwal) &middot; <?= $kpiRented ?></span>
</div>
</div>
<!-- KPI 2: Pembatalan Menunggu -->
<div class="bg-surface-container-lowest rounded-xl p-5 shadow-sm flex flex-col justify-between transition-all hover:shadow-md relative overflow-hidden group">
<div class="absolute -right-4 -bottom-4 w-24 h-24 rounded-full bg-tertiary-fixed/30 pointer-events-none group-hover:scale-110 transition-transform"></div>
<div class="flex items-start justify-between gap-3">
<div class="flex flex-col">
<span class="font-label-md text-label-md text-on-surface-variant font-medium">Pembatalan Menunggu</span>
<span class="font-headline-md text-headline-md text-on-surface font-bold mt-1"><?= (int) $kpiCancel ?> Permohonan</span>
</div>
<div class="w-11 h-11 rounded-xl bg-tertiary-fixed text-on-tertiary-fixed flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[22px]" style="font-variation-settings: 'FILL' 1;">event_busy</span>
</div>
</div>
<div class="mt-4 pt-3 flex flex-col gap-1.5">
<div class="inline-flex items-center gap-1.5 self-start px-2 py-0.5 rounded-full bg-tertiary-fixed-dim text-on-tertiary-fixed font-label-sm text-label-sm font-bold">
<span class="material-symbols-outlined text-[14px]">warning</span>
<span>Menunggu Keputusan</span>
</div>
<div class="flex items-center justify-between text-label-sm font-label-sm mt-0.5">
<span class="text-on-surface-variant">Menunggu keputusan staff</span>
<a class="text-tertiary hover:underline font-bold inline-flex items-center gap-0.5" href="<?= e(url("staff/pembatalan.php")) ?>">Tinjau →</a>
</div>
</div>
</div>
<!-- KPI 3: Booking Perlu Konfirmasi -->
<div class="bg-surface-container-lowest rounded-xl p-5 shadow-sm flex flex-col justify-between transition-all hover:shadow-md relative overflow-hidden group">
<div class="absolute -right-4 -bottom-4 w-24 h-24 rounded-full bg-primary-fixed/30 pointer-events-none group-hover:scale-110 transition-transform"></div>
<div class="flex items-start justify-between gap-3">
<div class="flex flex-col">
<span class="font-label-md text-label-md text-on-surface-variant font-medium">Menunggu Konfirmasi</span>
<span class="font-headline-md text-headline-md text-on-surface font-bold mt-1"><?= (int) $kpiPending ?> Pesanan</span>
</div>
<div class="w-11 h-11 rounded-xl bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[22px]" style="font-variation-settings: 'FILL' 1;">pending_actions</span>
</div>
</div>
<div class="mt-4 pt-3 flex flex-col gap-1.5">
<div class="inline-flex items-center gap-1.5 self-start px-2 py-0.5 rounded-full bg-tertiary-fixed text-on-tertiary-fixed font-label-sm text-label-sm font-bold">
<span class="material-symbols-outlined text-[14px]">schedule</span>
<span><?= $summary['expired'] ? $summary['expired'] . ' lewat jadwal, perlu ditinjau' : ($summary['actionable'] ? 'Jadwal masih berlaku' : 'Tidak ada antrean') ?></span>
</div>
<div class="flex items-center justify-between text-label-sm font-label-sm mt-0.5">
<span class="text-on-surface-variant">Total Nilai: <?= e(rupiah($kpiPendingValue)) ?></span>
<a class="text-primary hover:underline font-bold inline-flex items-center gap-0.5" href="<?= e(url("staff/reservasi.php?status=pending")) ?>">Tinjau →</a>
</div>
</div>
</div>
<!-- KPI 4: Pendapatan 30 Hari Terakhir -->
<div class="bg-surface-container-lowest rounded-xl p-5 shadow-sm flex flex-col justify-between transition-all hover:shadow-md relative overflow-hidden group">
<div class="absolute -right-4 -bottom-4 w-24 h-24 rounded-full bg-secondary-fixed/40 pointer-events-none group-hover:scale-110 transition-transform"></div>
<div class="flex items-start justify-between gap-3">
<div class="flex flex-col">
<span class="font-label-md text-label-md text-on-surface-variant font-medium">Nilai Booking Lunas 30 Hari Terakhir</span>
<span class="font-headline-md text-headline-md text-primary font-bold mt-1"><?= e(rupiah($kpiRevenue)) ?></span>
</div>
<div class="w-11 h-11 rounded-xl bg-primary-container text-on-primary flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[22px]" style="font-variation-settings: 'FILL' 1;">payments</span>
</div>
</div>
<div class="mt-4 pt-3 flex flex-col gap-1.5">
<div class="inline-flex items-center gap-1.5 self-start px-2 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-sm text-label-sm font-bold">
<span class="material-symbols-outlined text-[14px]">arrow_upward</span>
<span>Dari booking lunas</span>
</div>
<span class="font-label-sm text-label-sm text-on-surface-variant">Rerata Keranjang: <?= e(rupiah($kpiAvg)) ?>/transaksi</span>
</div>
</div>
</div>
<!-- Middle Split: Chart Analytics (65%) & Operational Queue / Alerts (35%) -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
<!-- Left Column: 14 Days Activity Visual Bar Chart (8 of 12 cols = ~66%) -->
<div class="lg:col-span-8 bg-surface-container-lowest rounded-xl p-6 shadow-sm flex flex-col gap-5">
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
<div class="flex flex-col">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-primary text-[20px]">bar_chart</span>
<h2 class="font-headline-sm text-headline-sm text-on-surface font-bold">Penyewaan 14 Hari Terakhir</h2>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">Jumlah sewa aktif per hari, <?= e($chartRange) ?></p>
</div>
<!-- Chart Period Indicator -->
<div class="inline-flex p-1 rounded-xl bg-surface-container-low gap-1">
    <span class="px-3 py-1 rounded-lg bg-surface-container-lowest text-on-surface text-label-sm font-bold shadow-xs">
        Semua Gear - 14 Hari
    </span>
</div>
</div>
<!-- Chart Legend -->
<div class="flex items-center gap-6 pt-1 text-label-sm font-label-sm">
<div class="flex items-center gap-2">
<span class="w-3 h-3 rounded bg-primary"></span>
<span class="text-on-surface font-semibold">Terkonfirmasi / Disewa / Selesai</span>
</div>
<div class="flex items-center gap-2">
<span class="w-3 h-3 rounded bg-secondary-fixed-dim"></span>
<span class="text-on-surface font-semibold">Menunggu Konfirmasi</span>
</div>
<div class="ml-auto hidden sm:flex items-center gap-1.5 text-on-surface-variant">
<span class="w-2 h-2 rounded-full bg-tertiary-fixed-dim"></span>
<span>Skala menyesuaikan data</span>
</div>
</div>
<!-- Visual Bar Chart Container -->
<div class="relative w-full h-64 pt-6 pb-2 flex flex-col justify-between">
<!-- Background Y-Axis Gridlines -->
<div class="absolute inset-0 flex flex-col justify-between pointer-events-none pr-2">
<div class="flex items-center w-full gap-3">
<span class="font-label-sm text-label-sm text-outline w-6 text-right"><?= $axis[0] ?></span>
<div class="flex-1 border-b border-surface-container-highest opacity-70"></div>
</div>
<div class="flex items-center w-full gap-3">
<span class="font-label-sm text-label-sm text-outline w-6 text-right"><?= $axis[1] ?></span>
<div class="flex-1 border-b border-surface-container-highest opacity-70"></div>
</div>
<div class="flex items-center w-full gap-3">
<span class="font-label-sm text-label-sm text-outline w-6 text-right"><?= $axis[2] ?></span>
<div class="flex-1 border-b border-surface-container-highest opacity-70"></div>
</div>
<div class="flex items-center w-full gap-3">
<span class="font-label-sm text-label-sm text-outline w-6 text-right"><?= $axis[3] ?></span>
<div class="flex-1 border-b border-surface-container-highest opacity-70"></div>
</div>
<div class="flex items-center w-full gap-3">
<span class="font-label-sm text-label-sm text-outline w-6 text-right"><?= $axis[4] ?></span>
<div class="flex-1 border-b border-surface-container-highest"></div>
</div>
</div>
<!-- 14 Dynamic Day Bars -->
<div class="relative z-10 grid gap-1.5 sm:gap-2 h-48 pl-9 pr-1 items-end" style="grid-template-columns: repeat(14, minmax(0, 1fr));">
<?php foreach ($chart as $i => $c):
    $h = (int) round($c['n'] / $scaleMax * 100);
    $aPct = $c['n'] > 0 ? (int) round($c['a'] / $c['n'] * 100) : 0;
    $isToday = $i === 13;
?>
<div class="flex flex-col items-center h-full justify-end group cursor-pointer" title="<?= e($tgl($c['date'])) ?>: <?= (int) $c['n'] ?> booking">
<?php if ($c['n'] > 0): ?>
<div class="w-full flex flex-col gap-0.5 rounded-t-md overflow-hidden transition-all duration-300 group-hover:brightness-110<?= $isToday ? ' ring-2 ring-primary' : '' ?>" style="height: <?= $h ?>%;">
<div class="w-full bg-secondary-fixed-dim" style="height: <?= 100 - $aPct ?>%;"></div>
<div class="w-full bg-primary" style="height: <?= $aPct ?>%;"></div>
</div>
<?php endif; ?>
<span class="font-label-sm text-label-sm <?= $isToday ? 'text-primary font-bold' : 'text-on-surface-variant' ?> mt-2"><?= $isToday ? 'Kini' : e(date('j', strtotime($c['date']))) ?></span>
</div>
<?php endforeach; ?>
</div>
</div>
<!-- Summary Footer Pill -->
<div class="flex flex-wrap items-center justify-between gap-3 p-3.5 rounded-xl bg-surface-container-low text-label-sm font-label-sm text-on-surface-variant">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-[18px] text-primary">insights</span>
<span class="font-semibold text-on-surface">Rerata Harian: <?= e((string) $avgDay) ?> Booking/Hari</span>
</div>
<div class="flex items-center gap-1.5">
<span class="w-2 h-2 rounded-full bg-primary"></span>
<span>Tingkat Utilisasi Gear: <strong class="text-on-surface"><?= e((string) $util) ?>%</strong></span>
</div>
<div class="flex items-center gap-1.5">
<span class="material-symbols-outlined text-[16px] text-tertiary">event_available</span>
<span>Puncak Aktivitas: <strong class="text-on-surface"><?= e($peakLabel) ?></strong></span>
</div>
</div>
</div>
<!-- Right Column: Queue & Inventory Alerts (4 of 12 cols = ~34%) -->
<div class="lg:col-span-4 flex flex-col gap-5">
<!-- Card 1: Antrean Antrean Siap Ambil -->
<div class="bg-surface-container-lowest rounded-xl p-5 shadow-sm flex flex-col gap-4">
<div class="flex items-center justify-between">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-primary text-[20px]">door_front</span>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">Siap Ambil Hari Ini</h3>
</div>
<span class="px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-fixed font-label-sm text-label-sm font-bold"><?= count($queue) ?> dari <?= $kpiReady ?></span>
</div>
<!-- Pickup queue list items -->
<div class="flex flex-col gap-3">
<?php foreach ($queue as $q): ?>
<div class="p-3 rounded-xl bg-surface-container-low hover:bg-surface-container transition-colors flex flex-col gap-2">
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md font-bold text-on-surface">#<?= e($q['booking_code']) ?> &bull; <?= e($q['renter_name']) ?></span>
<span class="font-label-sm text-label-sm px-2 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed font-bold">Siap Ambil</span>
</div>
<div class="flex items-center gap-2 text-label-sm font-label-sm text-on-surface-variant">
<span class="material-symbols-outlined text-[16px] text-primary">schedule</span>
<span>Mulai sewa <?= e($tgl($q['start_date'])) ?> &bull; Basecamp <?= e($q['city']) ?></span>
</div>
<p class="font-label-sm text-label-sm text-on-surface-variant"><?= e(implode(' + ', array_slice($items[$q['id']] ?? [], 0, 3))) ?></p>
</div>
<?php endforeach; ?>
<?php if (!$queue): ?>
<p class="font-body-sm text-body-sm text-on-surface-variant">Tidak ada antrean siap ambil.</p>
<?php endif; ?>
</div>
</div>
<!-- Card 2: Peringatan Stok Tipis & Reparasi -->
<div class="bg-surface-container-lowest rounded-xl p-5 shadow-sm flex flex-col gap-3.5">
<div class="flex items-center justify-between">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-tertiary text-[20px]">build_circle</span>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">Stok Tipis &amp; Reparasi</h3>
</div>
<span class="w-2 h-2 rounded-full bg-error animate-ping"></span>
</div>
<div class="flex flex-col gap-2.5">
<?php foreach ($alerts as $a): $left = (int) $a['t'] - (int) $a['u']; $service = (int) $a['u'] > 0; ?>
<div class="p-3 rounded-xl <?= $service ? 'bg-surface-container-low' : 'bg-error-container/40' ?> flex items-start justify-between gap-2">
<div class="flex flex-col gap-0.5">
<span class="font-label-md text-label-md font-bold text-on-surface"><?= e($a['name']) ?></span>
<?php if ($service): ?>
<span class="font-label-sm text-label-sm text-on-surface-variant"><?= (int) $a['u'] ?> unit tidak layak sewa (rusak/hilang)</span>
<?php else: ?>
<span class="font-label-sm text-label-sm text-error font-medium">Sisa <?= $left ?> unit layak pakai</span>
<?php endif; ?>
</div>
<?php if ($service): ?>
<span class="font-label-sm text-label-sm px-2 py-0.5 rounded-full bg-surface-container-highest text-on-surface font-semibold shrink-0">Dalam Servis</span>
<?php endif; ?>
</div>
<?php endforeach; ?>
<?php if (!$alerts): ?>
<p class="font-body-sm text-body-sm text-on-surface-variant">Semua stok dalam kondisi aman.</p>
<?php endif; ?>
</div>
</div>
</div>
</div>
<!-- Full Width Table Section: Transaksi Terbaru & Antrean Operasional -->
<div class="w-full bg-surface-container-lowest rounded-xl p-6 shadow-sm flex flex-col gap-5">
<!-- Table Header Bar -->
<div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
<div class="flex flex-col">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-primary text-[22px]">receipt_long</span>
<h2 class="font-headline-sm text-headline-sm text-on-surface font-bold">Transaksi &amp; Reservasi Terbaru</h2>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">Daftar reservasi terkini yang membutuhkan pemrosesan serah terima dan verifikasi staf.</p>
</div>

<!-- Filter and Search Toolbar -->

<div class="flex flex-wrap items-center gap-3">

    <form method="get"
        class="flex flex-wrap items-center gap-3">

        <!-- Pencarian -->

        <div class="relative flex items-center min-w-[260px]">

            <span class="material-symbols-outlined absolute left-3 text-on-surface-variant text-[18px]">
                search
            </span>

            <input
                class="w-full pl-9 pr-3 py-2 rounded-xl bg-surface-container-low text-on-surface placeholder:text-outline text-label-md focus:outline-none focus:ring-2 focus:ring-primary"
                placeholder="Cari kode booking, nama..."
                type="search"
                name="q"
                value="<?= e($search) ?>">

        </div>

        <!-- Filter Status -->

        <select
            name="status"
            class="px-3 py-2 rounded-xl bg-surface-container-low text-on-surface text-label-md font-medium focus:outline-none focus:ring-2 focus:ring-primary cursor-pointer">

            <option value="">Status: Semua</option>

            <?php foreach ($statusUi as $key => $info): ?>

                <option value="<?= e($key) ?>"
                    <?= $filterStatus === $key ? 'selected' : '' ?>>

                    <?= e($info[0]) ?>

                </option>

            <?php endforeach; ?>

        </select>

        <!-- Filter Basecamp -->

        <select
            name="basecamp"
            class="px-3 py-2 rounded-xl bg-surface-container-low text-on-surface text-label-md font-medium focus:outline-none focus:ring-2 focus:ring-primary cursor-pointer">

            <option value="">Semua Basecamp</option>

            <?php foreach ($basecamps as $bc): ?>

                <option value="<?= e((string) $bc['id']) ?>"
                    <?= $filterBasecamp === (string) $bc['id']
                        ? 'selected' : '' ?>>

                    Basecamp <?= e($bc['city']) ?>

                </option>

            <?php endforeach; ?>

        </select>

        <button
            type="submit"
            class="px-4 py-2 rounded-xl bg-primary text-on-primary font-semibold">

            Cari

        </button>

        <a
            href="<?= e(url('staff/dashboard.php')) ?>"
            class="px-4 py-2 rounded-xl bg-surface-container text-on-surface">

            Reset

        </a>

    </form>

    <!-- Semua Reservasi -->

    <a
        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-surface-container hover:bg-surface-container-high text-primary font-label-lg text-label-lg font-bold transition-colors"
        href="<?= e(url('staff/reservasi.php')) ?>">

        <span>
            Semua (<?= $totalBookings ?>)
        </span>

        <span class="material-symbols-outlined text-[18px]">
            arrow_forward
        </span>

    </a>

</div>
</div>
<!-- Modern Responsive Table -->
<div class="overflow-x-auto -mx-6 px-6">
<table class="w-full text-left border-collapse min-w-[980px]">
<thead>
<tr class="bg-surface-container-low/70 text-on-surface-variant font-label-sm text-label-sm uppercase tracking-wider">
<th class="py-3.5 px-4 rounded-l-xl">Kode &amp; Waktu</th>
<th class="py-3.5 px-4">Penyewa &amp; Tujuan</th>
<th class="py-3.5 px-4">Unit Gear Disewa</th>
<th class="py-3.5 px-4">Jadwal Sewa</th>
<th class="py-3.5 px-4">Total &amp; Bayar</th>
<th class="py-3.5 px-4">Status</th>
<th class="py-3.5 px-4 text-right rounded-r-xl">Aksi Operasional</th>
</tr>
</thead>
<tbody class="divide-y divide-surface-container font-body-sm text-body-sm">
<?php foreach ($recent as $r):
    [$stLabel, $stCls] = $statusUi[$r['booking_status']] ?? [$r['booking_status'], 'bg-surface-container text-on-surface'];
    $its = $items[$r['id']] ?? [];
?>
<tr class="hover:bg-surface-container-low/50 transition-colors">
<td class="py-4 px-4 align-top">
<div class="flex flex-col">
<span class="font-label-md text-label-md font-bold text-primary">#<?= e($r['booking_code']) ?></span>
<span class="font-label-sm text-label-sm text-on-surface-variant"><?= e(waktu_pendek($r['created_at'])) ?></span>
<span class="font-label-sm text-label-sm text-secondary font-medium">Basecamp <?= e($r['basecamp']) ?></span>
</div>
</td>
<td class="py-4 px-4 align-top">
<div class="flex flex-col">
<span class="font-label-md text-label-md font-bold text-on-surface"><?= e($r['renter_name']) ?></span>
<span class="font-label-sm text-label-sm text-on-surface-variant"><?= e($r['renter_phone']) ?></span>
<div class="inline-flex items-center gap-1 text-label-sm text-tertiary mt-1">
<span class="material-symbols-outlined text-[14px]">hiking</span>
<span><?= e($r['destination_mountain']) ?></span>
</div>
</div>
</td>
<td class="py-4 px-4 align-top">
<div class="flex flex-col gap-1 max-w-[220px]">
<?php foreach (array_slice($its, 0, 3) as $label): ?>
<span class="text-on-surface leading-tight font-medium text-label-sm"><?= e($label) ?></span>
<?php endforeach; ?>
<?php if (count($its) > 3): ?><span class="text-outline text-label-sm">+ <?= count($its) - 3 ?> item lainnya</span><?php endif; ?>
</div>
</td>
<td class="py-4 px-4 align-top">
<div class="flex flex-col">
<span class="font-label-md text-label-md font-semibold text-on-surface"><?= e(rentang_tanggal($r['start_date'], $r['end_date'])) ?></span>
<span class="font-label-sm text-label-sm text-on-surface-variant">Durasi: <?= (int) $r['total_days'] ?> Hari</span>
</div>
</td>
<td class="py-4 px-4 align-top">
<div class="flex flex-col gap-1">
<span class="font-label-md text-label-md font-bold text-on-surface"><?= e(rupiah((float) $r['total_amount'])) ?></span>
<span class="inline-flex items-center gap-1 font-label-sm text-label-sm text-primary font-semibold">
<span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
<span><?= e($payUi[$r['payment_status']] ?? $r['payment_status']) ?></span>
</span>
</div>
</td>
<td class="py-4 px-4 align-top">
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full <?= $stCls ?> font-label-sm text-label-sm font-bold"><?= e($r['booking_status'] === 'pending' && $r['end_date'] < $operationalDate ? 'Jadwal berakhir' : $stLabel) ?></span>
</td>
<td class="py-4 px-4 align-top text-right">
<div class="inline-flex items-center gap-1.5">
<?php if ($r['booking_status'] === 'pending' && !$r['has_cancellation'] && $r['end_date'] >= $operationalDate): ?>
<form method="post" action="<?= e(url('actions/reservasi/confirm.php')) ?>">
<?= csrf_field() ?>
<input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
<input type="hidden" name="source" value="dashboard">
<button name="decision" value="confirm" type="submit" class="px-3 py-1.5 rounded-lg bg-primary hover:bg-primary-container text-on-primary font-label-sm text-label-sm font-bold transition-colors">Konfirmasi</button>
</form>
<?php endif; ?>
<a href="<?= e(url('staff/reservasi.php?detail=' . (int) $r['id'])) ?>#detail-reservasi" class="p-1.5 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface-variant hover:text-on-surface transition-colors" title="Lihat di Reservasi">
<span class="material-symbols-outlined text-[18px]">visibility</span>
</a>
</div>
</td>
</tr>
<?php endforeach; ?>
<?php if (!$recent): ?>
<tr><td colspan="7" class="py-8 text-center text-on-surface-variant font-body-md text-body-md">Tidak ada transaksi yang ditemukan.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
<!-- Table Pagination Bar -->
<div class="pt-4 flex flex-col sm:flex-row items-center justify-between gap-4 text-label-sm font-label-sm text-on-surface-variant">
<span>Menampilkan <strong><?= count($recent) ?></strong> reservasi terbaru. <a class="text-primary font-bold hover:underline" href="<?= e(url("staff/reservasi.php")) ?>">Lihat semua</a></span>
<div class="hidden">
<button class="px-3 py-1.5 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface font-semibold transition-colors disabled:opacity-50" disabled="">
            Sebelumnya
          </button>
<button class="w-8 h-8 rounded-lg bg-primary text-on-primary font-bold">1</button>
<button class="w-8 h-8 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface font-semibold transition-colors">2</button>
<button class="w-8 h-8 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface font-semibold transition-colors">3</button>
<span class="px-1 text-outline">...</span>
<button class="w-8 h-8 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface font-semibold transition-colors">12</button>
<button class="px-3 py-1.5 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface font-semibold transition-colors">
            Selanjutnya
          </button>
</div>
</div>
</div>
</div>
</div>
<script>
document.getElementById('btn-refresh')
    ?.addEventListener('click', function () {
        window.location.reload();
    });
</script>

</main>

<?php require __DIR__ . '/../includes/layout_staff_bottom.php'; ?>
