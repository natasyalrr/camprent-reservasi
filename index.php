<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = "Beranda";
$bodyClass = "bg-surface font-body-md text-body-md text-on-surface flex flex-col min-h-screen";
$activeNav = 'beranda';
require __DIR__ . '/includes/layout_user_top.php';
?>
<header class="fixed top-0 w-full z-50 pt-safe bg-surface/85 backdrop-blur-xl shadow-[0_1px_8px_rgba(31,61,43,0.05)]"><div class="h-16 px-margin flex items-center justify-between"><div class="flex items-center gap-space-sm"><div class="w-10 h-10 rounded-xl bg-primary-container text-on-primary flex items-center justify-center"><span class="material-symbols-outlined text-[22px]">camping</span></div><div class="flex flex-col"><span class="font-headline-sm text-headline-sm text-primary leading-tight font-bold tracking-tight">CampRent</span><span class="font-label-sm text-label-sm text-on-surface-variant font-medium">Rental Gear Outdoor</span></div></div><div class="flex items-center gap-space-sm"><button aria-label="Keranjang Belanja" class="relative w-11 h-11 flex items-center justify-center rounded-full text-on-surface hover:bg-surface-container active:scale-95 transition-transform"><span class="material-symbols-outlined text-[24px]">shopping_bag</span><span class="absolute top-1.5 right-1.5 min-w-[18px] h-[18px] px-1 bg-error text-on-error font-label-sm text-[10px] font-bold rounded-full flex items-center justify-center leading-none ring-2 ring-surface">2</span></button><div class="w-8 h-8 rounded-full bg-primary flex items-center justify-center ring-2 ring-surface-variant"><span class="material-symbols-outlined text-on-primary text-[18px]">person</span></div></div></div></header>
<main class="flex flex-col relative w-full pt-16 pb-24 bg-surface min-h-screen"><div class="flex flex-col w-full">
<!-- Interactive Toast Notification -->
<div class="fixed top-20 left-4 right-4 z-50 transform -translate-y-28 opacity-0 transition-all duration-300 pointer-events-none" id="cartToast">
<div class="bg-primary text-on-primary px-space-md py-space-sm rounded-xl shadow-xl flex items-center justify-between">
<div class="flex items-center gap-space-sm">
<span class="material-symbols-outlined text-[20px] text-tertiary-fixed">check_circle</span>
<span class="font-label-lg text-label-lg font-medium text-on-primary" id="toastMsg">Gear berhasil ditambahkan!</span>
</div>
<span class="font-label-sm text-label-sm opacity-80">Cek Troli</span>
</div>
</div>
<!-- Hero Section -->
<section class="relative w-full px-margin pt-space-md pb-space-lg">
<div class="relative w-full rounded-2xl overflow-hidden shadow-lg bg-surface-container-highest">
<div class="relative w-full h-[340px] bg-cover bg-center" style="background-image: url('<?= asset('images/hero-camping.jpg') ?>')">
<div class="absolute inset-0 bg-gradient-to-t from-inverse-surface/95 via-inverse-surface/50 to-transparent"></div>
<div class="absolute inset-x-0 bottom-0 p-space-md flex flex-col justify-end text-inverse-on-surface">
<div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-secondary-container/90 text-on-secondary-fixed mb-space-sm w-fit backdrop-blur-md">
<span class="material-symbols-outlined text-[14px]">verified</span>
<span class="font-label-sm text-label-sm uppercase tracking-wider font-bold">Resmi di 8 Jalur Gunung</span>
</div>
<h1 class="font-headline-lg-mobile text-headline-lg-mobile font-semibold leading-tight text-surface-container-lowest mb-space-xs drop-shadow-sm">
            Berangkat ringan, pulang puas.
          </h1>
<p class="font-body-sm text-body-sm text-surface-variant line-clamp-2 mb-space-md opacity-95">
            Sewa tenda, carrier, dan perlengkapan gunung premium di Indonesia tanpa ribet bawa beban dari rumah.
          </p>
<div class="flex items-center gap-space-sm">
<a class="flex-1 bg-primary text-on-primary py-3 px-space-md rounded-xl font-label-lg text-label-lg font-bold flex items-center justify-center gap-1.5 active:scale-95 transition-transform shadow-md" href="#katalog-section">
<span class="material-symbols-outlined text-[18px]">travel_explore</span>
<span>Lihat katalog</span>
</a>
<button class="px-space-md py-3 rounded-xl bg-surface-container-lowest/20 backdrop-blur-md text-surface-container-lowest font-label-lg text-label-lg font-semibold active:scale-95 transition-transform flex items-center justify-center" onclick="openBookingCheck()">
              Cek booking
            </button>
