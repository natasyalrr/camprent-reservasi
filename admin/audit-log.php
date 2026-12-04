<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/admin_audit_data.php';

remaining_role(['admin']);

$pageTitle = "Catatan Tindakan Staff";
$bodyClass = "bg-surface font-body-md text-body-md text-on-surface antialiased";
$activeMenu = 'catatan-tindakan';

$pdo = db();

$q = is_string($_GET['q'] ?? null)
    ? trim($_GET['q']) : '';

$action = is_string($_GET['action'] ?? null)
    ? $_GET['action'] : '';

$date = is_string($_GET['date'] ?? null)
    ? $_GET['date'] : '';

$userId = max(0, (int) ($_GET['user_id'] ?? 0));
$page = max(1, min(10000, (int) ($_GET['page'] ?? 1)));

$logs = admin_audit_data(
    $action,
    $page,
    $q,
    $date,
    $userId
);

$totalLogs = (int) $pdo->query(
    'SELECT COUNT(*) FROM audit_logs'
)->fetchColumn();

$todayLogs = (int) $pdo->query(
    'SELECT COUNT(*) FROM audit_logs
     WHERE DATE(created_at) = CURDATE()'
)->fetchColumn();

$activeActors = (int) $pdo->query(
    'SELECT COUNT(DISTINCT user_id)
     FROM audit_logs'
)->fetchColumn();

$topStaff = $pdo->query(
    "SELECT u.full_name, COUNT(*) AS total
     FROM audit_logs l
     JOIN users u ON u.id = l.user_id
     WHERE u.role IN ('staff','admin')
     GROUP BY u.id, u.full_name
     ORDER BY total DESC, u.id ASC
     LIMIT 1"
)->fetch(PDO::FETCH_ASSOC);

$actions = $pdo->query(
    'SELECT DISTINCT action
     FROM audit_logs ORDER BY action'
)->fetchAll(PDO::FETCH_COLUMN);

$actors = $pdo->query(
    'SELECT DISTINCT u.id, u.full_name
     FROM audit_logs l
     JOIN users u ON u.id = l.user_id
     ORDER BY u.full_name'
)->fetchAll(PDO::FETCH_ASSOC);

$actionLabels = [
    'article.create' => 'Tambah Artikel',
    'article.update' => 'Edit Artikel',
    'article.delete' => 'Hapus Artikel',
    'booking.confirm' => 'Konfirmasi Reservasi',
    'booking.reject' => 'Tolak Reservasi'
];

require __DIR__ . '/../includes/layout_staff_top.php';
?>
<main class="w-full pt-16 bg-surface min-h-[calc(100vh-4rem)] p-space-lg"><div class="flex flex-col w-full gap-space-lg">
<!-- Top Breadcrumb & Live Stream Bar -->
<div class="flex flex-wrap items-center justify-between gap-space-sm">
<div class="flex items-center gap-2">
<span class="font-label-sm text-label-sm text-outline uppercase tracking-wider">Administrasi &amp; Keamanan</span>
<span class="material-symbols-outlined text-[16px] text-outline">chevron_right</span>
<span class="font-label-sm text-label-sm font-semibold text-primary">Audit Trail &amp; Log Aktivitas</span>
</div>
<div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-secondary-container/60 text-on-secondary-container font-label-sm text-label-sm shadow-sm">
<span class="relative flex h-2 w-2">
<span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-primary opacity-75"></span>
<span class="relative inline-flex rounded-full h-2 w-2 bg-primary"></span>
</span>
<span class="font-medium">Audit Log Database</span>
</div>
</div>
<!-- Editorial Page Header -->
<div class="flex flex-col lg:flex-row lg:items-end justify-between gap-space-lg pb-space-xs">
<div class="flex flex-col gap-2 max-w-3xl">
<div class="inline-flex items-center gap-2 text-tertiary font-label-sm text-label-sm uppercase tracking-widest">
<span class="material-symbols-outlined text-[18px]">verified_user</span>
<span>Akuntabilitas Staf Operasional Nusantara</span>
</div>
<h1 class="font-headline-lg text-headline-lg text-on-surface leading-tight">
        Catatan Tindakan &amp; Audit Log Staf
      </h1>
<p class="font-body-md text-body-md text-on-surface-variant leading-relaxed">
        Rekam jejak digital aktivitas operasional sistem secara real-time untuk akuntabilitas verifikasi booking, pembatalan, denda kerusakan, dan pembaruan inventaris outdoor Nusantara.
      </p>
