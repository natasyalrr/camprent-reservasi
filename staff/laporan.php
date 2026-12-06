<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/staff_report_data.php';

remaining_role(['staff', 'admin']);

$pageTitle = "Laporan & Analitik";
$bodyClass = "bg-surface font-body-md text-body-md text-on-surface antialiased";
$activeMenu = 'laporan';

$pdo = db();

$from = is_string($_GET['from'] ?? null)
    ? $_GET['from']
    : date('Y-m-d', strtotime('-29 days'));

$to = is_string($_GET['to'] ?? null)
    ? $_GET['to']
    : date('Y-m-d');

$basecamp = is_string($_GET['basecamp'] ?? null)
    ? $_GET['basecamp']
    : '';

$kategori = is_string($_GET['kategori'] ?? null)
    ? $_GET['kategori']
    : '';

$error = '';

try {

    $data = staff_report_data($from, $to, $basecamp, $kategori);

} catch (DomainException $e) {

    $error = $e->getMessage();

    $from = date('Y-m-d', strtotime('-29 days'));
    $to = date('Y-m-d');
    $basecamp = '';
    $kategori = '';

    $data = staff_report_data($from, $to, $basecamp, $kategori);
}

$basecamps = $pdo->query(
    'SELECT id, city, branch_name
     FROM basecamps
     ORDER BY city'
)->fetchAll(PDO::FETCH_ASSOC);

$categories = $pdo->query(
    'SELECT id, name
     FROM categories
     ORDER BY name'
)->fetchAll(PDO::FETCH_ASSOC);

// Statistik utama.
$totalBooking = array_sum(
    array_column($data['bookings'], 'bookings')
);

$totalRevenue = array_sum(
    array_column($data['bookings'], 'paid_amount')
);

$totalCancel = array_sum(
    array_column($data['cancellations'], 'total')
);

$totalRefund = $data['processedRefund'];

$totalUnits = array_sum(
    array_column($data['stock'], 'total_units')
);

$totalUnavailable = array_sum(
    array_column($data['stock'], 'unavailable_units')
);

$totalServiceable = array_sum(
    array_column($data['stock'], 'serviceable_units')
);

$stockHealth = $totalUnits > 0
    ? round($totalServiceable / $totalUnits * 100, 1)
    : 0;

$paidCount = (int) $data['metrics']['paid_count'];

$avgRevenue = $paidCount > 0
    ? $totalRevenue / $paidCount
    : 0;

$avgDays = round(
    (float) $data['metrics']['avg_days'], 1
);

// Skala grafik.
$maxBookings = max(
    1,
    ...array_column($data['bookings'], 'bookings')
);

// Label status.
$statusLabels = [
    'pending' => 'Menunggu Konfirmasi',
    'confirmed' => 'Terkonfirmasi',
    'rented' => 'Sedang Disewa',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan',
    'rejected' => 'Ditolak'
];

$statusColors = [
    'pending' => '#d6a73c',
    'confirmed' => '#466551',
    'rented' => '#739c78',
    'completed' => '#275334',
    'cancelled' => '#b91c1c',
    'rejected' => '#e87979'
];

$cancelLabels = [
    'pending' => 'Menunggu',
    'approved' => 'Disetujui',
    'rejected' => 'Ditolak'
];

// Data grafik donut.
$segments = [];
$offset = 0;

foreach ($data['statuses'] as $item) {

    $percent = $totalBooking > 0
        ? (int) $item['total'] / $totalBooking * 100
        : 0;

    $color = $statusColors[$item['status']] ?? '#999999';

    $segments[] = $color . ' ' .
        $offset . '% ' .
        ($offset + $percent) . '%';

    $offset += $percent;
}

$donut = $segments
    ? 'conic-gradient(' . implode(', ', $segments) . ')'
    : '#e5e7eb';

// Parameter ekspor mengikuti filter.
$exportParams = http_build_query([
    'type' => 'raw',
    'from' => $from,
    'to' => $to,
    'basecamp' => $basecamp
]);

$printParams = http_build_query([
    'from' => $from,
    'to' => $to,
    'basecamp' => $basecamp,
    'kategori' => $kategori
]);

require __DIR__ . '/../includes/layout_staff_top.php';
?>

<main class="w-full pt-16 bg-surface min-h-[calc(100vh-4rem)] p-space-lg">