</div>
</div>
</div>
</div>
<!-- Quick Search Pill Bar -->
<div class="relative -mt-4 mx-2">
<div class="bg-surface-container-lowest rounded-xl shadow-lg p-1.5 flex items-center gap-space-sm">
<div class="pl-2.5 text-primary flex items-center justify-center">
<span class="material-symbols-outlined text-[20px]">search</span>
</div>
<input class="w-full bg-transparent text-on-surface placeholder:text-outline font-body-sm text-body-sm focus:outline-none py-1.5" id="gearSearchInput" oninput="handleSearch(this.value)" placeholder="Cari tenda dome, carrier 60L, kompor..." type="text"/>
<button class="bg-surface-container text-on-surface-variant w-9 h-9 rounded-lg flex items-center justify-center active:scale-90 transition-transform">
<span class="material-symbols-outlined text-[18px]">tune</span>
</button>
</div>
</div>
</section>
<!-- 4 Langkah Reservasi Mudah -->
<section class="w-full px-margin py-space-md">
<div class="flex items-center justify-between mb-space-sm">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm text-secondary uppercase font-bold tracking-wider">Simpel & Terpercaya</span>
<h2 class="font-headline-sm text-headline-sm font-semibold text-on-surface">4 Langkah Reservasi Mudah</h2>
</div>
<span class="material-symbols-outlined text-outline-variant text-[24px]">hiking</span>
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
<p class="font-body-sm text-body-sm text-on-surface-variant leading-snug">Tentukan alat sesuai kuota ransel & tanggal sewa.</p>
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
<p class="font-body-sm text-body-sm text-on-surface-variant leading-snug">Isi data simpel & kunci alat dengan instant verification.</p>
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
<p class="font-body-sm text-body-sm text-on-surface-variant leading-snug">Tunjukkan barcode di pos registrasi terdekat jalur pendakian.</p>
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
<p class="font-body-sm text-body-sm text-on-surface-variant leading-snug">Nikmati puncak magis, kembalikan alat bersih & lega.</p>
</div>
<span class="material-symbols-outlined text-outline-variant text-[20px] self-end mt-space-sm">terrain</span>
</div>
</div>
</section>
<!-- Paket Sewa Hemat -->
<section class="w-full px-margin py-space-md">
<div class="flex items-center justify-between mb-space-sm">
<div>
<span class="font-label-sm text-label-sm text-tertiary font-bold uppercase tracking-wider">Bundling Lebih Irit</span>
<h2 class="font-headline-sm text-headline-sm font-semibold text-on-surface">Paket Sewa Hemat</h2>
</div>
<span class="px-2.5 py-1 rounded-full bg-tertiary-fixed text-on-tertiary-fixed font-label-sm text-label-sm font-bold">Hemat s/d 35%</span>
</div>
<div class="flex flex-col gap-space-md">
<!-- Paket 1 -->
<div class="bg-surface-container-lowest rounded-2xl p-space-md shadow-sm flex flex-col justify-between relative overflow-hidden">
<div class="absolute top-0 right-0">
<span class="bg-primary text-on-primary font-label-sm text-label-sm font-bold px-3 py-1 rounded-bl-xl inline-block">
            Terpopuler Pendaki Solo
          </span>
</div>
<div>
<div class="flex items-center gap-space-xs mt-1 mb-1">
<span class="material-symbols-outlined text-primary text-[20px]">directions_run</span>
<h3 class="font-headline-sm text-headline-sm font-bold text-on-surface">Paket Tektok</h3>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant mb-space-sm">Solusi ringkas summit attack 1 hari tanpa bermalam.</p>
<div class="bg-surface-container-low rounded-xl p-space-sm mb-space-md">
<ul class="flex flex-col gap-1.5 font-body-sm text-body-sm text-on-surface">
<li class="flex items-center gap-2">
<span class="material-symbols-outlined text-primary text-[16px]">check</span>
<span>Daypack 25L Ultralight Aerovent</span>
</li>
<li class="flex items-center gap-2">
<span class="material-symbols-outlined text-primary text-[16px]">check</span>
<span>Trekking Pole Duralumin 7075</span>
</li>
<li class="flex items-center gap-2">
<span class="material-symbols-outlined text-primary text-[16px]">check</span>
<span>Headlamp LED 450 Lumens + Baterai</span>
</li>
<li class="flex items-center gap-2">
<span class="material-symbols-outlined text-primary text-[16px]">check</span>
<span>Jas Hujan Ponco Silnylon</span>
</li>
</ul>
</div>
</div>
<div class="flex items-center justify-between pt-space-xs">
<div>
<span class="font-label-sm text-label-sm text-outline block leading-none">Harga Sewa</span>
<div class="flex items-baseline gap-1 mt-0.5">
<span class="font-headline-sm text-headline-sm font-bold text-primary">Rp65.000</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">/ trip</span>
</div>
</div>
<button class="bg-primary text-on-primary px-space-md py-2.5 rounded-xl font-label-md text-label-md font-bold active:scale-95 transition-transform flex items-center gap-1 shadow-sm" onclick="addToCart('Paket Tektok (Rp65.000)')">
<span class="material-symbols-outlined text-[16px]">add</span>
<span>Sewa Paket</span>
</button>
</div>
</div>
<!-- Paket 2 -->
<div class="bg-surface-container-lowest rounded-2xl p-space-md shadow-sm flex flex-col justify-between relative overflow-hidden">
<div class="absolute top-0 right-0">
<span class="bg-secondary text-on-secondary font-label-sm text-label-sm font-bold px-3 py-1 rounded-bl-xl inline-block">
            Cocok Camp Ceria
          </span>
