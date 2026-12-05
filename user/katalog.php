<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$pageTitle = "Katalog Alat";
$bodyClass = "bg-surface font-body-md text-body-md text-on-surface flex flex-col min-h-screen";
$activeNav = 'katalog';
require __DIR__ . '/../includes/layout_user_top.php';
?>
<header class="fixed top-0 w-full z-50 pt-safe bg-surface/85 backdrop-blur-xl shadow-[0_1px_8px_rgba(31,61,43,0.05)]"><div class="h-16 px-margin flex items-center justify-between"><div class="flex items-center gap-space-sm"><div class="w-10 h-10 rounded-xl bg-primary-container text-on-primary flex items-center justify-center"><span class="material-symbols-outlined text-[22px]">camping</span></div><div class="flex flex-col"><span class="font-headline-sm text-headline-sm text-primary leading-tight font-bold tracking-tight">CampRent</span><span class="font-label-sm text-label-sm text-on-surface-variant font-medium">Rental Gear Outdoor</span></div></div><div class="flex items-center gap-space-sm"><button aria-label="Keranjang Belanja" class="relative w-11 h-11 flex items-center justify-center rounded-full text-on-surface hover:bg-surface-container active:scale-95 transition-transform"><span class="material-symbols-outlined text-[24px]">shopping_bag</span><span class="absolute top-1.5 right-1.5 min-w-[18px] h-[18px] px-1 bg-error text-on-error font-label-sm text-[10px] font-bold rounded-full flex items-center justify-center leading-none ring-2 ring-surface">2</span></button><div class="w-8 h-8 rounded-full bg-primary flex items-center justify-center ring-2 ring-surface-variant"><span class="material-symbols-outlined text-on-primary text-[18px]">person</span></div></div></div></header>
<main class="flex flex-col relative w-full pt-16 pb-24 bg-surface min-h-screen"><div class="flex flex-col w-full pb-8">
<!-- Search, Booking Dates & Sort Section -->
<section class="px-margin pt-space-md flex flex-col gap-space-sm">
<!-- Search Input -->
<div class="relative w-full">
<span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-on-surface-variant text-[20px]">search</span>
<input class="w-full h-11 pl-10 pr-10 rounded-xl bg-surface-container-lowest text-on-surface font-body-sm text-body-sm placeholder:text-outline focus:outline-none focus:bg-surface-container-low shadow-sm transition-all" placeholder="Cari alat hiking, tenda, nesting..." type="search"/>
<button aria-label="Filter tambahan" class="absolute right-2.5 top-1/2 -translate-y-1/2 w-7 h-7 flex items-center justify-center rounded-lg text-primary hover:bg-surface-container active:scale-95 transition-transform">
<span class="material-symbols-outlined text-[18px]">tune</span>
</button>
</div>
<!-- Date Range Picker Control -->
<button class="w-full flex items-center justify-between p-2.5 px-3.5 rounded-xl bg-surface-container text-left active:scale-[0.99] transition-transform">
<div class="flex items-center gap-2.5 min-w-0">
<div class="w-8 h-8 rounded-lg bg-surface-container-lowest text-primary flex items-center justify-center shadow-xs">
<span class="material-symbols-outlined text-[18px]">calendar_month</span>
</div>
<div class="flex flex-col min-w-0">
<span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider font-semibold">Jadwal Sewa</span>
<p class="font-label-md text-label-md text-on-surface truncate">
            25 Okt – 27 Okt 2025 <span class="text-primary font-bold">(2 Hari)</span>
