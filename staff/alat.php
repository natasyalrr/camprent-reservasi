<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/staff_remaining.php';
remaining_role(['staff', 'admin']);
$pageTitle = "Alat & Kategori";
$bodyClass = "bg-surface font-body-md text-on-surface antialiased";
$activeMenu = 'alat-kategori';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/staff_helpers.php';

$pdo = db();
$categories = $pdo->query(
    'SELECT c.id, c.name, c.is_active, (SELECT COUNT(*) FROM equipment e WHERE e.category_id = c.id) AS cnt
     FROM categories c ORDER BY c.name'
)->fetchAll();
$activeCategories = array_values(array_filter($categories, fn($c) => $c['is_active']));
$basecamps = $pdo->query('SELECT id, city FROM basecamps WHERE is_active = 1 ORDER BY city')->fetchAll();
$equipment = $pdo->query(
    'SELECT e.id, e.sku, e.name, e.category_id, c.name AS category_name, e.brand, e.daily_rate, e.image_path,
            e.description, e.is_active
     FROM equipment e JOIN categories c ON c.id = e.category_id
     ORDER BY e.name'
)->fetchAll();

$stocks = [];
foreach ($pdo->query('SELECT equipment_id, basecamp_id, total_units, unavailable_units FROM equipment_stocks')->fetchAll() as $s) {
    $stocks[$s['equipment_id']][$s['basecamp_id']] = ['total' => (int) $s['total_units'], 'unavailable' => (int) $s['unavailable_units']];
}
$checks = [];
foreach ($pdo->query('SELECT equipment_id, item_text FROM equipment_checklists ORDER BY equipment_id, sort_order, id')->fetchAll() as $c) {
    $checks[$c['equipment_id']][] = $c['item_text'];
}
// Statistik global dan filter inventaris.
$totalEquipment = count($equipment);
$totalUnits = 0;
$unavailableUnits = 0;
foreach ($stocks as $byBasecamp) {
    $totalUnits += array_sum(array_column($byBasecamp, 'total'));
    $unavailableUnits += array_sum(array_column($byBasecamp, 'unavailable'));
}
$usablePercent = $totalUnits > 0 ? round(max(0, $totalUnits - $unavailableUnits) / $totalUnits * 100, 1) : 0;
$rentedUnits = (int) $pdo->query("SELECT COALESCE(SUM(q), 0) FROM (
    SELECT bi.quantity AS q FROM booking_items bi JOIN bookings b ON b.id = bi.booking_id
    WHERE b.booking_status = 'rented' AND bi.equipment_id IS NOT NULL
    UNION ALL
    SELECT bi.quantity * pi.quantity FROM booking_items bi JOIN bookings b ON b.id = bi.booking_id
    JOIN package_items pi ON pi.package_id = bi.package_id WHERE b.booking_status = 'rented'
) x")->fetchColumn();
$rentedBookings = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status = 'rented'")->fetchColumn();
$pendingClaims = (int) $pdo->query("SELECT COUNT(*) FROM damage_reports WHERE compensation_status = 'pending'")->fetchColumn();
$get = static fn($key) => is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
$q = $get('q');
$category = $get('category');
$condition = $get('condition');
$equipment = array_values(array_filter($equipment, static function ($a) use ($q, $category, $condition, $stocks) {
    $st = $stocks[$a['id']] ?? [];
    $total = array_sum(array_column($st, 'total'));
    $bad = array_sum(array_column($st, 'unavailable'));
    if ($q !== '' && mb_stripos($a['name'].' '.$a['sku'].' '.$a['category_name'], $q) === false) return false;
    if ($category !== '' && (string) $a['category_id'] !== $category) return false;
    if ($condition === 'prima' && ($total === 0 || $bad > 0)) return false;
    if ($condition === 'unavailable' && $bad === 0) return false;
    if ($condition === 'empty' && $total !== 0) return false;
    return true;
}));
$filteredCount = count($equipment);
$perPage = 10;
$totalPages = max(1, (int) ceil($filteredCount / $perPage));
$page = min($totalPages, max(1, (int) $get('page')));
$offset = ($page - 1) * $perPage;
$equipment = array_slice($equipment, $offset, $perPage);
$pageUrl = static fn($p) => url('staff/alat.php?' . http_build_query(['q'=>$q,'category'=>$category,'condition'=>$condition,'page'=>$p]));
require __DIR__ . '/../includes/layout_staff_top.php';
?>

<style>
    #form-alat input[type="number"]::-webkit-inner-spin-button,
    #form-alat input[type="number"]::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    #form-alat input[type="number"] {
        appearance: textfield;
        -moz-appearance: textfield;
    }