<div class="flex flex-col w-full">

<!-- Page Header -->

<div class="flex flex-col xl:flex-row xl:items-end justify-between gap-space-lg mb-space-xl">

    <div class="max-w-3xl">

        <div class="inline-flex items-center gap-1.5 px-2 py-1 rounded bg-secondary-container text-on-secondary-container font-label-sm uppercase mb-2">

            <span class="material-symbols-outlined text-[14px]">
                insights
            </span>

            CampRent Intelligence

        </div>

        <h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight mb-2">
            Laporan &amp; Analitik Operasional
        </h1>

        <p class="font-body-md text-body-md text-on-surface-variant">

            Analisis data reservasi, pembayaran,
            pembatalan, dan kondisi inventaris CampRent.

        </p>

    </div>

    <div class="rounded-xl bg-primary text-on-primary p-space-md shadow-sm">

        <span class="font-label-sm uppercase">
            Data Aktual Database
        </span>

        <div class="font-headline-sm font-semibold mt-1">
            <?= e(date('d M Y H:i')) ?>
        </div>

    </div>

</div>

<?php if ($error !== ''): ?>

<div class="p-4 mb-4 rounded-xl bg-error-container text-on-error-container">
    <?= e($error) ?>
</div>

<?php endif; ?>

<!-- Filter & Action Toolbar -->

<div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm mb-space-xl flex flex-wrap items-end justify-between gap-space-md">

    <form method="get"
        class="flex flex-wrap items-end gap-3">

        <label class="flex flex-col gap-1">

            <span class="font-label-sm">Tanggal Awal</span>

            <input type="date"
                name="from"
                required
                value="<?= e($from) ?>"
                class="h-11 px-3 rounded-lg bg-surface-container-low text-on-surface">

        </label>

        <label class="flex flex-col gap-1">

            <span class="font-label-sm">Tanggal Akhir</span>

            <input type="date"
                name="to"
                required
                value="<?= e($to) ?>"
                class="h-11 px-3 rounded-lg bg-surface-container-low text-on-surface">

        </label>

        <label class="flex flex-col gap-1">

            <span class="font-label-sm">Basecamp</span>

            <select name="basecamp"
                class="h-11 px-3 rounded-lg bg-surface-container-low text-on-surface">

                <option value="">Semua Basecamp</option>

                <?php foreach ($basecamps as $bc): ?>

                <option value="<?= e($bc['id']) ?>"
                    <?= $basecamp === $bc['id'] ? 'selected' : '' ?>>

                    <?= e($bc['city']) ?> -
                    <?= e($bc['branch_name']) ?>

                </option>

                <?php endforeach; ?>

            </select>

        </label>

        <label class="flex flex-col gap-1">

            <span class="font-label-sm">Kategori Alat</span>

            <select name="kategori"
                class="h-11 px-3 rounded-lg bg-surface-container-low text-on-surface">

                <option value="">Semua Kategori</option>

                <?php foreach ($categories as $cat): ?>

                <option value="<?= (int) $cat['id'] ?>"
                    <?= $kategori === (string) $cat['id'] ? 'selected' : '' ?>>

                    <?= e($cat['name']) ?>

                </option>

                <?php endforeach; ?>

            </select>

        </label>

        <button type="submit"
            class="h-11 px-4 rounded-lg bg-primary text-on-primary">

            Terapkan Filter

        </button>

        <a href="<?= e(url('staff/laporan.php')) ?>"
            class="h-11 px-4 rounded-lg bg-surface-container flex items-center">

            Reset

        </a>

    </form>

    <!-- Export Buttons -->

    <div class="flex flex-wrap items-center gap-2">

        <a href="<?= e(url('actions/laporan/export.php') . '?' . $exportParams) ?>"
            class="inline-flex items-center gap-2 px-space-md py-2.5 rounded-lg bg-surface-container text-on-surface font-label-md hover:bg-surface-container-high shadow-sm">

            <span class="material-symbols-outlined text-[18px] text-secondary">
                table_view
            </span>

            Unduh Data CSV (Raw)

        </a>

        <a href="<?= e(url('actions/laporan/print.php') . '?' . $printParams) ?>"
            target="_blank"
            rel="noopener"
            class="inline-flex items-center gap-2 px-space-md py-2.5 rounded-lg bg-primary text-on-primary font-label-md shadow-md">

            <span class="material-symbols-outlined text-[18px]">
                picture_as_pdf
            </span>

            Ekspor PDF Laporan

        </a>

    </div>