</p>
</div>
</div>
<div class="flex items-center gap-1 text-on-surface-variant">
<span class="font-label-sm text-label-sm font-semibold">Ubah</span>
<span class="material-symbols-outlined text-[16px]">chevron_right</span>
</div>
</button>
<!-- Sort Dropdown Bar -->
<div class="flex items-center justify-between pt-0.5">
<span class="font-label-sm text-label-sm text-on-surface-variant">Ditemukan 42 gear siap petualang</span>
<div class="relative inline-flex items-center">
<label class="sr-only" for="sort-select">Urutkan</label>
<div class="flex items-center gap-1 px-2.5 py-1 rounded-full bg-surface-container-low text-on-surface font-label-md text-label-md">
<span class="material-symbols-outlined text-[15px] text-primary">swap_vert</span>
<select class="bg-transparent font-label-md text-label-md text-on-surface appearance-none pr-4 focus:outline-none cursor-pointer" id="sort-select">
<option value="terlaris">Terlaris</option>
<option value="termurah">Harga Terendah</option>
<option value="rating">Rating Tertinggi</option>
<option value="stok">Ketersediaan Terbanyak</option>
</select>
<span class="material-symbols-outlined text-[14px] text-on-surface-variant absolute right-2 pointer-events-none">expand_more</span>
</div>
</div>
</div>
</section>
<!-- Horizontally Scrollable Category Chips -->
<div class="w-full mt-space-md">
<div class="flex items-center gap-2 overflow-x-auto px-margin no-scrollbar py-1">
<button class="shrink-0 h-8 px-3.5 rounded-full bg-primary text-on-primary font-label-md text-label-md font-bold shadow-xs active:scale-95 transition-all flex items-center gap-1.5">
<span>Semua</span>
<span class="text-on-primary/80 font-normal text-[11px]">(42)</span>
</button>
<button class="shrink-0 h-8 px-3.5 rounded-full bg-surface-container text-on-surface-variant hover:text-primary font-label-md text-label-md active:scale-95 transition-all flex items-center gap-1.5">
<span>Tenda & Shelter</span>
<span class="text-outline font-normal text-[11px]">(14)</span>
</button>
<button class="shrink-0 h-8 px-3.5 rounded-full bg-surface-container text-on-surface-variant hover:text-primary font-label-md text-label-md active:scale-95 transition-all flex items-center gap-1.5">
<span>Carrier & Tas</span>
<span class="text-outline font-normal text-[11px]">(8)</span>
</button>
<button class="shrink-0 h-8 px-3.5 rounded-full bg-surface-container text-on-surface-variant hover:text-primary font-label-md text-label-md active:scale-95 transition-all flex items-center gap-1.5">
<span>Masak & Makan</span>
<span class="text-outline font-normal text-[11px]">(10)</span>
</button>
<button class="shrink-0 h-8 px-3.5 rounded-full bg-surface-container text-on-surface-variant hover:text-primary font-label-md text-label-md active:scale-95 transition-all flex items-center gap-1.5">
<span>Tidur & Matras</span>
<span class="text-outline font-normal text-[11px]">(6)</span>
</button>
<button class="shrink-0 h-8 px-3.5 rounded-full bg-surface-container text-on-surface-variant hover:text-primary font-label-md text-label-md active:scale-95 transition-all flex items-center gap-1.5">
<span>Penerangan & Lampu</span>
<span class="text-outline font-normal text-[11px]">(4)</span>
</button>
</div>
</div>
<!-- Two-Column Product Grid -->
<section class="px-margin mt-space-md grid grid-cols-2 gap-space-sm">
<!-- Card 1: Tenda Kap-4 Dome Pro -->
<div class="flex flex-col bg-surface-container-lowest rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-shadow">
<div class="relative w-full aspect-[4/3] bg-surface-container-high overflow-hidden">
<img class="w-full h-full object-cover" data-alt="Modern orange and grey dome camping tent pitched on a high misty mountain summit during an Indonesian sunrise with clear outdoor adventure editorial atmosphere" src="<?= asset('images/hero-camping.jpg') ?>"/>
<div class="absolute top-2 left-2 flex items-center gap-1 bg-surface-bright/95 backdrop-blur-sm px-2 py-0.5 rounded-full">
<span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
<span class="font-label-sm text-label-sm text-primary font-bold">Tersedia 5</span>
</div>
</div>
<div class="p-2.5 flex flex-col flex-1 justify-between gap-2">
<div class="flex flex-col gap-0.5">
<span class="font-label-sm text-label-sm text-outline uppercase font-semibold">Tenda & Shelter</span>
<h3 class="font-headline-sm text-body-md text-on-surface font-bold leading-snug line-clamp-1">Tenda Kap-4 Dome</h3>
<div class="flex items-center gap-1 mt-0.5">
<span class="material-symbols-outlined text-tertiary-fixed-dim text-[14px]" style="font-variation-settings: 'FILL' 1;">star</span>
<span class="font-label-sm text-label-sm font-bold text-on-surface">4.9</span>
<span class="font-label-sm text-label-sm text-outline">(128)</span>
</div>
<div class="mt-1 flex flex-col">
<span class="font-label-sm text-label-sm text-outline line-through leading-tight">Rp55.000</span>
<div class="flex items-baseline gap-1">
<span class="font-body-md text-body-md font-bold text-primary">Rp45.000</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">/hari</span>
</div>
</div>
</div>
<div class="grid grid-cols-5 gap-1.5 pt-1">
<button aria-label="Detail Tenda Kap-4" class="col-span-2 h-9 rounded-lg bg-surface-container text-on-surface hover:bg-surface-container-high font-label-md text-label-md font-semibold flex items-center justify-center active:scale-95 transition-transform">
            Detail
          </button>