</div>
<div class="flex items-center gap-space-sm self-start lg:self-auto shrink-0">
<button class="inline-flex items-center gap-2 px-space-md py-2.5 rounded-xl bg-surface-container-high text-on-surface hover:bg-surface-container-highest transition-colors font-label-md text-label-md shadow-sm" type="button">
<span class="material-symbols-outlined text-[18px]">view_column</span>
<span>Kolom Tampilan</span>
</button>
<button class="inline-flex items-center gap-2 px-space-md py-2.5 rounded-xl bg-primary text-on-primary hover:bg-[#1f3d2b] transition-all font-label-md text-label-md shadow-sm active:scale-95"
type="button"
onclick="window.location.href='<?= e(url('actions/laporan/export.php?type=audit')) ?>'">
<span class="material-symbols-outlined text-[18px]">download</span>
<span>Ekspor Audit Log (.CSV)</span>
</button>
</div>
</div>
<!-- Metric Summary Cards (Bento Style) -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-space-md">
<!-- Card 1 -->
<div class="flex flex-col justify-between p-space-lg rounded-2xl bg-surface-container-lowest shadow-sm hover:shadow-md transition-shadow relative overflow-hidden">
<div class="absolute -right-6 -bottom-6 w-28 h-28 rounded-full bg-secondary-container/20 pointer-events-none"></div>
<div class="flex items-start justify-between">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm text-outline uppercase tracking-wider">Total Tindakan Hari Ini</span>
<span class="font-headline-lg text-headline-lg text-on-surface mt-1"><?= $todayLogs ?><span class="font-body-sm text-body-sm text-on-surface-variant font-normal">Aktivitas</span></span>
</div>
<div class="w-11 h-11 rounded-xl bg-surface-container flex items-center justify-center text-primary">
<span class="material-symbols-outlined text-[24px]">history</span>
</div>
</div>
<div class="mt-space-md pt-space-sm flex items-center justify-between font-label-sm text-label-sm text-on-surface-variant">
<span class="inline-flex items-center gap-1.5 text-secondary">
<span class="material-symbols-outlined text-[16px]">sync</span>
          Data Tercatat
        </span>
<span class="bg-surface-container px-2 py-0.5 rounded-md font-semibold text-on-surface">Total: <?= $totalLogs ?> log</span>
</div>
</div>
<!-- Card 2 -->
<div class="flex flex-col justify-between p-space-lg rounded-2xl bg-surface-container-lowest shadow-sm hover:shadow-md transition-shadow relative overflow-hidden">
<div class="absolute -right-6 -bottom-6 w-28 h-28 rounded-full bg-tertiary-fixed/30 pointer-events-none"></div>
<div class="flex items-start justify-between">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm text-outline uppercase tracking-wider">Jumlah Pelaksana</span>
<span class="font-headline-lg text-headline-lg text-on-surface mt-1"> <span class="font-body-sm text-body-sm text-tertiary font-semibold">Pengguna</span></span>
</div>
<div class="w-11 h-11 rounded-xl bg-tertiary-fixed/40 flex items-center justify-center text-tertiary">
<span class="material-symbols-outlined text-[24px]">gavel</span>
</div>
</div>
<div class="mt-space-md pt-space-sm flex items-center justify-between font-label-sm text-label-sm text-on-surface-variant">
<span class="inline-flex items-center gap-1.5 text-primary">
<span class="material-symbols-outlined text-[16px]">verified</span>
          Berdasarkan Audit Log
        </span>
<span class="bg-surface-container px-2 py-0.5 rounded-md font-semibold text-tertiary">Data Aktual</span>
</div>
</div>
<!-- Card 3 -->
<div class="flex flex-col justify-between p-space-lg rounded-2xl bg-surface-container-lowest shadow-sm hover:shadow-md transition-shadow relative overflow-hidden">
<div class="absolute -right-6 -bottom-6 w-28 h-28 rounded-full bg-primary-fixed/20 pointer-events-none"></div>
<div class="flex items-start justify-between">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm text-outline uppercase tracking-wider">Staf Paling Aktif</span>
<span class="font-headline-md text-headline-md text-on-surface mt-1 truncate"><?= e($topStaff['full_name'] ?? '-') ?></span>
</div>
<div class="w-11 h-11 rounded-xl bg-primary-container text-on-primary flex items-center justify-center">
<span class="material-symbols-outlined text-[22px]">badge</span>
</div>
</div>
<div class="mt-space-md pt-space-sm flex items-center justify-between font-label-sm text-label-sm text-on-surface-variant">
<span class="inline-flex items-center gap-1.5">
<span class="w-2 h-2 rounded-full bg-primary"></span>
          Pelaksana Teraktif
        </span>