</div>

<!-- Periode Aktif -->

<div class="mb-space-md text-on-surface-variant font-label-md">

    Periode:
    <strong><?= e($from) ?></strong>
    sampai
    <strong><?= e($to) ?></strong>

</div>

<!-- KPI Cards -->

<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-space-md mb-space-xl">

    <?php

    $stats = [
        [
            'Total Reservasi',
            number_format($totalBooking),
            'backpack',
            'Seluruh status booking pada periode'
        ],
        [
            'Pembatalan & Refund',
            number_format($totalCancel),
            'event_busy',
            'Refund diproses: ' . rupiah($totalRefund)
        ],
        [
            'Nilai Booking Lunas',
            rupiah($totalRevenue),
            'payments',
            'Rerata booking lunas: ' . rupiah($avgRevenue)
        ],
        [
            'Kondisi Stok',
            number_format($stockHealth, 1) . '%',
            'inventory_2',
            $totalServiceable . ' dari ' .
            $totalUnits . ' unit layak pakai'
        ]
    ];

    ?>

    <?php foreach ($stats as $stat): ?>

    <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col justify-between">

        <div class="w-10 h-10 rounded-lg bg-secondary-container text-on-secondary-container flex items-center justify-center mb-4">

            <span class="material-symbols-outlined">
                <?= e($stat[2]) ?>
            </span>

        </div>

        <div class="font-label-sm uppercase tracking-wider text-on-surface-variant">
            <?= e($stat[0]) ?>
        </div>

        <div class="font-headline-md text-headline-md text-primary font-bold mt-2">
            <?= e($stat[1]) ?>
        </div>

        <div class="mt-4 p-2.5 rounded-lg bg-surface-container-low font-label-sm text-on-surface-variant">

            <?= e($stat[3]) ?>

        </div>

    </div>

    <?php endforeach; ?>

</div>

<!-- Analytics Charts -->

<div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg mb-space-xl">

    <!-- Grafik Transaksi -->

    <div class="lg:col-span-7 bg-surface-container-lowest rounded-xl p-space-lg shadow-sm">

        <h2 class="font-headline-sm text-headline-sm font-semibold text-on-surface">
            Tren Reservasi Harian
        </h2>

        <p class="text-on-surface-variant font-body-sm mt-1 mb-5">

            Jumlah reservasi berdasarkan tanggal pembuatan booking.

        </p>

        <?php if ($data['bookings']): ?>

        <div class="overflow-x-auto">

        <div class="flex items-end gap-3 border-b border-surface-variant pb-3"
            style="min-width: <?= max(300, count($data['bookings']) * 55) ?>px">

            <?php foreach ($data['bookings'] as $row): ?>

            <div class="flex-1 min-w-[45px] flex flex-col items-center gap-2">

                <div class="h-44 w-full flex items-end justify-center">

                    <div class="bg-primary rounded-t-lg w-8 flex items-start justify-center text-on-primary text-xs font-semibold pt-1"
                        style="height: <?= (int) round($row['bookings'] / $maxBookings * 100) ?>%"
                        title="<?= (int) $row['bookings'] ?> booking">

                        <?= (int) $row['bookings'] ?>

                    </div>

                </div>

                <span class="text-xs text-on-surface-variant whitespace-nowrap">

                    <?= e(date('d M', strtotime($row['day']))) ?>

                </span>

            </div>

            <?php endforeach; ?>

        </div>

        </div>

        <?php else: ?>

        <div class="py-16 text-center text-on-surface-variant">
            Tidak ada reservasi pada periode ini.
        </div>

        <?php endif; ?>

        <div class="grid grid-cols-2 gap-3 mt-5 border-t border-surface-variant pt-4">

            <div>

                <span class="font-label-sm text-on-surface-variant">
                    Rata-rata Durasi Booking
                </span>

                <div class="font-headline-sm font-bold">
                    <?= $avgDays ?> Hari
                </div>

            </div>

            <div>

                <span class="font-label-sm text-on-surface-variant">
                    Booking Lunas
                </span>

                <div class="font-headline-sm font-bold text-primary">
                    <?= $paidCount ?> Booking
                </div>

            </div>

        </div>

    </div>

    <!-- Distribusi Status -->

    <div class="lg:col-span-5 bg-surface-container-lowest rounded-xl p-space-lg shadow-sm">

        <h2 class="font-headline-sm text-headline-sm font-semibold text-on-surface">

            Distribusi Status Reservasi

        </h2>

        <p class="font-body-sm text-on-surface-variant mt-1">

            Proporsi status booking pada periode terpilih.

        </p>

        <div class="flex flex-col sm:flex-row items-center gap-5 mt-6">

            <div class="relative w-40 h-40 rounded-full shrink-0"
                style="background: <?= e($donut) ?>">

                <div class="absolute inset-6 rounded-full bg-surface-container-lowest flex flex-col items-center justify-center">

                    <strong class="text-2xl">
                        <?= $totalBooking ?>
                    </strong>

                    <span class="text-xs text-on-surface-variant">
                        Reservasi
                    </span>

                </div>

            </div>

            <div class="flex flex-col gap-3 w-full">

                <?php foreach ($data['statuses'] as $item): ?>

                <div class="flex items-center justify-between gap-2">

                    <div class="flex items-center gap-2">

                        <span class="w-3 h-3 rounded-sm shrink-0"
                            style="background: <?= e($statusColors[$item['status']] ?? '#999999') ?>">
                        </span>

                        <span class="text-sm">

                            <?= e($statusLabels[$item['status']] ?? $item['status']) ?>

                        </span>

                    </div>

                    <strong class="text-sm">

                        <?= $totalBooking > 0
                            ? round($item['total'] / $totalBooking * 100, 1)
                            : 0 ?>%

                    </strong>

                </div>

                <?php endforeach; ?>

                <?php if (!$data['statuses']): ?>

                <p class="text-on-surface-variant">
                    Belum ada data.
                </p>

                <?php endif; ?>

            </div>

        </div>

    </div>