<button aria-label="Tambah Tenda ke Keranjang" class="col-span-3 h-9 rounded-lg bg-primary text-on-primary hover:bg-on-primary-fixed-variant font-label-md text-label-md font-bold flex items-center justify-center gap-0.5 active:scale-95 transition-transform shadow-xs">
<span class="material-symbols-outlined text-[16px]">add</span>
<span>Sewa</span>
</button>
</div>
</div>
</div>
<!-- Card 2: Carrier Alpine 60L -->
<div class="flex flex-col bg-surface-container-lowest rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-shadow">
<div class="relative w-full aspect-[4/3] bg-surface-container-high overflow-hidden">
<img class="w-full h-full object-cover" data-alt="Forest green heavy duty 50L alpine trekking backpack standing on mossy pine forest ground with trekking poles attached, wilderness gear product shot" src="<?= asset('images/carrier-hiking.jpg') ?>"/>
<div class="absolute top-2 left-2 flex items-center gap-1 bg-surface-bright/95 backdrop-blur-sm px-2 py-0.5 rounded-full">
<span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
<span class="font-label-sm text-label-sm text-primary font-bold">Tersedia 8</span>
</div>
</div>
<div class="p-2.5 flex flex-col flex-1 justify-between gap-2">
<div class="flex flex-col gap-0.5">
<span class="font-label-sm text-label-sm text-outline uppercase font-semibold">Carrier</span>
<h3 class="font-headline-sm text-body-md text-on-surface font-bold leading-snug line-clamp-1">Carrier Alpine 60L</h3>
<div class="flex items-center gap-1 mt-0.5">
<span class="material-symbols-outlined text-tertiary-fixed-dim text-[14px]" style="font-variation-settings: 'FILL' 1;">star</span>
<span class="font-label-sm text-label-sm font-bold text-on-surface">4.8</span>
<span class="font-label-sm text-label-sm text-outline">(94)</span>
</div>
<div class="mt-1 flex flex-col">
<span class="font-label-sm text-label-sm opacity-0 leading-tight select-none">-</span>
<div class="flex items-baseline gap-1">
<span class="font-body-md text-body-md font-bold text-primary">Rp35.000</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">/hari</span>
</div>
</div>
</div>
<div class="grid grid-cols-5 gap-1.5 pt-1">
<button aria-label="Detail Carrier Alpine" class="col-span-2 h-9 rounded-lg bg-surface-container text-on-surface hover:bg-surface-container-high font-label-md text-label-md font-semibold flex items-center justify-center active:scale-95 transition-transform">
            Detail
          </button>