</div>
<div>
<div class="flex items-center gap-space-xs mt-1 mb-1">
<span class="material-symbols-outlined text-secondary text-[20px]">outdoor_grill</span>
<h3 class="font-headline-sm text-headline-sm font-bold text-on-surface">Paket Grill & Santai</h3>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant mb-space-sm">Santap hangat bersama teman di lembah berkabut.</p>
<div class="bg-surface-container-low rounded-xl p-space-sm mb-space-md">
<ul class="flex flex-col gap-1.5 font-body-sm text-body-sm text-on-surface">
<li class="flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[16px]">check</span>
<span>Kompor Ultralight Windproof Foldable</span>
</li>
<li class="flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[16px]">check</span>
<span>Gas Canister 230g Full Segel</span>
</li>
<li class="flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[16px]">check</span>
<span>Pan Grill Anti Lengket Teflon Foodgrade</span>
</li>
<li class="flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[16px]">check</span>
<span>2 Kursi Lipat Moon Chair Portable</span>
</li>
</ul>
</div>
</div>
<div class="flex items-center justify-between pt-space-xs">
<div>
<span class="font-label-sm text-label-sm text-outline block leading-none">Harga Sewa</span>
<div class="flex items-baseline gap-1 mt-0.5">
<span class="font-headline-sm text-headline-sm font-bold text-primary">Rp40.000</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">/ trip</span>
</div>
</div>
<button class="bg-primary text-on-primary px-space-md py-2.5 rounded-xl font-label-md text-label-md font-bold active:scale-95 transition-transform flex items-center gap-1 shadow-sm" onclick="addToCart('Paket Grill & Santai (Rp40.000)')">
<span class="material-symbols-outlined text-[16px]">add</span>
<span>Sewa Paket</span>
</button>
</div>
</div>
<!-- Paket 3 -->
<div class="bg-surface-container-lowest rounded-2xl p-space-md shadow-sm flex flex-col justify-between relative overflow-hidden">
<div class="absolute top-0 right-0">
<span class="bg-tertiary-container text-on-tertiary-container font-label-sm text-label-sm font-bold px-3 py-1 rounded-bl-xl inline-block">
            Best Seller Pasangan
          </span>