</style>

<main class="w-full pt-16 bg-surface">
<div class="max-w-[1440px] mx-auto px-margin-desktop py-space-lg">
<div class="flex flex-col w-full">
    <?= staff_flash_render() ?>
<!-- Top Page Header & Context Action Bar -->
<div class="flex flex-col lg:flex-row lg:items-end justify-between gap-space-md mb-space-lg">
<div>
<div class="flex items-center gap-2 mb-1">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-primary font-bold">Katalog Logistik Gudang</span>
<span class="w-1.5 h-1.5 rounded-full bg-outline-variant"></span>
<span class="font-label-sm text-label-sm text-on-surface-variant">Data inventaris terkini</span>
</div>
<h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight leading-tight">
        Manajemen Inventaris Alat &amp; Kategori
      </h1>
<p class="font-body-md text-body-md text-on-surface-variant max-w-3xl mt-1">
        Kelola katalog perlengkapan outdoor, stok unit operasional, unit dalam perbaikan/hilang, tarif sewa harian, dan struktur kategori pendakian Nusantara.
      </p>
</div>
<!-- Right Header Actions -->
<div class="flex items-center gap-3 self-start lg:self-end">
<button class="inline-flex items-center gap-2 px-space-md py-2.5 rounded-xl bg-surface-container hover:bg-surface-container-high text-on-surface font-label-lg text-label-lg transition-colors"
type="button"
onclick="window.location.href='<?= e(url('actions/laporan/export.php?type=stok')) ?>'">
<span class="material-symbols-outlined text-[18px]">file_download</span>
<span>Ekspor CSV</span>
</button>
<button class="inline-flex items-center gap-2 px-space-md py-2.5 rounded-xl bg-primary hover:bg-primary-container text-on-primary font-label-lg text-label-lg shadow-sm transition-all transform active:scale-98" id="btn-open-modal" onclick="openAddModal()" type="button">
<span class="material-symbols-outlined text-[20px]">add</span>
<span>Tambah Alat Baru</span>
</button>
</div>
</div>
<!-- Primary Tab Selector & Filter Bar -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-space-md pb-space-md border-b border-surface-variant/70 mb-space-lg">
<!-- Tabs Switcher -->
<div class="inline-flex p-1 rounded-xl bg-surface-container-high" role="tablist">
<button class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-primary text-on-primary font-label-lg text-label-lg shadow-sm transition-all" id="tab-btn-alat" onclick="switchMainTab('alat')" type="button">
<span class="material-symbols-outlined text-[18px]">inventory</span>
<span>Tab Alat</span>
<span class="px-2 py-0.5 rounded-full bg-primary-container text-on-primary-container font-label-sm text-label-sm ml-1"><?= $totalEquipment ?> Item Terdaftar</span>
</button>
<button class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-on-surface-variant hover:text-on-surface font-label-lg text-label-lg transition-colors" id="tab-btn-kategori" onclick="switchMainTab('kategori')" type="button">
<span class="material-symbols-outlined text-[18px]">category</span>
<span>Tab Kategori</span>
<span class="px-2 py-0.5 rounded-full bg-surface-container-highest text-on-surface font-label-sm text-label-sm ml-1"><?= count($categories) ?> Kategori</span>
</button>
</div>
<!-- Filters & Search for Tab Alat -->
<form method="get" class="flex flex-wrap items-center gap-3" id="filter-controls-alat">
<!-- Search Input -->
<div class="relative min-w-[260px]">
<span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline text-[18px]">search</span>
<input class="w-full pl-9 pr-3 py-2 text-on-surface placeholder:text-outline bg-surface-container-lowest rounded-xl font-body-sm text-body-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-primary/20" placeholder="Cari nama alat, SKU, atau kategori..." type="search" name="q" value="<?= e($q) ?>"/>
</div>
<select name="category" class="px-3 py-2 rounded-xl bg-surface-container-lowest">
<option value="">Semua Kategori</option>
<?php foreach ($categories as $c): ?>
<option value="<?= e((string) $c['id']) ?>" <?= $category === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
<?php endforeach; ?>
</select>
<select name="condition" class="px-3 py-2 rounded-xl bg-surface-container-lowest">
<option value="">Kondisi: Semua</option>
<option value="prima" <?= $condition === 'prima' ? 'selected' : '' ?>>Semua Unit Layak</option>
<option value="unavailable" <?= $condition === 'unavailable' ? 'selected' : '' ?>>Ada Unit Tidak Layak</option>
<option value="empty" <?= $condition === 'empty' ? 'selected' : '' ?>>Tanpa Stok</option>
</select>
<button type="submit" class="px-3 py-2 rounded-xl bg-primary text-on-primary">Cari</button>
<a href="<?= e(url('staff/alat.php')) ?>" class="px-3 py-2 rounded-xl bg-surface-container">Reset</a>
</form>
</div>
<!-- VIEW CONTAINER: TAB ALAT -->
<div class="flex flex-col gap-space-lg" id="view-tab-alat">
<!-- Summary Stat Banners -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-md">
<!-- Stat 1: Total Stok Gudang -->
<div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex items-start justify-between">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant font-bold">Total Stok Gudang</span>
<div class="flex items-baseline gap-2 mt-1">
<span class="font-display text-headline-lg font-bold text-on-surface"><?= $totalUnits ?></span>
<span class="font-label-sm text-label-sm text-primary font-bold">Unit</span>
</div>
<span class="font-body-sm text-body-sm text-primary flex items-center gap-1 mt-1">
<span class="material-symbols-outlined text-[16px]">check_circle</span>
            <?= e((string) $usablePercent) ?>% Layak Pakai
          </span>