<button aria-label="Tambah Carrier ke Keranjang" class="col-span-3 h-9 rounded-lg bg-primary text-on-primary hover:bg-on-primary-fixed-variant font-label-md text-label-md font-bold flex items-center justify-center gap-0.5 active:scale-95 transition-transform shadow-xs">
<span class="material-symbols-outlined text-[16px]">add</span>
<span>Sewa</span>
</button>
</div>
</div>
</div>
<!-- Card 3: Kompor Ultralight Windproof -->
<div class="flex flex-col bg-surface-container-lowest rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-shadow">
<div class="relative w-full aspect-[4/3] bg-surface-container-high overflow-hidden">
<img class="w-full h-full object-cover" data-alt="Ultralight gas canister camp stove boiling water in titanium pot on a wooden picnic table with panoramic mountain backdrop and campfire aesthetic" src="<?= asset('images/kompor-portable.jpg') ?>"/>
<div class="absolute top-2 left-2 flex items-center gap-1 bg-surface-bright/95 backdrop-blur-sm px-2 py-0.5 rounded-full">
<span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
<span class="font-label-sm text-label-sm text-primary font-bold">Tersedia 12</span>
</div>
</div>
<div class="p-2.5 flex flex-col flex-1 justify-between gap-2">
<div class="flex flex-col gap-0.5">
<span class="font-label-sm text-label-sm text-outline uppercase font-semibold">Masak</span>
<h3 class="font-headline-sm text-body-md text-on-surface font-bold leading-snug line-clamp-1">Kompor Windproof</h3>
<div class="flex items-center gap-1 mt-0.5">
<span class="material-symbols-outlined text-tertiary-fixed-dim text-[14px]" style="font-variation-settings: 'FILL' 1;">star</span>
<span class="font-label-sm text-label-sm font-bold text-on-surface">4.9</span>
<span class="font-label-sm text-label-sm text-outline">(210)</span>
</div>
<div class="mt-1 flex flex-col">
<span class="font-label-sm text-label-sm text-outline line-through leading-tight">Rp20.000</span>
<div class="flex items-baseline gap-1">
<span class="font-body-md text-body-md font-bold text-primary">Rp15.000</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">/hari</span>
</div>
</div>
</div>
<div class="grid grid-cols-5 gap-1.5 pt-1">
<button aria-label="Detail Kompor Ultralight" class="col-span-2 h-9 rounded-lg bg-surface-container text-on-surface hover:bg-surface-container-high font-label-md text-label-md font-semibold flex items-center justify-center active:scale-95 transition-transform">
            Detail
          </button>
<button aria-label="Tambah Kompor ke Keranjang" class="col-span-3 h-9 rounded-lg bg-primary text-on-primary hover:bg-on-primary-fixed-variant font-label-md text-label-md font-bold flex items-center justify-center gap-0.5 active:scale-95 transition-transform shadow-xs">
<span class="material-symbols-outlined text-[16px]">add</span>
<span>Sewa</span>
</button>
</div>
</div>
</div>
<!-- Card 4: Headlamp LED 450 Lumens -->
<div class="flex flex-col bg-surface-container-lowest rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-shadow">
<div class="relative w-full aspect-[4/3] bg-surface-container-high overflow-hidden">
<img class="w-full h-full object-cover" data-alt="Rugged military green outdoor headlamp flashlight resting on a wet rock in forest mist, high endurance hiking gear close up detail" src="<?= asset('images/headlamp.jpg') ?>"/>
<div class="absolute top-2 left-2 flex items-center gap-1 bg-surface-bright/95 backdrop-blur-sm px-2 py-0.5 rounded-full">
<span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
<span class="font-label-sm text-label-sm text-primary font-bold">Tersedia 6</span>
</div>
</div>
<div class="p-2.5 flex flex-col flex-1 justify-between gap-2">
<div class="flex flex-col gap-0.5">
<span class="font-label-sm text-label-sm text-outline uppercase font-semibold">Penerangan</span>
<h3 class="font-headline-sm text-body-md text-on-surface font-bold leading-snug line-clamp-1">Headlamp LED 450L</h3>
<div class="flex items-center gap-1 mt-0.5">
<span class="material-symbols-outlined text-tertiary-fixed-dim text-[14px]" style="font-variation-settings: 'FILL' 1;">star</span>
<span class="font-label-sm text-label-sm font-bold text-on-surface">4.7</span>
<span class="font-label-sm text-label-sm text-outline">(75)</span>
</div>
<div class="mt-1 flex flex-col">
<span class="font-label-sm text-label-sm opacity-0 leading-tight select-none">-</span>
<div class="flex items-baseline gap-1">
<span class="font-body-md text-body-md font-bold text-primary">Rp10.000</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">/hari</span>
</div>
</div>
</div>
<div class="grid grid-cols-5 gap-1.5 pt-1">
<button aria-label="Detail Headlamp" class="col-span-2 h-9 rounded-lg bg-surface-container text-on-surface hover:bg-surface-container-high font-label-md text-label-md font-semibold flex items-center justify-center active:scale-95 transition-transform">
            Detail
          </button>