</div>
<div>
<div class="flex items-center gap-space-xs mt-1 mb-1">
<span class="material-symbols-outlined text-tertiary text-[20px]">cabin</span>
<h3 class="font-headline-sm text-headline-sm font-bold text-on-surface">Paket Camp Berdua</h3>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant mb-space-sm">Paket lengkap intim tidur nyaman tanpa kedinginan.</p>
<div class="bg-surface-container-low rounded-xl p-space-sm mb-space-md">
<ul class="flex flex-col gap-1.5 font-body-sm text-body-sm text-on-surface">
<li class="flex items-center gap-2">
<span class="material-symbols-outlined text-tertiary text-[16px]">check</span>
<span>Tenda Kap-2 Double Layer Waterproof 3000mm</span>
</li>
<li class="flex items-center gap-2">
<span class="material-symbols-outlined text-tertiary text-[16px]">check</span>
<span>2 Matras Foil Insulasi Suhu Dingin</span>
</li>
<li class="flex items-center gap-2">
<span class="material-symbols-outlined text-tertiary text-[16px]">check</span>
<span>Kompor Windproof + Cooking Nesting Set</span>
</li>
<li class="flex items-center gap-2">
<span class="material-symbols-outlined text-tertiary text-[16px]">check</span>
<span>Lampu Tenda Rechargeable Warm White</span>
</li>
</ul>
</div>
</div>
<div class="flex items-center justify-between pt-space-xs">
<div>
<span class="font-label-sm text-label-sm text-outline block leading-none">Harga Sewa</span>
<div class="flex items-baseline gap-1 mt-0.5">
<span class="font-headline-sm text-headline-sm font-bold text-primary">Rp75.000</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">/ trip</span>
</div>
</div>
<button class="bg-primary text-on-primary px-space-md py-2.5 rounded-xl font-label-md text-label-md font-bold active:scale-95 transition-transform flex items-center gap-1 shadow-sm" onclick="addToCart('Paket Camp Berdua (Rp75.000)')">
<span class="material-symbols-outlined text-[16px]">add</span>
<span>Sewa Paket</span>
</button>
</div>
</div>
</div>
</section>
<!-- 4 Alat Terlaris -->
<section class="w-full px-margin py-space-md" id="katalog-section">
<div class="flex items-center justify-between mb-space-sm">
<div>
<span class="font-label-sm text-label-sm text-secondary font-bold uppercase tracking-wider">Paling Dicari</span>
<h2 class="font-headline-sm text-headline-sm font-semibold text-on-surface">4 Alat Terlaris</h2>
</div>
<a class="font-label-md text-label-md text-primary font-bold flex items-center gap-0.5" href="#">
        Lihat Semua <span class="material-symbols-outlined text-[16px]">chevron_right</span>
</a>
</div>
<!-- 2 Column Responsive Product Grid -->
<div class="grid grid-cols-2 gap-space-sm">
<!-- Item 1: Tenda Kap-4 Dome Pro -->
<div class="gear-card bg-surface-container-lowest rounded-xl overflow-hidden shadow-sm flex flex-col justify-between" data-title="Tenda Kap-4 Dome Pro">
<div class="relative w-full aspect-[4/3] bg-surface-container">
<img alt="Tenda Kap-4 Dome Pro" class="w-full h-full object-cover" src="<?= asset('images/hero-camping.jpg') ?>"/>
<span class="absolute top-2 left-2 bg-error text-on-error font-label-sm text-[10px] font-bold px-1.5 py-0.5 rounded-md">Promo</span>
<span class="absolute bottom-2 right-2 bg-inverse-surface/80 text-inverse-on-surface text-[10px] font-label-sm font-semibold px-1.5 py-0.5 rounded flex items-center gap-0.5 backdrop-blur-sm">
<span class="material-symbols-outlined text-[12px] text-tertiary-fixed" style="font-variation-settings: 'FILL' 1;">star</span> 4.9
          </span>
</div>
<div class="p-space-sm flex flex-col flex-1 justify-between">
<div>
<div class="flex items-center gap-1 mb-1">
<span class="w-2 h-2 rounded-full bg-primary inline-block"></span>
<span class="font-label-sm text-[10px] text-primary font-bold uppercase tracking-wider">Tersedia</span>
</div>
<h4 class="font-label-lg text-label-lg font-bold text-on-surface leading-snug line-clamp-1">Tenda Kap-4 Dome Pro</h4>
<p class="font-label-sm text-label-sm text-on-surface-variant">Alloy Frame 8.5mm</p>
</div>
<div class="mt-space-sm pt-space-xs flex flex-col gap-space-xs">
<div>
<span class="font-label-sm text-[10px] text-outline line-through">Rp55.000</span>
<div class="flex items-baseline gap-0.5">
<span class="font-label-lg text-label-lg font-bold text-primary">Rp45.000</span>
<span class="text-[10px] font-label-sm text-on-surface-variant">/hari</span>
</div>
</div>
<button class="w-full bg-secondary-container text-on-secondary-container py-1.5 rounded-lg font-label-sm text-label-sm font-bold flex items-center justify-center gap-1 active:scale-95 transition-transform" onclick="addToCart('Tenda Kap-4 Dome Pro')">
<span class="material-symbols-outlined text-[14px]">add_shopping_cart</span>
<span>+ Keranjang</span>
</button>
</div>
</div>
</div>
<!-- Item 2: Carrier Alpine 60L Expedition -->
<div class="gear-card bg-surface-container-lowest rounded-xl overflow-hidden shadow-sm flex flex-col justify-between" data-title="Carrier Alpine 60L Expedition">
<div class="relative w-full aspect-[4/3] bg-surface-container">
<img alt="Carrier Alpine 60L Expedition" class="w-full h-full object-cover" src="<?= asset('images/carrier-hiking.jpg') ?>"/>
<span class="absolute bottom-2 right-2 bg-inverse-surface/80 text-inverse-on-surface text-[10px] font-label-sm font-semibold px-1.5 py-0.5 rounded flex items-center gap-0.5 backdrop-blur-sm">
<span class="material-symbols-outlined text-[12px] text-tertiary-fixed" style="font-variation-settings: 'FILL' 1;">star</span> 4.8
          </span>