</div>
<div class="w-10 h-10 rounded-xl bg-secondary-fixed flex items-center justify-center text-on-secondary-fixed">
<span class="material-symbols-outlined text-[22px]">warehouse</span>
</div>
</div>
<!-- Stat 2: Sedang Disewa -->
<div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex items-start justify-between">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant font-bold">Disewa di Lapangan</span>
<div class="flex items-baseline gap-2 mt-1">
<span class="font-display text-headline-lg font-bold text-on-surface"><?= $rentedUnits ?></span>
<span class="font-label-sm text-label-sm text-tertiary font-bold">Unit</span>
</div>
<span class="font-body-sm text-body-sm text-on-surface-variant flex items-center gap-1 mt-1">
<span class="material-symbols-outlined text-[16px] text-tertiary">hiking</span>
            <?= $rentedBookings ?> Booking Berstatus Disewa
          </span>
</div>
<div class="w-10 h-10 rounded-xl bg-tertiary-fixed flex items-center justify-center text-on-tertiary-fixed">
<span class="material-symbols-outlined text-[22px]">terrain</span>
</div>
</div>
<!-- Stat 3: Rusak / Butuh Servis -->
<div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex items-start justify-between">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-error font-bold">Unit Tidak Layak</span>
<div class="flex items-baseline gap-2 mt-1">
<span class="font-display text-headline-lg font-bold text-error"><?= $unavailableUnits ?></span>
<span class="font-label-sm text-label-sm text-error font-bold">Unit</span>
</div>
<span class="font-body-sm text-body-sm text-error flex items-center gap-1 mt-1">
<span class="material-symbols-outlined text-[16px]">build</span>
            Stok rusak atau hilang
          </span>
</div>
<div class="w-10 h-10 rounded-xl bg-error-container flex items-center justify-center text-on-error-container">
<span class="material-symbols-outlined text-[22px]">handyman</span>
</div>
</div>
<!-- Stat 4: Hilang Belum Diganti -->
<div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex items-start justify-between">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-error font-bold">Klaim Menunggu Penyelesaian</span>
<div class="flex items-baseline gap-2 mt-1">
<span class="font-display text-headline-lg font-bold text-error"><?= $pendingClaims ?></span>
<span class="font-label-sm text-label-sm text-error font-bold">Klaim</span>
</div>
<span class="font-body-sm text-body-sm text-on-surface-variant flex items-center gap-1 mt-1">
<span class="material-symbols-outlined text-[16px] text-error">receipt_long</span>
            Laporan dengan status pending
          </span>