<button aria-label="Tambah Headlamp ke Keranjang" class="col-span-3 h-9 rounded-lg bg-primary text-on-primary hover:bg-on-primary-fixed-variant font-label-md text-label-md font-bold flex items-center justify-center gap-0.5 active:scale-95 transition-transform shadow-xs">
<span class="material-symbols-outlined text-[16px]">add</span>
<span>Sewa</span>
</button>
</div>
</div>
</div>
<!-- Card 5: Flysheet Shelter 4x6 Meter Waterproof -->
<div class="flex flex-col bg-surface-container-lowest rounded-2xl overflow-hidden shadow-sm opacity-90">
<div class="relative w-full aspect-[4/3] bg-surface-container-high overflow-hidden">
<img alt="Outdoor hikers setting up a camping tent and flysheet shelter on a scenic mountain slope" class="w-full h-full object-cover grayscale-[35%]" src="<?= asset('images/hero-camping.jpg') ?>"/>
<div class="absolute top-2 left-2 flex items-center gap-1 bg-error-container text-on-error-container px-2 py-0.5 rounded-full">
<span class="w-1.5 h-1.5 rounded-full bg-error"></span>
<span class="font-label-sm text-label-sm font-bold">Habis</span>
</div>
</div>
<div class="p-2.5 flex flex-col flex-1 justify-between gap-2">
<div class="flex flex-col gap-0.5">
<span class="font-label-sm text-label-sm text-outline uppercase font-semibold">Tenda & Shelter</span>
<h3 class="font-headline-sm text-body-md text-on-surface font-bold leading-snug line-clamp-1">Flysheet Shelter 4x6m</h3>
<div class="flex items-center gap-1 mt-0.5">
<span class="material-symbols-outlined text-tertiary-fixed-dim text-[14px]" style="font-variation-settings: 'FILL' 1;">star</span>
<span class="font-label-sm text-label-sm font-bold text-on-surface">4.8</span>
<span class="font-label-sm text-label-sm text-outline">(82)</span>
</div>
<div class="mt-1 flex flex-col">
<span class="font-label-sm text-label-sm opacity-0 leading-tight select-none">-</span>
<div class="flex items-baseline gap-1">
<span class="font-body-md text-body-md font-bold text-outline">Rp25.000</span>
<span class="font-label-sm text-label-sm text-outline-variant">/hari</span>
</div>
</div>
</div>
<div class="grid grid-cols-5 gap-1.5 pt-1">
<button aria-label="Detail Flysheet" class="col-span-2 h-9 rounded-lg bg-surface-container text-on-surface hover:bg-surface-container-high font-label-md text-label-md font-semibold flex items-center justify-center active:scale-95 transition-transform">
            Detail
          </button>
<button class="col-span-3 h-9 rounded-lg bg-surface-container text-outline font-label-md text-label-md font-semibold flex items-center justify-center cursor-not-allowed" disabled="">
            Habis
          </button>
</div>
</div>
</div>
<!-- Card 6: Kursi Lipat Ultralight Nature -->
<div class="flex flex-col bg-surface-container-lowest rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition-shadow">
<div class="relative w-full aspect-[4/3] bg-surface-container-high overflow-hidden">
<img alt="Compact lightweight outdoor camping folding chair set up by a peaceful mountain lake" class="w-full h-full object-cover" src="<?= asset('images/kursi-lipat.jpg') ?>"/>
<div class="absolute top-2 left-2 flex items-center gap-1 bg-surface-bright/95 backdrop-blur-sm px-2 py-0.5 rounded-full">
<span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
<span class="font-label-sm text-label-sm text-primary font-bold">Tersedia 3</span>
</div>
</div>
<div class="p-2.5 flex flex-col flex-1 justify-between gap-2">
<div class="flex flex-col gap-0.5">
<span class="font-label-sm text-label-sm text-outline uppercase font-semibold">Furnitur</span>
<h3 class="font-headline-sm text-body-md text-on-surface font-bold leading-snug line-clamp-1">Kursi Ultralight</h3>
<div class="flex items-center gap-1 mt-0.5">
<span class="material-symbols-outlined text-tertiary-fixed-dim text-[14px]" style="font-variation-settings: 'FILL' 1;">star</span>
<span class="font-label-sm text-label-sm font-bold text-on-surface">4.9</span>
<span class="font-label-sm text-label-sm text-outline">(50)</span>
</div>
<div class="mt-1 flex flex-col">
<span class="font-label-sm text-label-sm opacity-0 leading-tight select-none">-</span>
<div class="flex items-baseline gap-1">
<span class="font-body-md text-body-md font-bold text-primary">Rp12.000</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">/hari</span>
</div>
</div>
</div>
<div class="grid grid-cols-5 gap-1.5 pt-1">
<button aria-label="Detail Kursi Lipat" class="col-span-2 h-9 rounded-lg bg-surface-container text-on-surface hover:bg-surface-container-high font-label-md text-label-md font-semibold flex items-center justify-center active:scale-95 transition-transform">
            Detail
          </button>
