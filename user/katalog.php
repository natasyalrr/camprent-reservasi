<?php
require_once __DIR__ . '/../includes/user_flow.php';
$categories = catalog_categories();
$basecamps = catalog_basecamps();
$s = uf_schedule($_GET, $basecamps);
$q = uf_input($_GET, 'q');
$type = uf_input($_GET, 'type') === 'package' ? 'package' : 'equipment';
$category = filter_var(uf_input($_GET, 'category'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) ?: null;
$sort = uf_input($_GET, 'sort', 'name');
$products = $type === 'package' ? catalog_packages($q) : catalog_equipment($category, $q);
$context = null; $error = '';
try { $context = uf_context($s); $_SESSION['user_schedule'] = $s; } catch (DomainException $ex) { $error = $ex->getMessage(); }
foreach ($products as &$p) {
    $stockProduct = $type === 'package' ? catalog_package_detail($p['id']) : $p;
    $p['stock'] = $context ? ($stockProduct ? uf_stock($type, $stockProduct, $context) : 0) : null;
} unset($p);
if ($sort === 'price') usort($products, fn($a,$b)=> (float)$a['daily_rate'] <=> (float)$b['daily_rate']);
if ($sort === 'stock' && $context) usort($products, fn($a,$b)=> $b['stock'] <=> $a['stock']);
$params = $s + ['q'=>$q,'type'=>$type,'sort'=>$sort];
$pageTitle = 'Katalog Alat'; $activeNav = 'katalog'; $bodyClass = 'bg-surface font-body-md text-on-surface min-h-screen';
require __DIR__ . '/../includes/layout_user_top.php'; uf_header('Katalog Alat'); ?>
<main class="pt-20 pb-24 px-margin space-y-4 max-w-7xl mx-auto">
<form method="get" action="<?= e(url('user/katalog.php')) ?>" class="bg-surface-container-lowest rounded-xl p-4 shadow-sm space-y-3">
<input type="hidden" name="type" value="<?= e($type) ?>"><input type="hidden" name="category" value="<?= e((string)$category) ?>">
<label class="block text-sm font-semibold">Cari alat atau paket<input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari alat hiking, tenda, nesting..." class="block w-full rounded-xl p-3 mt-1 bg-surface-container-low"></label>
<p class="font-semibold text-primary">Jadwal Sewa<?= $context ? ' · '.(int)$context['total_days'].' hari' : '' ?></p>
<?php uf_schedule_fields($s, $basecamps); ?>
<div class="flex flex-wrap items-end gap-3"><label class="text-sm font-semibold">Urutkan<select name="sort" class="block rounded-lg p-2.5 bg-surface-container-low"><option value="name">Nama</option><option value="price" <?= $sort === 'price' ? 'selected' : '' ?>>Harga terendah</option><option value="stock" <?= $sort === 'stock' ? 'selected' : '' ?>>Stok terbanyak</option></select></label><button class="rounded-xl bg-primary text-on-primary px-5 py-3 font-bold">Terapkan filter</button></div></form>
<?php if ($error) uf_notice($error); ?>
<div class="flex gap-2 flex-wrap"><?php foreach (['equipment'=>'Alat Satuan','package'=>'Paket Camping'] as $k=>$label): ?><a class="rounded-full px-4 py-2 font-semibold <?= $type === $k ? 'bg-primary text-on-primary' : 'bg-surface-container' ?>" href="<?= e(uf_url('user/katalog.php', array_replace($params,['type'=>$k]))) ?>"><?= e($label) ?></a><?php endforeach; ?></div>
<?php if ($type === 'equipment'): ?><div class="flex flex-wrap gap-2"><?php foreach (array_merge([['id'=>null,'name'=>'Semua']],$categories) as $c): ?><a class="rounded-full px-3.5 py-2 text-sm <?= (int)$category === (int)$c['id'] ? 'bg-primary text-on-primary' : 'bg-surface-container text-on-surface-variant' ?>" href="<?= e(uf_url('user/katalog.php', $params + ['category'=>$c['id'] ?? ''])) ?>"><?= e($c['name']) ?></a><?php endforeach; ?></div><?php endif; ?>
<p class="text-sm text-on-surface-variant">Ditemukan <?= count($products) ?> <?= $type === 'package' ? 'paket' : 'alat' ?>.</p>
<?php if (!$products): ?><p class="bg-surface-container-lowest rounded-xl p-6">Tidak ada hasil. Coba kata kunci atau kategori lain.</p><?php endif; ?>
<section class="grid grid-cols-2 lg:grid-cols-3 gap-space-sm">
<?php foreach ($products as $p): $detail = uf_url('user/detail-alat.php', $s+['type'=>$type,'id'=>$p['id']]); ?>
<article class="flex flex-col bg-surface-container-lowest rounded-2xl overflow-hidden shadow-sm"><a href="<?= e($detail) ?>" class="relative block aspect-[4/3] bg-surface-container-high"><img class="w-full h-full object-cover" src="<?= e(uf_image($p['image_path'])) ?>" alt="<?= e($p['name']) ?>"><span class="absolute top-2 left-2 rounded-full bg-surface-bright px-2 py-1 text-xs font-bold <?= ($p['stock'] ?? 0)>0?'text-primary':'text-error' ?>"><?= $p['stock'] === null ? 'Pilih jadwal' : ($p['stock'] > 0 ? 'Tersedia '.(int)$p['stock'] : 'Habis') ?></span></a><div class="p-3 flex flex-col gap-2 flex-1"><span class="text-xs text-outline uppercase"><?= e($p['category_name'] ?? 'Paket camping') ?></span><h2 class="font-headline-sm text-primary font-bold"><?= e($p['name']) ?></h2><p class="font-bold text-primary"><?= rupiah((float)$p['daily_rate']) ?> <span class="text-xs font-normal">/hari</span></p><a href="<?= e($detail) ?>" class="mt-auto rounded-xl bg-primary text-on-primary text-center py-2 font-semibold">Detail &amp; Sewa</a></div></article>
<?php endforeach; ?></section></main><?php require __DIR__ . '/../includes/layout_user_bottom.php'; ?>
