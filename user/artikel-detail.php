<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$slug = (string) ($_GET['slug'] ?? '');
$found = null;
foreach (require __DIR__ . '/../includes/artikel_dummy.php' as $a) { if ($a['slug'] === $slug) { $found = $a; break; } }
if (!$found) { http_response_code(404); }
$pageTitle = $found['title'] ?? 'Artikel tidak ditemukan';
$bodyClass = 'bg-surface font-body-md text-body-md text-on-surface';
$activeNav = 'beranda';
$back = 'user/artikel.php'; $heading = 'Artikel';
require __DIR__ . '/../includes/layout_user_top.php';
?>
<header class="fixed top-0 w-full z-50 pt-safe bg-surface/95 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)]"><div class="h-16 px-margin flex items-center gap-space-sm"><a aria-label="Kembali" href="<?= e(url($back)) ?>" class="w-11 h-11 flex items-center justify-center rounded-full text-on-surface hover:bg-surface-container active:scale-95 transition-all"><span class="material-symbols-outlined text-[24px]">arrow_back</span></a><h1 class="font-headline-sm text-headline-sm text-on-surface font-bold tracking-tight truncate"><?= e($heading) ?></h1></div></header>
<main class="w-full pt-20 pb-24 px-margin min-h-screen">
<?php if (!$found): ?>
  <div class="text-center py-space-xl"><h2 class="font-headline-sm text-headline-sm mb-2">Artikel tidak ditemukan</h2><a class="text-primary font-bold" href="<?= e(url('user/artikel.php')) ?>">Lihat semua artikel</a></div>
<?php else: ?>
  <article class="max-w-2xl mx-auto">
    <span class="bg-surface-container px-2 py-0.5 rounded text-[10px] font-label-sm font-bold text-secondary"><?= e($found['label']) ?></span>
    <h2 class="font-headline-md text-headline-md font-bold text-on-surface mt-2"><?= e($found['title']) ?></h2>
    <p class="font-label-sm text-label-sm text-outline mt-1"><?= e(tanggal_id(strtotime($found['tanggal']))) ?> • <?= (int) $found['menit'] ?> mnt baca</p>
    <div class="mt-space-md flex flex-col gap-space-sm font-body-md text-body-md text-on-surface">
      <?php foreach (explode("\n\n", $found['content']) as $p): ?><p><?= nl2br(e($p)) ?></p><?php endforeach; ?>
    </div>
  </article>
<?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/layout_user_bottom.php'; ?>