<button aria-label="Tambah Kursi Lipat ke Keranjang" class="col-span-3 h-9 rounded-lg bg-primary text-on-primary hover:bg-on-primary-fixed-variant font-label-md text-label-md font-bold flex items-center justify-center gap-0.5 active:scale-95 transition-transform shadow-xs">
<span class="material-symbols-outlined text-[16px]">add</span>
<span>Sewa</span>
</button>
</div>
</div>
</div>
</section>
<!-- Pagination & Inventory Status -->
<section class="px-margin mt-space-lg flex flex-col items-center gap-3">
<!-- Progress Pill -->
<div class="w-full max-w-[260px] flex flex-col items-center gap-1.5">
<div class="w-full h-1.5 bg-surface-container rounded-full overflow-hidden">
<div class="h-full bg-primary rounded-full transition-all duration-300" style="width: 14.3%;"></div>
</div>
<p class="font-label-sm text-label-sm text-on-surface-variant text-center">
        Menampilkan <strong class="text-on-surface">6</strong> dari <strong class="text-on-surface">42</strong> peralatan tersedia
      </p>
</div>
<!-- Load More Button -->
<button class="w-full h-12 rounded-xl bg-surface-container-lowest text-primary font-label-lg text-label-lg font-bold shadow-xs hover:bg-surface-container active:scale-[0.98] transition-all flex items-center justify-center gap-2">
<span>Muat Lebih Banyak Gear</span>
<span class="material-symbols-outlined text-[18px]">expand_circle_down</span>
</button>
</section>
<!-- Delight Micro-Tip Banner -->
<aside class="mx-margin mt-space-md p-3.5 rounded-2xl bg-secondary-container/40 flex items-start gap-3">
<div class="w-8 h-8 rounded-xl bg-secondary-container text-on-secondary-container flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[20px]">verified</span>
</div>
<div class="flex flex-col min-w-0">
<h4 class="font-label-md text-label-md font-bold text-on-secondary-container">Pembersihan Standar Pro</h4>
<p class="font-body-sm text-body-sm text-on-secondary-container/90 leading-tight mt-0.5">
        Semua tenda & alat masak dicuci desinfektan dan dicek kelengkapannya sebelum diserahkan.
      </p>
</div>
</aside>
</div>
<script>
  // Dynamic Category Chip Click Delight
  document.querySelectorAll('div > button.shrink-0').forEach(chip => {
    chip.addEventListener('click', function() {
      document.querySelectorAll('div > button.shrink-0').forEach(c => {
        c.className = 'shrink-0 h-8 px-3.5 rounded-full bg-surface-container text-on-surface-variant hover:text-primary font-label-md text-label-md active:scale-95 transition-all flex items-center gap-1.5';
        const counter = c.querySelector('span:last-child');
        if (counter) counter.className = 'text-outline font-normal text-[11px]';
      });
      this.className = 'shrink-0 h-8 px-3.5 rounded-full bg-primary text-on-primary font-label-md text-label-md font-bold shadow-xs active:scale-95 transition-all flex items-center gap-1.5';
      const activeCounter = this.querySelector('span:last-child');
      if (activeCounter) activeCounter.className = 'text-on-primary/80 font-normal text-[11px]';
    });
  });

  // Cart addition feedback toast micro-interaction
  document.querySelectorAll('button:has(.material-symbols-outlined)').forEach(btn => {
    if (btn.innerText.includes('Sewa')) {
      btn.addEventListener('click', function(e) {
        e.stopPropagation();
        const originalText = this.innerHTML;
        this.innerHTML = '<span class="material-symbols-outlined text-[16px]">check</span><span>Ditambah</span>';
        this.classList.remove('bg-primary');
        this.classList.add('bg-primary-container');
        setTimeout(() => {
          this.innerHTML = originalText;
          this.classList.add('bg-primary');
          this.classList.remove('bg-primary-container');
        }, 1200);
      });
    }
  });
</script></main>
<?php require __DIR__ . '/../includes/layout_user_bottom.php'; ?>