</div>
<div class="w-10 h-10 rounded-xl bg-error-container flex items-center justify-center text-on-error-container">
<span class="material-symbols-outlined text-[22px]">inventory_2</span>
</div>
</div>
</div>
<!-- Inventory Data Table Card -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden flex flex-col">
<div class="px-space-md py-3.5 bg-surface-container-low flex items-center justify-between">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-[18px] text-primary">view_list</span>
<span class="font-label-lg text-label-lg text-on-surface font-bold">Daftar Inventaris Unit Lapangan</span>
<span class="px-2 py-0.5 rounded-full bg-surface-variant text-on-surface-variant font-label-sm text-label-sm">Menampilkan <?= count($equipment) ?> dari <?= $filteredCount ?> data</span>
</div>
<div class="flex items-center gap-2">
<button class="p-1 rounded-lg hover:bg-surface-container text-on-surface-variant" title="Urutan nama A–Z" type="button" disabled>
<span class="material-symbols-outlined text-[18px]">sort</span>
</button>
<button class="p-1 rounded-lg hover:bg-surface-container text-on-surface-variant" title="Pengaturan kolom belum tersedia" type="button" disabled>
<span class="material-symbols-outlined text-[18px]">view_column</span>
</button>
</div>
</div>
<div class="overflow-x-auto">
<table class="w-full text-left text-on-surface">
<thead class="bg-surface-container font-label-md text-label-md uppercase tracking-wider text-on-surface-variant border-b border-surface-variant/40">
<tr>
<th class="py-3 px-space-md font-bold" scope="col">Alat &amp; Deskripsi Singkat</th>
<th class="py-3 px-space-md font-bold" scope="col">Kategori</th>
<th class="py-3 px-space-md font-bold" scope="col">Stok &amp; Status Alokasi</th>
<th class="py-3 px-space-md font-bold" scope="col">Kondisi Fisik</th>
<th class="py-3 px-space-md font-bold" scope="col">Tarif Sewa / Hari</th>
<th class="py-3 px-space-md font-bold text-center" scope="col">Status Katalog</th>
<th class="py-3 px-space-md font-bold text-right" scope="col">Aksi</th>
</tr>
</thead>
<tbody class="divide-y divide-surface-variant/30 font-body-sm text-body-sm">
<?php foreach ($equipment as $a):
    $st = $stocks[$a['id']] ?? [];
    $total = array_sum(array_column($st, 'total'));
    $bad = array_sum(array_column($st, 'unavailable'));
    $usable = max(0, $total - $bad);
    $usablePct = $total > 0 ? (int) round($usable / $total * 100) : 0;
    $badPct = $total > 0 ? 100 - $usablePct : 0;
    $img = $a['image_path'] ? url($a['image_path']) : asset('images/tenda-dome.jpg');
    $payload = ['id' => $a['id'], 'name' => $a['name'], 'sku' => $a['sku'], 'category_id' => (int) $a['category_id'],
                'brand' => $a['brand'], 'daily_rate' => (float) $a['daily_rate'], 'description' => (string) $a['description'],
                'is_active' => (bool) $a['is_active'], 'stocks' => $st, 'checklist' => implode("\n", $checks[$a['id']] ?? [])];
?>
<tr class="hover:bg-surface-container-low/60 transition-colors">
<td class="py-3.5 px-space-md">
<div class="flex items-center gap-3">
<div class="w-14 h-14 rounded-lg overflow-hidden bg-surface-container flex-shrink-0 flex items-center justify-center relative">

    <?php if ($img !== ''): ?>

        <img
            class="w-full h-full object-cover"
            alt="<?= e($a['name']) ?>"
            src="<?= e($img) ?>"
            onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');"
        />

        <span
            class="material-symbols-outlined text-outline text-[26px] hidden"
            title="File foto tidak ditemukan">
            image_not_supported
        </span>

    <?php else: ?>

        <span
            class="material-symbols-outlined text-outline text-[26px]"
            title="Belum ada foto alat">
            image
        </span>

    <?php endif; ?>