<span class="bg-primary-fixed text-on-primary-fixed-variant px-2.5 py-0.5 rounded-full font-semibold"><?= (int) ($topStaff['total'] ?? 0) ?> Tindakan</span>
</div>
</div>
</div>
<!-- Filter & Operational Toolbar -->

<form method="get"
class="p-space-md rounded-2xl bg-surface-container-lowest shadow-sm flex flex-wrap items-center gap-space-sm">

    <input type="search"
        name="q"
        value="<?= e($q) ?>"
        placeholder="Cari aktivitas, petugas, objek..."
        class="flex-1 min-w-[220px] h-11 px-4 bg-surface-container-low text-on-surface rounded-xl">

    <input type="date"
        name="date"
        value="<?= e($date) ?>"
        class="h-11 px-3 rounded-xl bg-surface-container-low text-on-surface">

    <select name="action"
        class="h-11 px-3 rounded-xl bg-surface-container-low text-on-surface">

        <option value="">Semua Jenis Tindakan</option>

        <?php foreach ($actions as $act): ?>

            <option value="<?= e($act) ?>"
                <?= $action === $act ? 'selected' : '' ?>>

                <?= e($actionLabels[$act] ?? $act) ?>

            </option>

        <?php endforeach; ?>

    </select>

    <select name="user_id"
        class="h-11 px-3 rounded-xl bg-surface-container-low text-on-surface">

        <option value="0">Semua Pelaksana</option>

        <?php foreach ($actors as $actor): ?>

            <option value="<?= (int) $actor['id'] ?>"
                <?= $userId === (int) $actor['id'] ? 'selected' : '' ?>>

                <?= e($actor['full_name']) ?>

            </option>

        <?php endforeach; ?>

    </select>

    <button type="submit"
        class="h-11 px-4 rounded-xl bg-primary text-on-primary">

        Filter

    </button>

    <a href="<?= e(url('admin/audit-log.php')) ?>"
        class="h-11 px-4 rounded-xl bg-surface-container text-on-surface flex items-center">

        Reset

    </a>

    <button type="button"
        onclick="window.location.reload()"
        title="Muat Ulang Data"
        class="w-11 h-11 rounded-xl bg-surface-container-low flex items-center justify-center">

        <span class="material-symbols-outlined">refresh</span>

    </button>

</form>
<!-- Detailed Chronological Audit Table -->
<div class="rounded-2xl bg-surface-container-lowest shadow-sm overflow-hidden flex flex-col">
<div class="overflow-x-auto">
<table class="w-full text-left border-collapse">
<thead>
<tr class="bg-surface-container-low font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">
<th class="py-3.5 px-space-md">Waktu &amp; Tanggal</th>
<th class="py-3.5 px-space-md">Aktor / Pelaksana</th>
<th class="py-3.5 px-space-md">Jenis Tindakan</th>
<th class="py-3.5 px-space-md">Objek Terkait</th>
<th class="py-3.5 px-space-md min-w-[340px]">Rincian Tindakan &amp; Keterangan</th>
<th class="py-3.5 px-space-md">IP &amp; Perangkat</th>
</tr>
</thead>

<tbody class="font-body-sm text-body-sm text-on-surface divide-y-0">

<?php foreach ($logs as $log): ?>

