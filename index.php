<?php
require_once __DIR__ . '/includes/user_flow.php';
require_once __DIR__ . '/includes/artikel_publik.php';
$equipment = $packages = $branches = $articles = [];
$loadError = false;
try {
    $equipment = array_slice(catalog_equipment(),0,6);
    $packages = catalog_packages();
    $branches = catalog_basecamps();
    $articles = artikel_terbit(3);
} catch (Throwable $e) { error_log($e->getMessage()); $loadError = true; }
$pageTitle = 'Beranda'; $activeNav = 'beranda';
$bodyClass = 'bg-surface font-body-md text-on-surface min-h-screen';
require __DIR__ . '/includes/layout_user_top.php'; uf_header('Beranda');
?>
<main class="pt-16 pb-24 max-w-7xl mx-auto space-y-4">
<!-- Hero Section -->
<section class="relative w-full px-margin pt-space-md pb-space-lg">
<div class="relative w-full rounded-2xl overflow-hidden shadow-lg bg-surface-container-highest">
<div class="relative w-full h-[340px] bg-cover bg-center" style="background-image: url('<?= asset('images/hero-camping.jpg') ?>')">
<div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/55 to-transparent"></div>
<div class="absolute inset-x-0 bottom-0 p-space-md flex flex-col justify-end text-white">
<div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/90 text-[#1f3d2b] mb-space-sm w-fit backdrop-blur-md">
<span class="material-symbols-outlined text-[14px]">verified</span>
<span class="font-label-sm text-label-sm uppercase tracking-wider font-bold">Rental Gear Outdoor</span>
</div>
<h1 class="font-headline-lg-mobile text-headline-lg-mobile font-semibold leading-tight text-white mb-space-xs drop-shadow-sm">
            Berangkat ringan, pulang puas.
          </h1>
<p class="font-body-sm text-body-sm text-white/90 line-clamp-2 mb-space-md opacity-95">
            Gear premium siap di basecamp.
          </p>
<div class="flex items-center gap-space-sm">
<a class="flex-1 bg-primary text-on-primary py-3 px-space-md rounded-xl font-label-lg text-label-lg font-bold flex items-center justify-center gap-1.5 active:scale-95 transition-transform shadow-md" href="<?= e(url('user/katalog.php')) ?>">
<span class="material-symbols-outlined text-[18px]">travel_explore</span>
<span>Lihat katalog</span>
</a>
<a class="px-space-md py-3 rounded-xl bg-white/20 backdrop-blur-md text-white font-label-lg text-label-lg font-semibold active:scale-95 transition-transform flex items-center justify-center" href="<?= e(url('user/kartu-pengambilan.php')) ?>">
              Cek booking
            </a>
</div>
</div>
</div>
</div>
<form class="relative -mt-4 mx-2 bg-surface-container-lowest rounded-xl shadow-lg p-2 flex gap-2" action="<?= e(url('user/katalog.php')) ?>" method="get">
<input class="flex-1 min-w-0 bg-surface-container-low rounded-lg px-3 py-2" name="q" type="search" placeholder="Cari tenda, carrier, kompor..." aria-label="Cari alat"><button class="rounded-lg bg-primary text-on-primary px-4 py-2 font-bold">Cari</button></form></section>
<?php if ($loadError): ?><div class="px-margin"><?php uf_notice('Sebagian data katalog belum dapat dimuat. Silakan coba lagi.'); ?></div><?php endif; ?>
<!-- 4 Pos Menuju Puncak -->
<section class="w-full px-margin py-space-md">
<div class="flex items-center justify-between mb-space-sm">
<div class="flex flex-col">
<h2 class="font-headline-sm text-headline-sm font-semibold text-on-surface">4 Langkah Reservasi Mudah</h2>
</div>
</div>
<!-- Horizontal Stepper Scrollable Track -->
<div class="flex gap-space-sm overflow-x-auto pb-space-xs pt-1 scrollbar-none snap-x">
<!-- Step 1 -->
<div class="min-w-[190px] bg-surface-container-lowest rounded-xl p-space-md snap-start flex flex-col justify-between shadow-sm">
<div>
<div class="w-8 h-8 rounded-full bg-secondary-container text-primary flex items-center justify-center font-bold font-label-md text-label-md mb-space-sm">
            1
          </div>
<h3 class="font-label-lg text-label-lg font-bold text-on-surface mb-0.5">Pilih Gear</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant leading-snug">Tentukan alat dan tanggal.</p>
</div>
<span class="material-symbols-outlined text-outline-variant text-[20px] self-end mt-space-sm">backpack</span>
</div>
<!-- Step 2 -->
<div class="min-w-[190px] bg-surface-container-lowest rounded-xl p-space-md snap-start flex flex-col justify-between shadow-sm">
<div>
<div class="w-8 h-8 rounded-full bg-secondary-container text-primary flex items-center justify-center font-bold font-label-md text-label-md mb-space-sm">
            2
          </div>
<h3 class="font-label-lg text-label-lg font-bold text-on-surface mb-0.5">Booking Online</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant leading-snug">Kirim, tunggu konfirmasi.</p>
</div>
<span class="material-symbols-outlined text-outline-variant text-[20px] self-end mt-space-sm">touch_app</span>
</div>
<!-- Step 3 -->
<div class="min-w-[190px] bg-surface-container-lowest rounded-xl p-space-md snap-start flex flex-col justify-between shadow-sm">
<div>
<div class="w-8 h-8 rounded-full bg-secondary-container text-primary flex items-center justify-center font-bold font-label-md text-label-md mb-space-sm">
            3
          </div>
<h3 class="font-label-lg text-label-lg font-bold text-on-surface mb-0.5">Ambil di Basecamp</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant leading-snug">Tunjukkan Kode Serah Terima.</p>
</div>
<span class="material-symbols-outlined text-outline-variant text-[20px] self-end mt-space-sm">location_on</span>
</div>
<!-- Step 4 -->
<div class="min-w-[190px] bg-surface-container-lowest rounded-xl p-space-md snap-start flex flex-col justify-between shadow-sm">
<div>
<div class="w-8 h-8 rounded-full bg-secondary-container text-primary flex items-center justify-center font-bold font-label-md text-label-md mb-space-sm">
            4
          </div>
<h3 class="font-label-lg text-label-lg font-bold text-on-surface mb-0.5">Naik Gunung Santai</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant leading-snug">Nikmati, lalu kembalikan.</p>
</div>
<span class="material-symbols-outlined text-outline-variant text-[20px] self-end mt-space-sm">terrain</span>
</div>
</div>
</section>
<?php foreach (['package'=>['Paket Sewa Hemat',$packages], 'equipment'=>['Perlengkapan Camping',$equipment]] as $type=>[$label,$products]): ?>
<section class="px-margin py-space-md space-y-3">
<div class="flex justify-between items-center"><h2 class="font-headline-sm text-headline-sm text-primary font-bold"><?= e($label) ?></h2><a class="font-bold text-primary" href="<?= e(uf_url('user/katalog.php',['type'=>$type])) ?>">Lihat semua →</a></div>
<?php if (!$products): ?><p class="bg-surface-container-lowest rounded-xl p-4">Belum ada produk aktif.</p><?php endif; ?>
<div class="grid grid-cols-2 lg:grid-cols-3 gap-3">
<?php foreach ($products as $product): $link = uf_url('user/detail-alat.php',['type'=>$type,'id'=>$product['id']]); ?>
<article class="bg-surface-container-lowest rounded-2xl overflow-hidden shadow-sm flex flex-col"><a href="<?= e($link) ?>"><img class="w-full aspect-[4/3] object-cover" src="<?= e(uf_image($product['image_path'])) ?>" alt="<?= e($product['name']) ?>"></a><div class="p-3 space-y-2 flex flex-col flex-1"><h3 class="font-bold text-primary"><?= e($product['name']) ?></h3><p class="text-sm text-on-surface-variant"><?= e($product['category_name'] ?? $product['capacity_label'] ?? '') ?></p><p class="font-bold"><?= rupiah((float)$product['daily_rate']) ?>/hari</p><a class="mt-auto rounded-lg bg-primary text-on-primary py-2 text-center font-semibold" href="<?= e($link) ?>">Detail &amp; Sewa</a></div></article>
<?php endforeach; ?></div></section><?php endforeach; ?>
<section class="px-margin"><div class="bg-surface-container-high rounded-2xl p-4 space-y-2"><h2 class="font-headline-sm font-bold text-primary">Ketentuan Sewa &amp; Jaminan</h2><p>Periksa ketersediaan alat, basecamp dan jadwal sebelum memesan. Staff memeriksa kelengkapan alat saat pengambilan dan pengembalian. Ketentuan jaminan, deposit, atau kompensasi dikonfirmasi oleh petugas.</p><p class="font-semibold">CampRent adalah proyek demonstrasi UAS</p></div></section>
<section class="px-margin py-space-md space-y-3"><div class="flex justify-between items-center"><h2 class="font-headline-sm text-primary font-bold">Artikel &amp; Tips Pendakian</h2><a class="font-bold text-primary" href="<?= e(url('user/artikel.php')) ?>">Semua artikel →</a></div>
<?php if (!$articles): ?><p>Belum ada artikel terbit.</p><?php endif; ?>
<?php foreach ($articles as $article): ?><a class="block bg-surface-container-lowest p-4 rounded-xl shadow-sm" href="<?= e(uf_url('user/artikel-detail.php',['slug'=>$article['slug']])) ?>"><h3 class="font-bold text-primary"><?= e($article['title']) ?></h3><p class="text-sm"><?= e($article['excerpt'] ?? '') ?></p><p class="text-xs text-on-surface-variant"><?= (int)$article['menit'] ?> menit baca</p></a><?php endforeach; ?></section>
<section class="px-margin py-space-md space-y-3"><h2 class="font-headline-sm font-bold text-primary">Pos Basecamp</h2><div class="grid sm:grid-cols-2 gap-3"><?php foreach ($branches as $branch): ?><article class="rounded-xl bg-surface-container-lowest p-4 shadow-sm space-y-1"><h3 class="font-bold text-primary"><?= e($branch['city'].' — '.$branch['branch_name']) ?></h3><p class="text-sm"><?= e($branch['address']) ?></p><p class="text-sm"><?= e($branch['opening_hours']) ?></p><a class="inline-block text-primary font-semibold" href="<?= e(uf_url('user/katalog.php',['basecamp_id'=>$branch['id']])) ?>">Lihat katalog basecamp →</a></article><?php endforeach; ?></div><p class="text-xs text-on-surface-variant">Lokasi dan informasi basecamp merupakan data demonstrasi.</p></section>
</main><script>
/* Beranda: tiap bagian jadi "pos" yang saling menumpuk saat di-scroll */
(function () {
  var main = document.querySelector('main');
  if (!main || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var pos = Array.prototype.filter.call(main.children, function (el) { return el.tagName === 'SECTION'; });
  /* bagian kecil (mis. kotak cari) digabung ke pos sebelumnya supaya tidak mengintip */
  pos = pos.filter(function (el, i) {
    if (i && el.offsetHeight < 180) { var p = el.previousElementSibling; if (p) { p.appendChild(el); return false; } }
    return true;
  });
  if (pos.length < 2) return;
  var label = document.createElement('div'), last = window.scrollY, man = document.getElementById('climber');
  label.id = 'pos-label'; label.setAttribute('aria-hidden', 'true');
  document.body.appendChild(label);
  pos.forEach(function (el, i) { el.classList.add('pos'); el.style.zIndex = i + 1; });
  function layout() {
    /* bagian yang tinggi baru menempel setelah seluruh isinya terlihat */
    pos.forEach(function (el) { el.style.minHeight = (window.innerHeight - 128) + 'px'; el.style.top = Math.min(64, window.innerHeight - el.offsetHeight - 64) + 'px'; });
  }
  function move() {
    var now = 0;
    pos.forEach(function (el, i) { if (el.getBoundingClientRect().top < window.innerHeight * 0.6) { now = i; el.classList.add('sampai'); } });
    label.textContent = now === pos.length - 1 ? 'Puncak' : 'Pos ' + (now + 1);
    if (man && window.scrollY !== last) man.style.transform = 'rotate(' + (window.scrollY > last ? -10 : 10) + 'deg)';
    last = window.scrollY;
  }
  window.addEventListener('scroll', move, { passive: true });
  window.addEventListener('resize', function () { layout(); move(); });
  window.addEventListener('load', function () { layout(); move(); });
  if (window.ResizeObserver) new ResizeObserver(layout).observe(main);
  layout(); move();
})();
</script>
<?php require __DIR__ . '/includes/layout_user_bottom.php'; ?>