</div>
<div class="flex flex-col min-w-0">
<span class="font-label-lg text-label-lg font-bold text-on-surface truncate"><?= e($a['name']) ?></span>
<span class="font-label-sm text-label-sm text-primary tracking-wide">SKU: <?= e($a['sku']) ?></span>
<span class="font-body-sm text-body-sm text-on-surface-variant truncate max-w-xs text-xs"><?= e(mb_strimwidth((string) $a['description'], 0, 90, '…')) ?></span>
</div>
</div>
</td>
<td class="py-3.5 px-space-md">
<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-surface-container text-on-surface font-label-md text-label-md">
<span class="material-symbols-outlined text-[16px] text-primary">category</span>
<?= e($a['category_name']) ?>
</span>
</td>
<td class="py-3.5 px-space-md">
<div class="flex flex-col gap-1">
<div class="flex items-center gap-2">
<span class="font-bold text-on-surface"><?= (int) $total ?> Unit Total</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">(<?= (int) $usable ?> Layak Sewa)</span>
</div>
<div class="w-36 h-1.5 rounded-full bg-surface-container overflow-hidden flex">
<div class="bg-primary h-full" style="width: <?= $usablePct ?>%" title="Layak sewa: <?= (int) $usable ?>"></div>
<div class="bg-error h-full" style="width: <?= $badPct ?>%" title="Tidak layak: <?= (int) $bad ?>"></div>
</div>
</div>
</td>
<td class="py-3.5 px-space-md">
<?php if ($total === 0): ?>
<span>Tanpa stok</span>
<?php elseif ($bad > 0): ?>
<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-error-container text-on-error-container font-label-sm text-label-sm font-semibold">
<span class="material-symbols-outlined text-[14px]">error</span> <?= (int) $bad ?> Unit tidak layak
</span>
<?php else: ?>
<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-sm text-label-sm font-semibold">
<span class="material-symbols-outlined text-[14px]">check_circle</span> Prima
</span>
<?php endif; ?>
</td>
<td class="py-3.5 px-space-md">
<span class="font-bold text-primary text-base"><?= e(rupiah((float) $a['daily_rate'])) ?><span class="text-xs font-normal text-on-surface-variant"> / hari</span></span>
</td>
<td class="py-3.5 px-space-md text-center">
<?php if ($a['is_active']): ?>
<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-md text-label-md font-bold"><span class="w-1.5 h-1.5 rounded-full bg-primary inline-block"></span> Aktif</span>
<?php else: ?>
<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-surface-container-high text-on-surface-variant font-label-md text-label-md font-bold">Nonaktif</span>
<?php endif; ?>
</td>
<td class="py-3.5 px-space-md text-right">
<div class="inline-flex items-center gap-1">
<button type="button" title="Edit Alat" data-alat="<?= e(json_encode($payload, JSON_UNESCAPED_UNICODE)) ?>" onclick="openEditAlat(this)" class="w-8 h-8 rounded-lg hover:bg-surface-container flex items-center justify-center text-on-surface-variant hover:text-primary transition-colors">
<span class="material-symbols-outlined text-[18px]">edit</span>
</button>
<form method="post" action="<?= e(url('actions/alat/delete.php')) ?>" onsubmit="return confirm('Hapus alat ini? Jika sudah pernah dipakai, alat hanya dinonaktifkan.')">
<?= csrf_field() ?>
<input type="hidden" name="id" value="<?= e($a['id']) ?>">
<button type="submit" title="Hapus" class="w-8 h-8 rounded-lg hover:bg-error-container/40 flex items-center justify-center text-on-surface-variant hover:text-error transition-colors">
<span class="material-symbols-outlined text-[18px]">delete</span>
</button>
</form>
</div>
</td>
</tr>
<?php endforeach; ?>
<?php if (!$equipment): ?>
<tr><td colspan="7" class="py-8 text-center text-on-surface-variant font-body-md text-body-md">Tidak ada alat yang ditemukan.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
<!-- Pagination Footer -->
<div class="p-space-md bg-surface-container-low flex flex-wrap items-center justify-between gap-3">
<span>Menampilkan <?= $filteredCount ? $offset + 1 : 0 ?>–<?= $offset + count($equipment) ?> dari <?= $filteredCount ?> item inventaris</span>
<div class="flex items-center gap-3">
<?php if ($page > 1): ?><a class="text-primary" href="<?= e($pageUrl($page - 1)) ?>">Sebelumnya</a><?php endif; ?>
<span>Halaman <?= $page ?> / <?= $totalPages ?></span>
<?php if ($page < $totalPages): ?><a class="text-primary" href="<?= e($pageUrl($page + 1)) ?>">Selanjutnya</a><?php endif; ?>
</div>
</div>
</div>
</div>
<!-- VIEW CONTAINER: TAB KATEGORI (Initially hidden or toggled) -->
<div class="hidden flex-col gap-space-lg" id="view-tab-kategori">
<!-- Header Subtitle & Quick Add Category -->
<div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-space-md">
<div>
<h3 class="font-headline-md text-headline-md text-on-surface">Struktur Kategori Peralatan</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-1">
          Atur pengelompokan perlengkapan pendakian untuk katalog booking tamu dan departemen logistik lapangan.
        </p>