</div>
<div class="p-space-sm flex flex-col flex-1 justify-between">
<div>
<div class="flex items-center gap-1 mb-1">
<span class="w-2 h-2 rounded-full bg-primary inline-block"></span>
<span class="font-label-sm text-[10px] text-primary font-bold uppercase tracking-wider">Tersedia</span>
</div>
<h4 class="font-label-lg text-label-lg font-bold text-on-surface leading-snug line-clamp-1">Carrier Alpine 60L</h4>
<p class="font-label-sm text-label-sm text-on-surface-variant">Backsystem Ergonomis</p>
</div>
<div class="mt-space-sm pt-space-xs flex flex-col gap-space-xs">
<div>
<div class="flex items-baseline gap-0.5">
<span class="font-label-lg text-label-lg font-bold text-primary">Rp35.000</span>
<span class="text-[10px] font-label-sm text-on-surface-variant">/hari</span>
</div>
</div>
<button class="w-full bg-secondary-container text-on-secondary-container py-1.5 rounded-lg font-label-sm text-label-sm font-bold flex items-center justify-center gap-1 active:scale-95 transition-transform" onclick="addToCart('Carrier Alpine 60L')">
<span class="material-symbols-outlined text-[14px]">add_shopping_cart</span>
<span>+ Keranjang</span>
</button>
</div>
</div>
</div>
<!-- Item 3: Kompor Ultralight Windproof -->
<div class="gear-card bg-surface-container-lowest rounded-xl overflow-hidden shadow-sm flex flex-col justify-between" data-title="Kompor Ultralight Windproof">
<div class="relative w-full aspect-[4/3] bg-surface-container">
<img alt="Kompor Ultralight Windproof" class="w-full h-full object-cover" src="<?= asset('images/kompor-portable.jpg') ?>"/>
<span class="absolute bottom-2 right-2 bg-inverse-surface/80 text-inverse-on-surface text-[10px] font-label-sm font-semibold px-1.5 py-0.5 rounded flex items-center gap-0.5 backdrop-blur-sm">
<span class="material-symbols-outlined text-[12px] text-tertiary-fixed" style="font-variation-settings: 'FILL' 1;">star</span> 4.9
          </span>
</div>
<div class="p-space-sm flex flex-col flex-1 justify-between">
<div>
<div class="flex items-center gap-1 mb-1">
<span class="w-2 h-2 rounded-full bg-primary inline-block"></span>
<span class="font-label-sm text-[10px] text-primary font-bold uppercase tracking-wider">Tersedia</span>
</div>
<h4 class="font-label-lg text-label-lg font-bold text-on-surface leading-snug line-clamp-1">Kompor Windproof</h4>
<p class="font-label-sm text-label-sm text-on-surface-variant">Piezo Ignition Built-in</p>
</div>
<div class="mt-space-sm pt-space-xs flex flex-col gap-space-xs">
<div>
<div class="flex items-baseline gap-0.5">
<span class="font-label-lg text-label-lg font-bold text-primary">Rp15.000</span>
<span class="text-[10px] font-label-sm text-on-surface-variant">/hari</span>
</div>
</div>
<button class="w-full bg-secondary-container text-on-secondary-container py-1.5 rounded-lg font-label-sm text-label-sm font-bold flex items-center justify-center gap-1 active:scale-95 transition-transform" onclick="addToCart('Kompor Ultralight Windproof')">
<span class="material-symbols-outlined text-[14px]">add_shopping_cart</span>
<span>+ Keranjang</span>
</button>
</div>
</div>
</div>
<!-- Item 4: Sleeping Bag Mummy Down 0°C -->
<div class="gear-card bg-surface-container-lowest rounded-xl overflow-hidden shadow-sm flex flex-col justify-between" data-title="Sleeping Bag Mummy Down 0°C">
<div class="relative w-full aspect-[4/3] bg-surface-container">
<img alt="Sleeping Bag Mummy Down 0°C" class="w-full h-full object-cover" src="<?= asset('images/sleeping-bag.jpg') ?>"/>
<span class="absolute bottom-2 right-2 bg-inverse-surface/80 text-inverse-on-surface text-[10px] font-label-sm font-semibold px-1.5 py-0.5 rounded flex items-center gap-0.5 backdrop-blur-sm">
<span class="material-symbols-outlined text-[12px] text-tertiary-fixed" style="font-variation-settings: 'FILL' 1;">star</span> 4.8
          </span>