</div>

<!-- Ringkasan Pembatalan -->

<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm mb-space-xl">

    <h2 class="font-headline-sm text-headline-sm font-semibold mb-4">
        Ringkasan Pembatalan &amp; Refund
    </h2>

    <div class="overflow-x-auto">

        <table class="w-full text-left">

            <thead class="bg-surface-container-low">

                <tr>

                    <th class="p-3">Status Pembatalan</th>

                    <th class="p-3">Jumlah Permohonan</th>

                    <th class="p-3">Nominal Refund Tercatat</th>

                </tr>

            </thead>

            <tbody class="divide-y divide-surface-container">

                <?php foreach ($data['cancellations'] as $row): ?>

                <tr>

                    <td class="p-3">

                        <?= e($cancelLabels[$row['status']] ?? $row['status']) ?>

                    </td>

                    <td class="p-3">
                        <?= (int) $row['total'] ?>
                    </td>

                    <td class="p-3">
                        <?= e(rupiah((float) $row['refund_amount'])) ?>
                    </td>

                </tr>

                <?php endforeach; ?>

                <?php if (!$data['cancellations']): ?>

                <tr>

                    <td colspan="3" class="p-5 text-center text-on-surface-variant">
                        Tidak ada pembatalan pada periode ini.
                    </td>

                </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<!-- Inventory Stock -->