</div>
<!-- Quick Add Category Form -->
<form method="post" action="<?= e(url('actions/alat/kategori.php')) ?>" class="flex flex-wrap sm:flex-nowrap items-center gap-2">
<?= csrf_field() ?>
<input type="hidden" name="op" value="save">
<input name="name" required maxlength="100" class="px-space-md py-2.5 rounded-xl bg-surface-container-low font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:outline-none focus:ring-2 focus:ring-primary/20 min-w-[260px]" placeholder="Nama Kategori Baru (misal: Navigasi &amp; GPS)" type="text"/>
<button class="px-space-md py-2.5 rounded-xl bg-primary hover:bg-primary-container text-on-primary font-label-lg text-label-lg whitespace-nowrap flex items-center gap-1.5 transition-colors" type="submit">
<span class="material-symbols-outlined text-[18px]">add</span>
<span>Tambah Kategori</span>
</button>
</form>
</div>
<!-- Category Grid Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-space-md">
<?php foreach ($categories as $c): ?>
<div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm hover:shadow-md transition-shadow flex items-start justify-between">
<div class="flex items-start gap-3">
<div class="w-12 h-12 rounded-xl bg-primary/10 text-primary flex items-center justify-center flex-shrink-0">
<span class="material-symbols-outlined text-[24px]">category</span>
</div>
<div class="flex flex-col">
<span class="font-headline-sm text-headline-sm text-on-surface"><?= e($c['name']) ?></span>
<span class="font-label-sm text-label-sm text-primary font-bold mt-0.5"><?= (int) $c['cnt'] ?> Alat Terdaftar</span>
<span class="font-body-sm text-body-sm text-on-surface-variant text-xs mt-1"><?= $c['is_active'] ? 'Aktif' : 'Nonaktif' ?></span>
</div>
</div>
<div class="flex items-center gap-1">
<form method="post" action="<?= e(url('actions/alat/kategori.php')) ?>">
<?= csrf_field() ?>
<input type="hidden" name="op" value="save">
<input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
<input type="hidden" name="name" value="<?= e($c['name']) ?>">
<input type="hidden" name="is_active" value="<?= $c['is_active'] ? '1' : '0' ?>">
<button type="submit" class="p-1.5 rounded-lg hover:bg-surface-container text-on-surface-variant hover:text-primary transition-colors" title="Ubah nama" onclick="var n = prompt('Nama kategori:', this.form.name.value); if (!n) { return false; } this.form.name.value = n;">
<span class="material-symbols-outlined text-[18px]">edit</span>
</button>
</form>
<form method="post" action="<?= e(url('actions/alat/kategori.php')) ?>">
<?= csrf_field() ?>
<input type="hidden" name="op" value="save">
<input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
<input type="hidden" name="name" value="<?= e($c['name']) ?>">
<input type="hidden" name="is_active" value="<?= $c['is_active'] ? '0' : '1' ?>">
<button type="submit" class="p-1.5 rounded-lg hover:bg-surface-container text-on-surface-variant hover:text-primary transition-colors" title="<?= $c['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>">
<span class="material-symbols-outlined text-[18px]"><?= $c['is_active'] ? 'visibility_off' : 'visibility' ?></span>
</button>
</form>
<form method="post" action="<?= e(url('actions/alat/kategori.php')) ?>" onsubmit="return confirm('Hapus kategori ini?')">
<?= csrf_field() ?>
<input type="hidden" name="op" value="delete">
<input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
<button type="submit" class="p-1.5 rounded-lg hover:bg-error-container/50 text-on-surface-variant hover:text-error transition-colors" title="Hapus">
<span class="material-symbols-outlined text-[18px]">delete</span>
</button>
</form>
</div>
</div>
<?php endforeach; ?>
</div>
</div>
<?php $inCls = 'w-full px-space-md py-2.5 rounded-xl bg-surface-container-low font-body-sm text-body-sm text-on-surface focus:outline-none focus:ring-2 focus:ring-primary/20'; ?>
<div class="fixed inset-0 z-50 flex items-center justify-center bg-inverse-surface/40 backdrop-blur-sm p-4 hidden" id="modal-tambah-alat">
<form method="post" enctype="multipart/form-data" id="form-alat" action="<?= e(url('actions/alat/save.php')) ?>" class="bg-surface-container-lowest w-full max-w-2xl rounded-2xl shadow-xl overflow-hidden flex flex-col max-h-[90vh]">
<?= csrf_field() ?>
<input type="hidden" name="id" value="">
<div class="p-space-lg bg-surface-container-low flex items-center justify-between border-b border-surface-variant/40">
<h3 class="font-headline-md text-headline-md text-on-surface leading-tight" id="modal-alat-judul">Tambah Alat Baru</h3>
<button class="w-9 h-9 rounded-full bg-surface-container hover:bg-surface-container-high flex items-center justify-center text-on-surface-variant" onclick="closeAddModal()" type="button">
<span class="material-symbols-outlined text-[20px]">close</span>
</button>
</div>
<div class="p-space-lg overflow-y-auto flex flex-col gap-space-md">
<div class="grid grid-cols-1 md:grid-cols-3 gap-space-md">
<div class="md:col-span-2 flex flex-col gap-1.5">
<label class="font-label-lg text-label-lg text-on-surface font-semibold">Nama Alat <span class="text-error">*</span></label>
<input class="<?= $inCls ?>" type="text" name="name" required maxlength="180"/>
</div>
<div class="flex flex-col gap-1.5">
<label class="font-label-lg text-label-lg text-on-surface font-semibold">SKU <span class="text-error">*</span></label>
<input class="<?= $inCls ?> font-mono uppercase" type="text" name="sku" required maxlength="32" placeholder="TND-DOME-04"/>
</div>
</div>
<div class="grid grid-cols-1 md:grid-cols-3 gap-space-md">
<div class="flex flex-col gap-1.5">
<label class="font-label-lg text-label-lg text-on-surface font-semibold">Kategori <span class="text-error">*</span></label>
<select class="<?= $inCls ?>" name="category_id" required>
<?php foreach ($activeCategories as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
</select>
</div>
<div class="flex flex-col gap-1.5">
<label class="font-label-lg text-label-lg text-on-surface font-semibold">Merek <span class="text-error">*</span></label>
<input class="<?= $inCls ?>" type="text" name="brand" required maxlength="120"/>
</div>
<div class="flex flex-col gap-1.5">
<label class="font-label-lg text-label-lg text-on-surface font-semibold">Tarif Sewa / Hari (Rp) <span class="text-error">*</span></label>
<input class="<?= $inCls ?> font-bold" type="number" name="daily_rate" min="1" required/>
</div>
</div>
<div class="flex flex-col gap-2">

    <label class="font-label-lg text-label-lg text-on-surface font-semibold">
        Stok per Basecamp
    </label>

    <p class="text-xs text-on-surface-variant">
        Masukkan total alat dan jumlah alat yang tidak layak
        disewakan karena rusak atau hilang.
    </p>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">

        <?php foreach ($basecamps as $b): ?>

        <div class="flex flex-col gap-2 p-3 rounded-xl bg-surface-container-low">

            <span class="font-label-md text-label-md font-bold text-on-surface capitalize">
                <?= e($b['city']) ?>
            </span>

            <label class="text-xs font-medium text-on-surface-variant">
                Total Stok (Unit)
            </label>

            <input
                class="w-full min-w-0 px-2 py-2 rounded-lg bg-surface-container-lowest font-body-sm text-body-sm"
                type="number"
                min="0"
                step="1"
                name="stock[<?= e($b['id']) ?>][total_units]"
                value="0"
                placeholder="Total stok"
                title="Jumlah keseluruhan alat"
                aria-label="Total stok <?= e($b['city']) ?>"
                required
            />

            <label class="text-xs font-medium text-on-surface-variant">
                Tidak Layak Sewa
            </label>

            <input
                class="w-full min-w-0 px-2 py-2 rounded-lg bg-surface-container-lowest font-body-sm text-body-sm"
                type="number"
                min="0"
                step="1"
                name="stock[<?= e($b['id']) ?>][unavailable_units]"
                value="0"
                placeholder="Tidak layak"
                title="Jumlah alat rusak atau hilang"
                aria-label="Stok tidak layak <?= e($b['city']) ?>"
                required
            />

            <p class="text-[11px] text-on-surface-variant">
                Isi 0 jika semua alat layak sewa.
            </p>

        </div>

        <?php endforeach; ?>

    </div>

    <div class="flex items-start gap-2 p-3 rounded-xl bg-surface-container-low">

        <span class="material-symbols-outlined text-primary text-[18px]">
            info
        </span>

        <p class="text-xs text-on-surface-variant">
            Stok layak sewa = Total Stok - Stok Tidak Layak.
            Jumlah stok tidak layak tidak boleh melebihi
            total stok pada masing-masing basecamp.
        </p>

    </div>

</div>
<div class="flex flex-col gap-1.5">
<label class="font-label-lg text-label-lg text-on-surface font-semibold">Foto Alat (JPG, PNG, atau WEBP, maks 2 MB)</label>
<input class="<?= $inCls ?>" type="file" name="image" accept="image/jpeg,image/png,image/webp"/>
</div>
<div class="flex flex-col gap-1.5">
<label class="font-label-lg text-label-lg text-on-surface font-semibold">Deskripsi &amp; Spesifikasi</label>
<textarea class="<?= $inCls ?>" rows="3" name="description"></textarea>
</div>
<div class="flex flex-col gap-1.5">
<label class="font-label-lg text-label-lg text-on-surface font-semibold">Checklist Serah Terima (satu item per baris)</label>
<textarea class="<?= $inCls ?>" rows="3" name="checklist" placeholder="1× Inner tent&#10;1× Flysheet"></textarea>
</div>
<label class="flex items-center gap-3 p-3 rounded-xl bg-surface-container-low cursor-pointer">
<input type="hidden" name="is_active" value="0">
<input checked class="w-4 h-4 rounded text-primary accent-primary cursor-pointer" type="checkbox" name="is_active" value="1" id="alat-aktif"/>
<span class="font-label-lg text-label-lg font-bold text-on-surface">Tampilkan di katalog publik</span>
</label>
</div>
<div class="p-space-md bg-surface-container-low flex items-center justify-end gap-3 border-t border-surface-variant/40">
<button class="px-space-md py-2.5 rounded-xl bg-surface-container hover:bg-surface-container-high text-on-surface font-label-lg text-label-lg transition-colors" onclick="closeAddModal()" type="button">Batal</button>
<button class="px-space-md py-2.5 rounded-xl bg-primary hover:bg-primary-container text-on-primary font-label-lg text-label-lg shadow-sm transition-colors flex items-center gap-1.5" type="submit">
<span class="material-symbols-outlined text-[18px]">save</span>
<span>Simpan Alat</span>
</button>
</div>
</form>
</div>
<script>
(function () {
  var form = document.getElementById('form-alat');
  var bcs = <?= json_encode(array_column($basecamps, 'id')) ?>;
  function setVal(name, v) { var el = form.elements[name]; if (el) { el.value = v; } }
  window.openEditAlat = function (btn) {
    var d = JSON.parse(btn.getAttribute('data-alat'));
    form.reset();
    setVal('id', d.id); setVal('name', d.name); setVal('sku', d.sku); setVal('category_id', d.category_id);
    setVal('brand', d.brand); setVal('daily_rate', d.daily_rate); setVal('description', d.description || '');
    setVal('checklist', d.checklist || '');
    document.getElementById('alat-aktif').checked = !!d.is_active;
    bcs.forEach(function (bc) {
      var s = (d.stocks && d.stocks[bc]) || { total: 0, unavailable: 0 };
      setVal('stock[' + bc + '][total_units]', s.total);
      setVal('stock[' + bc + '][unavailable_units]', s.unavailable);
    });
    document.getElementById('modal-alat-judul').textContent = 'Ubah Data Alat';
    document.getElementById('modal-tambah-alat').classList.remove('hidden');
  };
  document.addEventListener('DOMContentLoaded', function () {
    var openAdd = window.openAddModal;
    window.openAddModal = function () {
      form.reset();
      form.elements['id'].value = '';
      document.getElementById('modal-alat-judul').textContent = 'Tambah Alat Baru';
      if (openAdd) { openAdd(); }
    };
  });
})();
</script>
<script>
  function switchMainTab(tabName) {
    const tabBtnAlat = document.getElementById('tab-btn-alat');
    const tabBtnKategori = document.getElementById('tab-btn-kategori');
    const viewAlat = document.getElementById('view-tab-alat');
    const viewKategori = document.getElementById('view-tab-kategori');
    const filterControlsAlat = document.getElementById('filter-controls-alat');

    if (tabName === 'alat') {
      tabBtnAlat.className = "inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-primary text-on-primary font-label-lg text-label-lg shadow-sm transition-all";
      tabBtnKategori.className = "inline-flex items-center gap-2 px-4 py-2 rounded-lg text-on-surface-variant hover:text-on-surface font-label-lg text-label-lg transition-colors";
      viewAlat.classList.remove('hidden');
      viewAlat.classList.add('flex');
      viewKategori.classList.add('hidden');
      viewKategori.classList.remove('flex');
      filterControlsAlat.style.display = 'flex';
    } else {
      tabBtnKategori.className = "inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-primary text-on-primary font-label-lg text-label-lg shadow-sm transition-all";
      tabBtnAlat.className = "inline-flex items-center gap-2 px-4 py-2 rounded-lg text-on-surface-variant hover:text-on-surface font-label-lg text-label-lg transition-colors";
      viewKategori.classList.remove('hidden');
      viewKategori.classList.add('flex');
      viewAlat.classList.add('hidden');
      viewAlat.classList.remove('flex');
      filterControlsAlat.style.display = 'none';
    }
  }

  function openAddModal() {
    const modal = document.getElementById('modal-tambah-alat');
    if (modal) {
      modal.classList.remove('hidden');
    }
  }

  function closeAddModal() {
    const modal = document.getElementById('modal-tambah-alat');
    if (modal) {
      modal.classList.add('hidden');
    }
  }
</script></div></main>
<?php require __DIR__ . '/../includes/layout_staff_bottom.php'; ?>