</div>
<div class="p-space-sm flex flex-col flex-1 justify-between">
<div>
<div class="flex items-center gap-1 mb-1">
<span class="w-2 h-2 rounded-full bg-primary inline-block"></span>
<span class="font-label-sm text-[10px] text-primary font-bold uppercase tracking-wider">Tersedia</span>
</div>
<h4 class="font-label-lg text-label-lg font-bold text-on-surface leading-snug line-clamp-1">Sleeping Bag 0°C</h4>
<p class="font-label-sm text-label-sm text-on-surface-variant">Goose Down Warmth</p>
</div>
<div class="mt-space-sm pt-space-xs flex flex-col gap-space-xs">
<div>
<div class="flex items-baseline gap-0.5">
<span class="font-label-lg text-label-lg font-bold text-primary">Rp20.000</span>
<span class="text-[10px] font-label-sm text-on-surface-variant">/hari</span>
</div>
</div>
<button class="w-full bg-secondary-container text-on-secondary-container py-1.5 rounded-lg font-label-sm text-label-sm font-bold flex items-center justify-center gap-1 active:scale-95 transition-transform" onclick="addToCart('Sleeping Bag Mummy Down')">
<span class="material-symbols-outlined text-[14px]">add_shopping_cart</span>
<span>+ Keranjang</span>
</button>
</div>
</div>
</div>
</div>
</section>
<!-- Ketentuan Sewa & Jaminan -->
<section class="w-full px-margin py-space-md">
<div class="bg-surface-container-high rounded-2xl p-space-md shadow-sm">
<div class="flex items-center justify-between mb-space-sm">
<div class="flex items-center gap-2">
<div class="w-8 h-8 rounded-full bg-primary text-on-primary flex items-center justify-center">
<span class="material-symbols-outlined text-[18px]">verified_user</span>
</div>
<h3 class="font-headline-sm text-headline-sm font-semibold text-on-surface">Ketentuan & Jaminan Sewa</h3>
</div>
<span class="bg-secondary-fixed text-on-secondary-fixed font-label-sm text-label-sm font-bold px-2 py-0.5 rounded-full">
          SOP & Keamanan
        </span>