<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm mb-space-xl">

    <h2 class="font-headline-sm text-headline-sm font-semibold">

        Kesehatan Stok Inventaris

    </h2>

    <p class="font-body-sm text-on-surface-variant mb-4">

        Kondisi stok saat ini berdasarkan basecamp dan kategori terpilih.
        Stok tidak dipengaruhi filter tanggal.

    </p>

    <div class="overflow-x-auto">

    <table class="w-full text-left text-body-sm">

        <thead>

            <tr class="bg-surface-container-low text-on-surface-variant">

                <th class="py-3.5 px-4">No</th>

                <th class="py-3.5 px-4">Nama Alat</th>

                <th class="py-3.5 px-4">Basecamp</th>

                <th class="py-3.5 px-4">Total Unit</th>

                <th class="py-3.5 px-4">Tidak Tersedia</th>

                <th class="py-3.5 px-4">Layak Pakai</th>

                <th class="py-3.5 px-4 min-w-[150px]">
                    Rasio Layak Pakai
                </th>

            </tr>

        </thead>

        <tbody class="divide-y divide-surface-container">

            <?php foreach ($data['stock'] as $i => $row): ?>

            <?php

            $percent = $row['total_units'] > 0

                ? round(
                    $row['serviceable_units'] /
                    $row['total_units'] * 100, 1
                )

                : 0;

            $barWidth = max(0, min(100, $percent));

            ?>

            <tr class="hover:bg-surface-container-low/50">

                <td class="py-3.5 px-4">
                    <?= $i + 1 ?>
                </td>

                <td class="py-3.5 px-4 font-semibold">
                    <?= e($row['name']) ?>
                </td>

                <td class="py-3.5 px-4">
                    <?= e(ucfirst($row['basecamp_id'])) ?>
                </td>

                <td class="py-3.5 px-4">
                    <?= (int) $row['total_units'] ?>
                </td>

                <td class="py-3.5 px-4 text-error">
                    <?= (int) $row['unavailable_units'] ?>
                </td>

                <td class="py-3.5 px-4 text-primary font-semibold">
                    <?= (int) $row['serviceable_units'] ?>
                </td>

                <td class="py-3.5 px-4">

                    <div class="flex items-center gap-2">

                        <div class="w-full h-2.5 rounded-full bg-surface-container-high overflow-hidden">

                            <div class="bg-primary h-2.5 rounded-full"
                                style="width: <?= $barWidth ?>%">
                            </div>

                        </div>

                        <span class="text-xs whitespace-nowrap">
                            <?= $percent ?>%
                        </span>

                    </div>

                </td>

            </tr>

            <?php endforeach; ?>

            <?php if (!$data['stock']): ?>

            <tr>

                <td colspan="7" class="p-5 text-center text-on-surface-variant">
                    Tidak ada stok ditemukan.
                </td>

            </tr>

            <?php endif; ?>

        </tbody>

    </table>

    </div>

    <div class="mt-4 text-on-surface-variant">

        Menampilkan <?= count($data['stock']) ?>
        baris inventaris dengan total <?= $totalUnits ?> unit.

    </div>

</div>

<!-- Insight Summary -->

<div class="grid grid-cols-1 md:grid-cols-3 gap-space-lg mb-space-md">

    <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm border-l-4 border-tertiary-container">

        <span class="font-label-sm uppercase text-on-surface-variant">
            Evaluasi Inventaris
        </span>

        <h3 class="font-headline-sm font-semibold mt-2">
            <?= $totalUnavailable ?> Unit Tidak Tersedia
        </h3>

        <p class="text-on-surface-variant mt-2">

            Periksa kondisi unit yang tidak tersedia pada menu
            pengelolaan alat.

        </p>

        <a href="<?= e(url('staff/alat.php')) ?>"
            class="inline-block text-primary font-semibold mt-4">

            Kelola Inventaris →

        </a>

    </div>

    <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm border-l-4 border-secondary">

        <span class="font-label-sm uppercase text-on-surface-variant">
            Evaluasi Pembatalan
        </span>

        <h3 class="font-headline-sm font-semibold mt-2">

            <?= $totalCancel ?> Permohonan

        </h3>

        <p class="text-on-surface-variant mt-2">

            Pantau permohonan pembatalan dan proses refund pelanggan.

        </p>

        <a href="<?= e(url('staff/pembatalan.php')) ?>"
            class="inline-block text-primary font-semibold mt-4">

            Lihat Pembatalan →

        </a>

    </div>

    <div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm border-l-4 border-primary">

        <span class="font-label-sm uppercase text-on-surface-variant">
            Ringkasan Keuangan
        </span>

        <h3 class="font-headline-sm font-semibold mt-2">

            <?= e(rupiah($totalRevenue)) ?>

        </h3>

        <p class="text-on-surface-variant mt-2">

            Total nilai booking lunas yang tidak dibatalkan
            atau ditolak pada periode terpilih.

        </p>

        <a href="<?= e(url('staff/reservasi.php')) ?>"
            class="inline-block text-primary font-semibold mt-4">

            Lihat Reservasi →

        </a>

    </div>

</div>

</div>

</main>

<?php require __DIR__ . '/../includes/layout_staff_bottom.php'; ?>
