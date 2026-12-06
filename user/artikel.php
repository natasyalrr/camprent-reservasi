<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/artikel_publik.php';

$artikel    = artikel_terbit();
$pageTitle  = 'Artikel';
$bodyClass  = 'bg-surface font-body-md text-body-md text-on-surface';
$activeNav  = 'beranda';
$back = 'index.php'; $heading = 'Artikel & Tips Pendakian';
require __DIR__ . '/../includes/layout_user_top.php';
?>
<header class="fixed top-0 w-full z-50 pt-safe bg-surface/95 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)]"><div class="h-16 px-margin flex items-center gap-space-sm"><a aria-label="Kembali" href="<?= e(url($back)) ?>" class="w-11 h-11 flex items-center justify-center rounded-full text-on-surface hover:bg-surface-container active:scale-95 transition-all"><span class="material-symbols-outlined text-[24px]">arrow_back</span></a><h1 class="font-headline-sm text-headline-sm text-on-surface font-bold tracking-tight truncate"><?= e($heading) ?></h1></div></header>
<main class="w-full pt-20 pb-24 px-margin min-h-screen">
<?php if (!$artikel): ?>
  <div class="text-center py-space-xl">
    <span class="material-symbols-outlined text-[48px] text-outline">article</span>
    <h2 class="font-headline-sm text-headline-sm mt-2">Belum ada artikel</h2>
    <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Artikel akan muncul di sini setelah dipublikasikan.</p>
  </div>
<?php else: ?>
  <div class="flex flex-col gap-space-sm max-w-2xl mx-auto">
  <?php foreach ($artikel as $a): ?>
    <a class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex items-start gap-space-md active:bg-surface-container transition-colors" href="<?= e(url('user/artikel-detail.php?slug=' . rawurlencode($a['slug']))) ?>">
      <div class="w-12 h-12 rounded-xl bg-secondary-container text-primary flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[24px]">article</span></div>
      <div class="flex-1 min-w-0">
        <div class="flex items-center gap-space-xs mb-1">
          <span class="bg-surface-container px-2 py-0.5 rounded text-[10px] font-label-sm font-bold text-secondary">Artikel</span>
          <span class="font-label-sm text-[11px] text-outline">• <?= (int) $a['menit'] ?> mnt baca</span>
        </div>
        <h4 class="font-label-lg text-label-lg font-bold text-on-surface leading-snug line-clamp-2"><?= e($a['title']) ?></h4>
        <?php if (!empty($a['excerpt'])): ?><p class="font-body-sm text-body-sm text-on-surface-variant mt-1 line-clamp-2"><?= e($a['excerpt']) ?></p><?php endif; ?>
        <p class="font-label-sm text-label-sm text-outline mt-1"><?= e(tanggal_id(strtotime((string) $a['tanggal']))) ?></p>
      </div>
    </a>
  <?php endforeach; ?>
  </div>
<?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/layout_user_bottom.php'; ?>