</div>
<div class="grid grid-cols-1 gap-space-sm mt-space-sm">
<div class="flex items-start gap-space-sm bg-surface-container-lowest p-space-sm rounded-xl">
<span class="material-symbols-outlined text-primary text-[20px] shrink-0 mt-0.5">badge</span>
<div>
<h4 class="font-label-md text-label-md font-bold text-on-surface">Jaminan Identitas Fisik</h4>
<p class="font-body-sm text-body-sm text-on-surface-variant">Wajib menitipkan KTP / SIM asli pemilik sewa saat pengambilan alat di pos basecamp.</p>
</div>
</div>
<div class="flex items-start gap-space-sm bg-surface-container-lowest p-space-sm rounded-xl">
<span class="material-symbols-outlined text-secondary text-[20px] shrink-0 mt-0.5">payments</span>
<div>
<h4 class="font-label-md text-label-md font-bold text-on-surface">Deposit Refundable Rp50.000</h4>
<p class="font-body-sm text-body-sm text-on-surface-variant">Dana jaminan dikembalikan utuh 100% via transfer / cash usai inspeksi kelayakan fisik.</p>
</div>
</div>
<div class="flex items-start gap-space-sm bg-surface-container-lowest p-space-sm rounded-xl">
<span class="material-symbols-outlined text-primary text-[20px] shrink-0 mt-0.5">handshake</span>
<div>
<h4 class="font-label-md text-label-md font-bold text-on-surface">Bebas Biaya Cacat Pabrik</h4>
<p class="font-body-sm text-body-sm text-on-surface-variant">Garansi ganti unit langsung di pos jika terjadi kebocoran seam sealer atau retak pasak alami.</p>
</div>
</div>
<div class="flex items-start gap-space-sm bg-surface-container-lowest p-space-sm rounded-xl">
<span class="material-symbols-outlined text-tertiary text-[20px] shrink-0 mt-0.5">schedule</span>
<div>
<h4 class="font-label-md text-label-md font-bold text-on-surface">Aturan Toleransi & Denda</h4>
<p class="font-body-sm text-body-sm text-on-surface-variant">Grace period keterlambatan 3 jam. Denda keterlambatan flat Rp20.000 / hari per paket.</p>
</div>
</div>
</div>
</div>
</section>
<!-- Artikel & Tips Pendakian -->
<section class="w-full px-margin py-space-md">
<div class="flex items-center justify-between mb-space-sm">
<div>
<span class="font-label-sm text-label-sm text-secondary font-bold uppercase tracking-wider">Jurnal Rimba</span>
<h2 class="font-headline-sm text-headline-sm font-semibold text-on-surface">Artikel & Tips Pendakian</h2>
</div>
<a class="font-label-md text-label-md text-primary font-bold" href="<?= url('user/artikel.php') ?>">Semua artikel</a>
</div>
<div class="flex flex-col gap-space-sm">
<!-- Article 1 -->
<a class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex items-start gap-space-md active:bg-surface-container transition-colors" href="<?= url('user/artikel-detail.php?slug=tips-memilih-tenda-untuk-pemula') ?>">
<div class="w-12 h-12 rounded-xl bg-secondary-container text-primary flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[24px]">backpack</span>
</div>
<div class="flex-1 min-w-0">
<div class="flex items-center gap-space-xs mb-1">
<span class="bg-surface-container px-2 py-0.5 rounded text-[10px] font-label-sm font-bold text-secondary">Panduan</span>
<span class="font-label-sm text-[11px] text-outline">• 4 mnt baca</span>
</div>
<h4 class="font-label-lg text-label-lg font-bold text-on-surface leading-snug line-clamp-2">Tips Memilih Tenda untuk Pemula</h4>
</div>
</a>
<!-- Article 2 -->
<a class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex items-start gap-space-md active:bg-surface-container transition-colors" href="<?= url('user/artikel-detail.php?slug=checklist-alat-camping') ?>">
<div class="w-12 h-12 rounded-xl bg-tertiary-fixed text-tertiary flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[24px]">storm</span>
</div>
<div class="flex-1 min-w-0">
<div class="flex items-center gap-space-xs mb-1">
<span class="bg-surface-container px-2 py-0.5 rounded text-[10px] font-label-sm font-bold text-secondary">Checklist</span>
<span class="font-label-sm text-[11px] text-outline">• 3 mnt baca</span>
</div>
<h4 class="font-label-lg text-label-lg font-bold text-on-surface leading-snug line-clamp-2">Checklist Alat Camping Sebelum Berangkat</h4>
</div>
</a>
<!-- Article 3 -->
<a class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex items-start gap-space-md active:bg-surface-container transition-colors" href="<?= url('user/artikel-detail.php?slug=panduan-camping-minimalis') ?>">
<div class="w-12 h-12 rounded-xl bg-secondary-container text-secondary flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[24px]">soup_kitchen</span>
</div>
<div class="flex-1 min-w-0">
<div class="flex items-center gap-space-xs mb-1">
<span class="bg-surface-container px-2 py-0.5 rounded text-[10px] font-label-sm font-bold text-secondary">Tips</span>
<span class="font-label-sm text-[11px] text-outline">• 3 mnt baca</span>
</div>
<h4 class="font-label-lg text-label-lg font-bold text-on-surface leading-snug line-clamp-2">Panduan Camping Ringan dan Minimalis</h4>
</div>
</a>
</div>
</section>
<!-- Kontak & Pos Basecamp Footer Area -->
<footer class="w-full px-margin pt-space-md pb-space-lg">
<div class="bg-surface-container-highest rounded-2xl p-space-md flex flex-col gap-space-md text-on-surface">
<!-- Pos Hub -->
<div>
<div class="flex items-center gap-1.5 mb-space-sm text-primary">
<span class="material-symbols-outlined text-[20px]">store</span>
<span class="font-label-lg text-label-lg font-bold">Pos Hub Resmi CampRent</span>
</div>
<div class="flex flex-col gap-2">
<div class="bg-surface-container-lowest p-2.5 rounded-lg flex items-center justify-between">
<div class="flex items-center gap-2">
<span class="w-2 h-2 rounded-full bg-primary"></span>
<span class="font-label-md text-label-md font-bold text-on-surface">Bandung</span>
</div>
<span class="font-label-sm text-label-sm text-on-surface-variant">Pos Cihampelas No. 42</span>
</div>
<div class="bg-surface-container-lowest p-2.5 rounded-lg flex items-center justify-between">
<div class="flex items-center gap-2">
<span class="w-2 h-2 rounded-full bg-primary"></span>
<span class="font-label-md text-label-md font-bold text-on-surface">Dieng</span>
</div>
<span class="font-label-sm text-label-sm text-on-surface-variant">Gate Patakbanteng (Prau)</span>
</div>
<div class="bg-surface-container-lowest p-2.5 rounded-lg flex items-center justify-between">
<div class="flex items-center gap-2">
<span class="w-2 h-2 rounded-full bg-primary"></span>
<span class="font-label-md text-label-md font-bold text-on-surface">Lombok</span>
</div>
<span class="font-label-sm text-label-sm text-on-surface-variant">Pos Sembalun (Rinjani)</span>
</div>
</div>
</div>
<!-- WhatsApp Helpdesk -->
<div class="bg-primary text-on-primary rounded-xl p-space-sm flex items-center justify-between">
<div class="flex items-center gap-2.5">
<div class="w-9 h-9 rounded-lg bg-surface-container-lowest/20 flex items-center justify-center">
<span class="material-symbols-outlined text-[20px]">chat</span>
</div>
<div>
<span class="font-label-sm text-[10px] text-surface-container-highest block leading-none">WhatsApp CS Online</span>
<span class="font-label-lg text-label-lg font-bold">0812-3456-7890</span>
</div>
</div>
<span class="font-label-sm text-label-sm bg-surface-container-lowest text-primary px-2.5 py-1 rounded-lg font-bold">
          06:00 - 22:00 WIB
        </span>
