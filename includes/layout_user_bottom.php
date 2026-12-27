<?php
/** Penutup layout User: bottom navigation (jika $activeNav diisi) + penutup HTML. */
$navItems = [
    'beranda' => ['index.php', 'home', 'Beranda'],
    'katalog' => ['user/katalog.php', 'explore', 'Katalog'],
    'riwayat' => ['user/riwayat.php', 'receipt_long', 'Riwayat'],
    'profil'  => ['user/profil.php', 'person', 'Profil'],
];
$navMe = function_exists('current_user') ? current_user() : null;
if ($navMe && $navMe['role'] !== 'user') {
    // Admin/Staff tidak punya halaman Riwayat/Profil User; arahkan ke dashboard.
    unset($navItems['riwayat'], $navItems['profil']);
    $navItems['dashboard'] = [role_home($navMe['role']), 'space_dashboard', 'Dashboard'];
}
if (!empty($activeNav)): ?>
<nav class="fixed bottom-0 w-full z-50 pb-safe bg-surface/90 backdrop-blur-xl shadow-[0_-2px_12px_rgba(31,61,43,0.06)]" aria-label="Navigasi utama">
  <div class="flex justify-around items-center h-16 px-space-xs">
    <?php foreach ($navItems as $key => [$href, $icon, $label]):
        $active = ($key === $activeNav); ?>
    <a class="flex flex-col items-center justify-center min-w-[64px] h-11 transition-colors <?= $active ? 'text-primary font-bold' : 'text-on-surface-variant hover:text-primary' ?>"
       href="<?= e(url($href)) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
      <span class="material-symbols-outlined text-[24px]"><?= $icon ?></span>
      <span class="font-label-sm text-label-sm mt-0.5"><?= $label ?></span>
    </a>
    <?php endforeach; ?>
  </div>
</nav>
<?php endif; ?>
</body>
</html>