<tr class="hover:bg-surface-container-low/70 transition-colors">

    <!-- Waktu -->
    <td class="py-4 px-space-md whitespace-nowrap align-top">

        <div class="flex flex-col">

            <span class="font-semibold text-on-surface">
                <?= e(date('H:i', strtotime($log['created_at']))) ?> WIB
            </span>

            <span class="font-label-sm text-label-sm text-outline">
                <?= e(date('d M Y', strtotime($log['created_at']))) ?>
            </span>

        </div>

    </td>

    <!-- Pelaksana -->
    <td class="py-4 px-space-md whitespace-nowrap align-top">

        <div class="flex items-center gap-2.5">

            <div class="w-8 h-8 rounded-full bg-primary flex items-center justify-center text-on-primary font-bold text-xs">
                <?= e(inisial($log['full_name'] ?? 'Tidak diketahui')) ?>
            </div>

            <div class="flex flex-col">

                <span class="font-label-md text-label-md font-semibold text-on-surface">
                    <?= e($log['full_name'] ?? 'Tidak diketahui') ?>
                </span>

                <span class="font-label-sm text-label-sm text-primary">
                    <?= e($log['role'] ?? '-') ?>
                </span>

            </div>

        </div>

    </td>

    <!-- Jenis Tindakan -->
    <td class="py-4 px-space-md whitespace-nowrap align-top">

        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm font-semibold">

            <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>

            <?= e($actionLabels[$log['action']] ?? $log['action']) ?>

        </span>

    </td>

    <!-- Objek -->
    <td class="py-4 px-space-md whitespace-nowrap align-top">

        <div class="flex flex-col">

            <span class="font-semibold text-primary">
                <?= e($log['entity_type']) ?>
            </span>

            <span class="font-label-sm text-label-sm text-outline">
                ID: <?= e((string) ($log['entity_id'] ?? '-')) ?>
            </span>

        </div>

    </td>

    <!-- Rincian Perubahan -->
    <td class="py-4 px-space-md align-top">

        <details>

            <summary class="cursor-pointer text-primary font-semibold">
                Lihat Rincian Perubahan
            </summary>

            <div class="mt-2 flex flex-col gap-2">

                <strong>Data Sebelum:</strong>

                <pre class="whitespace-pre-wrap break-all bg-surface-container-low rounded-lg p-2 text-xs"><?= e((string) ($log['old_values'] ?? '-')) ?></pre>

                <strong>Data Sesudah:</strong>

                <pre class="whitespace-pre-wrap break-all bg-surface-container-low rounded-lg p-2 text-xs"><?= e((string) ($log['new_values'] ?? '-')) ?></pre>

            </div>

        </details>

    </td>

    <!-- IP -->
    <td class="py-4 px-space-md whitespace-nowrap align-top">

        <span class="font-mono text-on-surface">
            <?= e($log['ip_address'] ?? '-') ?>
        </span>

    </td>

</tr>

<?php endforeach; ?>

<?php if (!$logs): ?>

<tr>
    <td colspan="6" class="py-8 text-center text-on-surface-variant">
        Tidak ada catatan tindakan ditemukan.
    </td>
</tr>

<?php endif; ?>

</tbody>
</table>
</div>
<!-- Table Pagination Footer -->

<div class="p-space-md bg-surface-container-low/50 flex flex-wrap items-center justify-between gap-space-sm font-label-sm text-label-sm text-on-surface-variant">

    <span>
        Halaman <?= $page ?> |
        Menampilkan <?= count($logs) ?> catatan |
        Total seluruh log: <?= $totalLogs ?>
    </span>

    <div class="flex items-center gap-2">

        <?php if ($page > 1): ?>

            <a class="px-3 py-2 rounded-lg bg-surface-container"
                href="?<?= e(http_build_query([
                    'q' => $q,
                    'action' => $action,
                    'date' => $date,
                    'user_id' => $userId,
                    'page' => $page - 1
                ])) ?>">

                Sebelumnya

            </a>

        <?php endif; ?>

        <?php if (count($logs) === 50 && $page < 10000): ?>

            <a class="px-3 py-2 rounded-lg bg-primary text-on-primary"
                href="?<?= e(http_build_query([
                    'q' => $q,
                    'action' => $action,
                    'date' => $date,
                    'user_id' => $userId,
                    'page' => $page + 1
                ])) ?>">

                Selanjutnya

            </a>

        <?php endif; ?>

    </div>

</div>
<!-- Bottom Security Card -->

<div class="p-space-lg rounded-2xl bg-surface-container-low shadow-sm">

    <div class="flex items-center gap-3 mb-3">

        <div class="w-10 h-10 rounded-xl bg-primary text-on-primary flex items-center justify-center">

            <span class="material-symbols-outlined">shield</span>

        </div>

        <div>

            <h2 class="font-headline-sm text-headline-sm text-on-surface">
                Keamanan Catatan Tindakan
            </h2>

            <span class="font-label-sm text-label-sm text-outline">
                Audit Trail CampRent
            </span>

        </div>

    </div>

    <p class="font-body-md text-body-md text-on-surface-variant">

        Aktivitas yang tercatat oleh sistem disimpan dalam database
        sebagai riwayat tindakan pengguna. Informasi ini membantu
        Administrator memantau perubahan data dan melakukan evaluasi
        kegiatan operasional CampRent.

    </p>

    <div class="mt-3 text-primary font-semibold">

        Akses terbatas untuk Administrator.

    </div>

</div>
</div></main>
<?php require __DIR__ . '/../includes/layout_staff_bottom.php'; ?>