</div>
<!-- Legal Info -->
<div class="text-center pt-space-xs">
<p class="font-label-sm text-label-sm text-on-surface-variant leading-relaxed">
          CampRent Nusantara Gear © 2025. Terdaftar di Kemenparekraf Republik Indonesia.
        </p>
<span class="font-label-sm text-[10px] text-outline block mt-0.5">Mendukung Petualangan Bebas Sampah Plastik</span>
</div>
</div>
</footer>
<!-- Booking Verification Modal (Client-side triggerable) -->
<div class="fixed inset-0 z-50 bg-inverse-surface/60 backdrop-blur-sm hidden items-center justify-center p-margin" id="bookingModal">
<div class="bg-surface-container-lowest w-full max-w-sm rounded-2xl p-space-md shadow-2xl flex flex-col gap-space-md">
<div class="flex items-center justify-between">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-primary text-[22px]">confirmation_number</span>
<h3 class="font-headline-sm text-headline-sm font-bold text-on-surface">Cek Status Booking</h3>
</div>
<button class="w-8 h-8 rounded-full bg-surface-container flex items-center justify-center text-on-surface-variant" onclick="closeBookingCheck()">
<span class="material-symbols-outlined text-[18px]">close</span>
</button>
</div>
<div>
<label class="font-label-sm text-label-sm font-bold text-on-surface-variant block mb-1">Nomor Resi / Kode Reservasi</label>
<input class="w-full bg-surface-container-low px-3 py-2.5 rounded-xl font-body-sm text-body-sm text-on-surface focus:outline-none mb-3" placeholder="Contoh: CR-2025-8891" type="text"/>
<button class="w-full bg-primary text-on-primary py-2.5 rounded-xl font-label-md text-label-md font-bold active:scale-95 transition-transform" onclick="simulateVerification()">
          Verifikasi Sekarang
        </button>
</div>
</div>
</div>
</div>
<script>
  function addToCart(itemName) {
    const toast = document.getElementById('cartToast');
    const toastMsg = document.getElementById('toastMsg');
    if (!toast || !toastMsg) return;
    
    toastMsg.innerText = itemName + ' masuk keranjang!';
    toast.classList.remove('opacity-0', '-translate-y-28', 'pointer-events-none');
    toast.classList.add('opacity-100', 'translate-y-0');

    setTimeout(() => {
      toast.classList.remove('opacity-100', 'translate-y-0');
      toast.classList.add('opacity-0', '-translate-y-28', 'pointer-events-none');
    }, 2500);
  }

  function handleSearch(keyword) {
    const cards = document.querySelectorAll('.gear-card');
    const term = keyword.toLowerCase().trim();
    cards.forEach(card => {
      const title = card.getAttribute('data-title').toLowerCase();
      if (!term || title.includes(term)) {
        card.style.display = 'flex';
      } else {
        card.style.display = 'none';
      }
    });
  }

  function openBookingCheck() {
    const modal = document.getElementById('bookingModal');
    if (modal) {
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    }
  }

  function closeBookingCheck() {
    const modal = document.getElementById('bookingModal');
    if (modal) {
      modal.classList.add('hidden');
      modal.classList.remove('flex');
    }
  }

  function simulateVerification() {
    closeBookingCheck();
    addToCart('Status Booking Aktif (Siap Ambil di Pos Prau)');
  }
</script></main>
<?php require __DIR__ . '/includes/layout_user_bottom.php'; ?>
