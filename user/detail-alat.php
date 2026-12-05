<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$pageTitle = "Detail Alat";
$bodyClass = "bg-surface text-on-surface font-body-md min-h-screen flex flex-col antialiased selection:bg-secondary-container";
$activeNav = 'katalog';
require __DIR__ . '/../includes/layout_user_top.php';
?>
<header class="fixed top-0 w-full z-50 pt-safe bg-surface/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)]"><div class="h-16 px-margin flex items-center justify-between gap-space-sm"><div class="flex items-center gap-2"><img alt="CampRent Brand Logo" class="h-8 w-auto object-contain" src="<?= asset('images/logo.svg') ?>"/><span class="font-headline-sm text-headline-sm text-primary tracking-tight font-bold">CampRent</span></div><div class="flex items-center gap-space-xs"><a aria-label="Keranjang Penyewaan" class="relative w-11 h-11 flex items-center justify-center rounded-full text-on-surface hover:bg-surface-container active:scale-95 transition-all" data-path="keranjang-booking" href="#"><span class="material-symbols-outlined text-[24px]">shopping_bag</span><span class="absolute top-2 right-1.5 min-w-[18px] h-[18px] px-1 bg-tertiary-fixed-dim text-on-tertiary-fixed font-label-sm text-label-sm rounded-full flex items-center justify-center font-bold">2</span></a><a aria-label="Profil Saya" class="w-9 h-9 rounded-full bg-primary flex items-center justify-center shadow-sm ml-1 text-on-primary hover:opacity-90 active:scale-95 transition-all" data-path="profil-saya" href="#"><span class="material-symbols-outlined text-[20px]">person</span></a></div></div></header>
<main class="flex-1 w-full pt-16 pb-24 px-margin bg-surface"><div class="flex flex-col w-full pb-10 space-y-5">
<!-- 1. Navigasi & Breadcrumb -->
<section class="flex flex-col gap-2.5 pt-1">
<nav aria-label="Breadcrumb" class="flex items-center gap-1.5 overflow-x-auto no-scrollbar py-0.5">
<a class="font-label-md text-label-md text-on-surface-variant hover:text-primary transition-colors whitespace-nowrap" href="<?= url('user/katalog.php') ?>">Katalog</a>
<span class="material-symbols-outlined text-[14px] text-outline">chevron_right</span>
<a class="font-label-md text-label-md text-on-surface-variant hover:text-primary transition-colors whitespace-nowrap" href="#">Tenda &amp; Shelter</a>
<span class="material-symbols-outlined text-[14px] text-outline">chevron_right</span>
<span class="font-label-md text-label-md text-primary font-bold whitespace-nowrap">Tenda Kap-4 Pro Dome</span>
</nav>
<!-- Badges Row -->
<div class="flex items-center justify-between flex-wrap gap-2">
<div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-secondary-container text-on-secondary-container font-label-md text-label-md font-semibold">
<span class="w-2 h-2 rounded-full bg-primary animate-pulse"></span>
<span>Tersedia 5 Unit</span>
</div>
<div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-high text-on-surface font-label-md text-label-md font-medium">
<span class="material-symbols-outlined text-[16px] text-tertiary-fixed-dim" style="font-variation-settings: 'FILL' 1;">star</span>
<span class="font-bold text-on-surface">4.9</span>
<span class="text-on-surface-variant">(142 ulasan)</span>
</div>
</div>
</section>
<!-- 2. Galeri Foto & Informasi Produk -->
<section class="flex flex-col gap-4">
<!-- Main Photo Frame -->
<div class="relative w-full aspect-[4/3] rounded-2xl overflow-hidden bg-surface-container shadow-md group">
<img alt="Tenda Kap-4 Pro Dome Series di Puncak Gunung" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105" data-alt="High quality professional photograph of a rugged 4-person camping dome tent pitched on a scenic misty mountain ridge in Indonesia during golden hour. The tent is moss green with deep forest accents, well taut with visible aluminum guy lines and stakes against lush highland grass, warm sunset light hitting the outer rainfly, tranquil wilderness background." id="main-product-img" src="<?= asset('images/tenda-dome.jpg') ?>"/>
<div class="absolute bottom-3 right-3 bg-inverse-surface/80 backdrop-blur-md text-inverse-on-surface px-2.5 py-1 rounded-full font-label-sm text-label-sm flex items-center gap-1">
<span class="material-symbols-outlined text-[14px]">photo_camera</span>
<span id="gallery-counter">1 / 4 Foto</span>
</div>
</div>
<!-- Thumbnail Strip -->
<div class="grid grid-cols-4 gap-2.5">
<button class="thumbnail-btn relative aspect-square rounded-xl overflow-hidden bg-surface-container shadow-sm ring-2 ring-primary transition-all" onclick="switchGallery(0, this)" type="button">
<img alt="Tampilan Penuh Tenda" class="w-full h-full object-cover" data-alt="Close up photograph of a green 4-person dome tent standing on a misty mountain ridge with warm golden sunlight, showcasing weather-resistant exterior and sturdy aluminum stakes in the earth." src="<?= asset('images/tenda-dome.jpg') ?>"/>
</button>
<button class="thumbnail-btn relative aspect-square rounded-xl overflow-hidden bg-surface-container shadow-sm ring-0 hover:ring-2 hover:ring-primary/40 transition-all" onclick="switchGallery(1, this)" type="button">
<img alt="Interior Dalam Tenda" class="w-full h-full object-cover" data-alt="Detailed interior shot of a spacious 4-person dome tent featuring breathable micro-mesh walls, ceiling gear loft with a warm LED lantern, clean floor space, and mountain view through the opened door." src="<?= asset('images/tenda-dome.jpg') ?>"/>
</button>
<button class="thumbnail-btn relative aspect-square rounded-xl overflow-hidden bg-surface-container shadow-sm ring-0 hover:ring-2 hover:ring-primary/40 transition-all" onclick="switchGallery(2, this)" type="button">
<img alt="Frame Alloy &amp; Pasak" class="w-full h-full object-cover" data-alt="Detailed studio macro view of premium 8.5mm aluminum alloy tent poles and high strength reflective orange guy-lines neatly arranged on a natural wood surface." src="<?= asset('images/hero-camping.jpg') ?>"/>
</button>
<button class="thumbnail-btn relative aspect-square rounded-xl overflow-hidden bg-surface-container shadow-sm ring-0 hover:ring-2 hover:ring-primary/40 transition-all" onclick="switchGallery(3, this)" type="button">
<img alt="Tas Carrier Tenda" class="w-full h-full object-cover" data-alt="Neatly packed compact cylindrical compression carrier duffel bag holding a 4-person dome tent, resting beside a vintage trekking backpack on forest trail stones." src="<?= asset('images/carrier-hiking.jpg') ?>"/>
</button>
</div>
<!-- Product Title & Quick Specs -->
<div class="flex flex-col gap-2 pt-1">
<div class="flex items-center gap-2 text-on-surface-variant font-label-md text-label-md">
<span>Tenda &amp; Shelter</span>
<span>•</span>
<span>Kapasitas 4 Orang</span>
</div>
<h1 class="font-headline-lg-mobile text-headline-lg-mobile text-on-surface font-display font-bold leading-tight">
        Tenda Kap-4 Pro Dome Series
      </h1>
<!-- Pricing Bar -->
<div class="flex items-baseline gap-2.5 mt-0.5">
<span class="font-headline-md text-headline-md text-primary font-bold">Rp45.000</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">/ hari</span>
<span class="font-body-sm text-body-sm text-outline line-through ml-1">Rp55.000</span>
<span class="bg-error-container text-on-error-container font-label-sm text-label-sm px-2 py-0.5 rounded-full font-bold ml-auto">-18%</span>
</div>
<!-- Quick Spec Badges Grid -->
<div class="grid grid-cols-3 gap-2 mt-2">
<div class="p-2.5 rounded-xl bg-surface-container flex flex-col items-center text-center gap-1 shadow-sm">
<span class="material-symbols-outlined text-primary text-[20px]">weight</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">Berat Total</span>
<span class="font-label-md text-label-md text-on-surface font-bold">3.8 kg</span>
</div>
<div class="p-2.5 rounded-xl bg-surface-container flex flex-col items-center text-center gap-1 shadow-sm">
<span class="material-symbols-outlined text-primary text-[20px]">water_drop</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">Tahan Air</span>
<span class="font-label-md text-label-md text-on-surface font-bold">3000mm PU</span>
</div>
<div class="p-2.5 rounded-xl bg-surface-container flex flex-col items-center text-center gap-1 shadow-sm">
<span class="material-symbols-outlined text-primary text-[20px]">air</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">Tahan Angin</span>
<span class="font-label-md text-label-md text-on-surface font-bold">50 km/jam</span>
</div>
</div>
<!-- Description -->
<p class="font-body-md text-body-md text-on-surface-variant leading-relaxed mt-2">
        Tenda kapasitas 4 orang double layer anti badai dengan ventilasi optimal. Dilengkapi frame alloy ultralight yang terbukti tangguh menahan hembusan angin kencang hingga 50 km/jam di pegunungan, serta lantai terpal tebal waterproof 3000mm yang memastikan lantai dalam selalu kering bebas rembesan embun tanah.
      </p>
</div>
<!-- Package Content Section -->
<div class="p-4 rounded-2xl bg-surface-container-low shadow-sm flex flex-col gap-3">
<div class="flex items-center gap-2 text-primary font-bold">
<span class="material-symbols-outlined text-[20px]">inventory_2</span>
<h2 class="font-headline-sm text-headline-sm font-display text-primary">Isi Paket &amp; Kelengkapan</h2>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant">
        Semua unit dicek kebersihan &amp; kelengkapannya sebelum serah terima:
      </p>
<ul class="space-y-2 mt-1">
<li class="flex items-center gap-2.5">
<div class="w-5 h-5 rounded-full bg-secondary-container text-primary flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[14px] font-bold">check</span>
</div>
<span class="font-body-sm text-body-sm text-on-surface font-medium">1x Inner Tent breathable mesh</span>
</li>
<li class="flex items-center gap-2.5">
<div class="w-5 h-5 rounded-full bg-secondary-container text-primary flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[14px] font-bold">check</span>
</div>
<span class="font-body-sm text-body-sm text-on-surface font-medium">1x Outer Flysheet Waterproof 3000mm</span>
</li>
<li class="flex items-center gap-2.5">
<div class="w-5 h-5 rounded-full bg-secondary-container text-primary flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[14px] font-bold">check</span>
</div>
<span class="font-body-sm text-body-sm text-on-surface font-medium">2 Set Frame Alloy 8.5mm elastis</span>
</li>
<li class="flex items-center gap-2.5">
<div class="w-5 h-5 rounded-full bg-secondary-container text-primary flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[14px] font-bold">check</span>
</div>
<span class="font-body-sm text-body-sm text-on-surface font-medium">10x Pasak Aluminium &amp; 4x Tali Guyline reflective</span>
</li>
<li class="flex items-center gap-2.5">
<div class="w-5 h-5 rounded-full bg-secondary-container text-primary flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[14px] font-bold">check</span>
</div>
<span class="font-body-sm text-body-sm text-on-surface font-medium">1x Tas Carrier Tenda original CampRent</span>
</li>
</ul>
</div>
</section>
<!-- 3. Card Interaktif: Cek Ketersediaan & Sewa -->
<section class="p-4 rounded-2xl bg-surface-container-lowest shadow-md flex flex-col gap-4">
<!-- Header Card -->
<div class="flex items-center justify-between pb-2">
<div class="flex items-center gap-2">
<div class="w-9 h-9 rounded-xl bg-secondary-container text-primary flex items-center justify-center">
<span class="material-symbols-outlined text-[20px]">calendar_month</span>
</div>
<div>
<h2 class="font-headline-sm text-headline-sm font-display text-on-surface leading-tight">Jadwal &amp; Ketersediaan</h2>
<span class="font-label-sm text-label-sm text-on-surface-variant">Atur jadwal pengambilan &amp; pengembalian</span>
</div>
</div>
</div>
<!-- Date Picker Group -->
<div class="grid grid-cols-2 gap-2.5">
<!-- Mulai Sewa -->
<div class="p-3 rounded-xl bg-surface-container-low flex flex-col gap-1 shadow-sm">
<div class="flex items-center gap-1.5 text-on-surface-variant font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[14px] text-primary">flight_takeoff</span>
<span>Mulai Sewa</span>
</div>
<div class="font-label-md text-label-md font-bold text-on-surface mt-0.5">20 Des 2025</div>
<div class="font-label-sm text-label-sm text-secondary font-medium">09:00 WIB</div>
</div>
<!-- Selesai Sewa -->
<div class="p-3 rounded-xl bg-surface-container-low flex flex-col gap-1 shadow-sm">
<div class="flex items-center gap-1.5 text-on-surface-variant font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[14px] text-tertiary">flight_land</span>
<span>Selesai Sewa</span>
</div>
<div class="font-label-md text-label-md font-bold text-on-surface mt-0.5">22 Des 2025</div>
<div class="font-label-sm text-label-sm text-secondary font-medium">18:00 WIB</div>
</div>
</div>
<!-- Durasi & Stepper Quantity -->
<div class="flex items-center justify-between p-3 rounded-xl bg-surface-container flex-wrap gap-2">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm text-on-surface-variant">Durasi Sewa:</span>
<span class="font-label-md text-label-md font-bold text-primary">2 Hari Penuh</span>
</div>
<!-- Stepper Controls -->
<div class="flex items-center gap-3">
<span class="font-label-sm text-label-sm text-on-surface-variant">Jumlah Unit:</span>
<div class="flex items-center bg-surface-container-lowest rounded-xl p-1 shadow-sm">
<button aria-label="Kurangi jumlah" class="w-8 h-8 rounded-lg bg-surface-container hover:bg-surface-variant text-on-surface flex items-center justify-center font-bold active:scale-95 transition-all disabled:opacity-40" id="btn-decrease" onclick="adjustQty(-1)" type="button">
<span class="material-symbols-outlined text-[16px]">remove</span>
</button>
<span class="w-9 text-center font-label-lg text-label-lg font-bold text-on-surface" id="qty-display">1</span>
<button aria-label="Tambah jumlah" class="w-8 h-8 rounded-lg bg-surface-container hover:bg-surface-variant text-on-surface flex items-center justify-center font-bold active:scale-95 transition-all" id="btn-increase" onclick="adjustQty(1)" type="button">
<span class="material-symbols-outlined text-[16px]">add</span>
</button>
</div>
</div>
</div>
<!-- Live Stock Validation Box -->
<div class="p-3 rounded-xl bg-secondary-container text-on-secondary-container shadow-sm flex items-start gap-2.5 transition-all" id="stock-banner">
<span class="material-symbols-outlined text-[18px] text-primary shrink-0 mt-0.5" id="stock-icon">check_circle</span>
<div class="flex flex-col text-left">
<span class="font-label-md text-label-md font-bold text-on-secondary-container" id="stock-text">
          ✓ Tersedia 5 unit pada 20-22 Des (2 hari sewa)
        </span>
<span class="font-label-sm text-label-sm text-on-secondary-variant mt-0.5" id="stock-subtext">
          Pesanan instan dikonfirmasi tanpa tunggu survei manual.
        </span>
</div>
</div>
<!-- Cost Breakdown -->
<div class="flex flex-col gap-2 p-3.5 rounded-xl bg-surface-container-low shadow-sm">
<div class="flex justify-between items-center text-on-surface-variant font-body-sm text-body-sm">
<span id="breakdown-label">Subtotal Sewa (1 unit x 2 hari)</span>
<span class="font-bold text-on-surface" id="breakdown-subtotal">Rp90.000</span>
</div>
<div class="flex justify-between items-center text-on-surface-variant font-body-sm text-body-sm">
<div class="flex items-center gap-1">
<span>Deposit Jaminan</span>
<span class="px-1.5 py-0.2 rounded bg-tertiary-fixed text-on-tertiary-fixed font-label-sm text-label-sm">Refundable</span>
</div>
<span class="font-medium text-on-surface" id="breakdown-deposit">Rp50.000</span>
</div>
<div class="h-px bg-surface-container-highest my-1"></div>
<div class="flex justify-between items-center">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm text-on-surface-variant">Estimasi Total Biaya</span>
<span class="font-label-sm text-label-sm text-outline">Termasuk garansi unit higienis</span>
</div>
<span class="font-headline-md text-headline-md font-display font-bold text-primary" id="breakdown-total">Rp140.000</span>
</div>
</div>
<!-- Action Buttons -->
<div class="flex flex-col gap-2.5 pt-1">
<button class="w-full h-12 rounded-xl bg-primary text-on-primary font-label-lg text-label-lg font-bold flex items-center justify-center gap-2 shadow-md hover:bg-on-primary-fixed-variant active:scale-[0.98] transition-all" id="btn-booking-primary" onclick="proceedBooking()" type="button">
<span>Lanjut Booking Sekarang</span>
<span class="material-symbols-outlined text-[18px]">arrow_forward</span>
</button>
<button class="w-full h-12 rounded-xl bg-surface-container-high text-primary font-label-lg text-label-lg font-bold flex items-center justify-center gap-2 shadow-sm hover:bg-surface-container-highest active:scale-[0.98] transition-all" onclick="addToCartMock()" type="button">
<span class="material-symbols-outlined text-[18px]">add_shopping_cart</span>
<span>+ Tambah ke Keranjang</span>
</button>
</div>
</section>
<!-- 4. Tab Info Tambahan (Syarat Sewa & Ulasan) -->
<section class="flex flex-col gap-3">
<!-- Tab Selector -->
<div class="flex rounded-xl bg-surface-container p-1 shadow-sm">
<button class="flex-1 py-2 rounded-lg font-label-md text-label-md font-bold bg-surface-container-lowest text-primary shadow-sm transition-all text-center" id="tab-btn-terms" onclick="toggleTabs('terms')" type="button">
        Syarat Sewa
      </button>
<button class="flex-1 py-2 rounded-lg font-label-md text-label-md font-bold text-on-surface-variant hover:text-on-surface transition-all text-center" id="tab-btn-reviews" onclick="toggleTabs('reviews')" type="button">
        Ulasan Penyewa (142)
      </button>
</div>
<!-- Tab 1: Syarat Sewa -->
<div class="p-4 rounded-2xl bg-surface-container-lowest shadow-sm flex flex-col gap-3" id="tab-content-terms">
<div class="flex items-center gap-2 text-primary font-bold">
<span class="material-symbols-outlined text-[20px]">badge</span>
<h3 class="font-headline-sm text-headline-sm font-display text-on-surface">Ketentuan &amp; Dokumen</h3>
</div>
<div class="flex flex-col gap-2.5 font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
<div class="p-3 rounded-xl bg-surface-container-low flex items-start gap-2.5">
<span class="material-symbols-outlined text-primary text-[18px] shrink-0 mt-0.5">verified_user</span>
<div>
<strong class="text-on-surface block font-bold">Wajib KTP / SIM Asli:</strong>
            Diserahkan saat serah terima unit di CampRent Basecamp dan akan dikembalikan utuh saat tenda selesai dicek.
          </div>
</div>
<div class="p-3 rounded-xl bg-surface-container-low flex items-start gap-2.5">
<span class="material-symbols-outlined text-tertiary text-[18px] shrink-0 mt-0.5">clean_hands</span>
<div>
<strong class="text-on-surface block font-bold">Kondisi Pengembalian:</strong>
            Harap kibaskan sisa tanah dan pastikan kain tenda tidak dilipat dalam keadaan basah kuyup berlumpur pekat.
          </div>
</div>
<div class="p-3 rounded-xl bg-surface-container-low flex items-start gap-2.5">
<span class="material-symbols-outlined text-secondary text-[18px] shrink-0 mt-0.5">assignment_return</span>
<div>
<strong class="text-on-surface block font-bold">Deposit Jaminan:</strong>
            Deposit Rp50.000 dikembalikan otomatis via transfer instan maksimal 2 jam setelah inspeksi frame &amp; flysheet.
          </div>
</div>
</div>
</div>
<!-- Tab 2: Ulasan Penyewa -->
<div class="hidden p-4 rounded-2xl bg-surface-container-lowest shadow-sm flex flex-col gap-4" id="tab-content-reviews">
<div class="flex items-center justify-between pb-1">
<div>
<h3 class="font-headline-sm text-headline-sm font-display text-on-surface">Ulasan Pendaki Terverifikasi</h3>
<span class="font-label-sm text-label-sm text-on-surface-variant">Kepuasan 99% dari 142 penyewaan</span>
</div>
<div class="text-right">
<div class="flex items-center text-tertiary-fixed-dim">
<span class="material-symbols-outlined text-[18px]" style="font-variation-settings: 'FILL' 1;">star</span>
<span class="font-bold text-on-surface text-label-lg font-label-lg ml-1">4.9</span>
</div>
</div>
</div>
<!-- Review Card 1 -->
<div class="p-3 rounded-xl bg-surface-container-low flex flex-col gap-2">
<div class="flex items-center justify-between">
<div class="flex items-center gap-2">
<div class="w-8 h-8 rounded-full bg-primary-container text-on-primary font-bold font-label-md text-label-md flex items-center justify-center">
              BA
            </div>
<div>
<div class="font-label-md text-label-md font-bold text-on-surface flex items-center gap-1">
                Bagas Aditya
                <span class="material-symbols-outlined text-[14px] text-primary" title="Terverifikasi">verified</span>
</div>
<span class="font-label-sm text-label-sm text-outline">Gunung Prau • 10 Des 2025</span>
</div>
</div>
<div class="flex text-tertiary-fixed-dim">
<span class="material-symbols-outlined text-[14px]" style="font-variation-settings: 'FILL' 1;">star</span>
<span class="material-symbols-outlined text-[14px]" style="font-variation-settings: 'FILL' 1;">star</span>
<span class="material-symbols-outlined text-[14px]" style="font-variation-settings: 'FILL' 1;">star</span>
<span class="material-symbols-outlined text-[14px]" style="font-variation-settings: 'FILL' 1;">star</span>
<span class="material-symbols-outlined text-[14px]" style="font-variation-settings: 'FILL' 1;">star</span>
</div>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant">
          "Tendanya wangi dan bersih banget pas diambil! Pas malam badai angin kencang di camp sunrise Prau, frame alloy-nya tetap kokoh gak goyang sama sekali. Pasak lengkap &amp; flysheet anti rembes. Rekomendasi sewa di sini."
        </p>
</div>
<!-- Review Card 2 -->
<div class="p-3 rounded-xl bg-surface-container-low flex flex-col gap-2">
<div class="flex items-center justify-between">
<div class="flex items-center gap-2">
<div class="w-8 h-8 rounded-full bg-secondary text-on-secondary font-bold font-label-md text-label-md flex items-center justify-center">
              RN
            </div>
<div>
<div class="font-label-md text-label-md font-bold text-on-surface flex items-center gap-1">
                Rina Nurhaliza
                <span class="material-symbols-outlined text-[14px] text-primary" title="Terverifikasi">verified</span>
</div>
<span class="font-label-sm text-label-sm text-outline">Ranu Kumbolo • 3 Des 2025</span>
</div>
</div>
<div class="flex text-tertiary-fixed-dim">
<span class="material-symbols-outlined text-[14px]" style="font-variation-settings: 'FILL' 1;">star</span>
<span class="material-symbols-outlined text-[14px]" style="font-variation-settings: 'FILL' 1;">star</span>
<span class="material-symbols-outlined text-[14px]" style="font-variation-settings: 'FILL' 1;">star</span>
<span class="material-symbols-outlined text-[14px]" style="font-variation-settings: 'FILL' 1;">star</span>
<span class="material-symbols-outlined text-[14px]" style="font-variation-settings: 'FILL' 1;">star</span>
</div>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant">
          "Proses serah terima kilat cuma cek KTP 2 menit di basecamp. Kapasitas 4 orang benar-benar lega buat bertiga plus semua ransel carrier masuk dalam tenda. Pasti sewa lagi buat trip Gunung Slamet bulan depan!"
        </p>
</div>
</div>
</section>
<!-- Toast Notification Modal for Microinteraction -->
<div class="fixed bottom-20 left-4 right-4 z-40 transform translate-y-16 opacity-0 pointer-events-none transition-all duration-300" id="cart-toast">
<div class="bg-inverse-surface text-inverse-on-surface p-3.5 rounded-xl shadow-xl flex items-center justify-between gap-3">
<div class="flex items-center gap-2.5">
<span class="material-symbols-outlined text-primary-fixed-dim text-[20px]">check_circle</span>
<span class="font-label-md text-label-md">Berhasil dimasukkan ke keranjang sewa!</span>
</div>
<a class="font-label-sm text-label-sm text-primary-fixed font-bold underline whitespace-nowrap" href="#">Lihat</a>
</div>
</div>
</div>
<script>
  let currentQty = 1;
  const maxStock = 5;
  const dailyRate = 45000;
  const days = 2;
  const depositRate = 50000;

  function adjustQty(delta) {
    const nextQty = currentQty + delta;
    if (nextQty < 1) return;
    currentQty = nextQty;
    document.getElementById('qty-display').innerText = currentQty;
    
    // Decrease button state
    document.getElementById('btn-decrease').disabled = (currentQty <= 1);

    updateBreakdownAndStock();
  }

  function updateBreakdownAndStock() {
    const banner = document.getElementById('stock-banner');
    const icon = document.getElementById('stock-icon');
    const title = document.getElementById('stock-text');
    const subtitle = document.getElementById('stock-subtext');
    const btnBooking = document.getElementById('btn-booking-primary');

    const subtotal = currentQty * dailyRate * days;
    const total = subtotal + depositRate;

    // Update text in breakdown
    document.getElementById('breakdown-label').innerText = `Subtotal Sewa (${currentQty} unit x ${days} hari)`;
    document.getElementById('breakdown-subtotal').innerText = 'Rp' + subtotal.toLocaleString('id-ID');
    document.getElementById('breakdown-total').innerText = 'Rp' + total.toLocaleString('id-ID');

    if (currentQty <= maxStock) {
      // Stock Available State
      banner.className = 'p-3 rounded-xl bg-secondary-container text-on-secondary-container shadow-sm flex items-start gap-2.5 transition-all';
      icon.className = 'material-symbols-outlined text-[18px] text-primary shrink-0 mt-0.5';
      icon.innerText = 'check_circle';
      title.innerText = `✓ Tersedia ${maxStock} unit pada 20-22 Des (${days} hari sewa)`;
      subtitle.innerText = 'Pesanan instan dikonfirmasi tanpa tunggu survei manual.';
      btnBooking.disabled = false;
      btnBooking.className = 'w-full h-12 rounded-xl bg-primary text-on-primary font-label-lg text-label-lg font-bold flex items-center justify-center gap-2 shadow-md hover:bg-on-primary-fixed-variant active:scale-[0.98] transition-all';
      btnBooking.innerHTML = '<span>Lanjut Booking Sekarang</span><span class="material-symbols-outlined text-[18px]">arrow_forward</span>';
    } else {
      // Out of Stock / Over Limit State (Simulasi stok habis jika memilih > 5 unit)
      banner.className = 'p-3 rounded-xl bg-error-container text-on-error-container shadow-sm flex items-start gap-2.5 transition-all';
      icon.className = 'material-symbols-outlined text-[18px] text-error shrink-0 mt-0.5';
      icon.innerText = 'error';
      title.innerText = 'Stok habis pada rentang tanggal ini';
      subtitle.innerText = `Jumlah diminta (${currentQty} unit) melebihi batas simpan ketersediaan (maks. ${maxStock} unit).`;
      btnBooking.disabled = true;
      btnBooking.className = 'w-full h-12 rounded-xl bg-surface-dim text-outline font-label-lg text-label-lg font-bold flex items-center justify-center gap-2 cursor-not-allowed opacity-70';
      btnBooking.innerHTML = '<span>Stok Tidak Cukup</span><span class="material-symbols-outlined text-[18px]">block</span>';
    }
  }

  function toggleTabs(tab) {
    const termsBtn = document.getElementById('tab-btn-terms');
    const reviewsBtn = document.getElementById('tab-btn-reviews');
    const termsContent = document.getElementById('tab-content-terms');
    const reviewsContent = document.getElementById('tab-content-reviews');

    if (tab === 'terms') {
      termsBtn.className = 'flex-1 py-2 rounded-lg font-label-md text-label-md font-bold bg-surface-container-lowest text-primary shadow-sm transition-all text-center';
      reviewsBtn.className = 'flex-1 py-2 rounded-lg font-label-md text-label-md font-bold text-on-surface-variant hover:text-on-surface transition-all text-center';
      termsContent.classList.remove('hidden');
      reviewsContent.classList.add('hidden');
    } else {
      reviewsBtn.className = 'flex-1 py-2 rounded-lg font-label-md text-label-md font-bold bg-surface-container-lowest text-primary shadow-sm transition-all text-center';
      termsBtn.className = 'flex-1 py-2 rounded-lg font-label-md text-label-md font-bold text-on-surface-variant hover:text-on-surface transition-all text-center';
      reviewsContent.classList.remove('hidden');
      termsContent.classList.add('hidden');
    }
  }

  function switchGallery(index, btnEl) {
    document.querySelectorAll('.thumbnail-btn').forEach(btn => {
      btn.className = 'thumbnail-btn relative aspect-square rounded-xl overflow-hidden bg-surface-container shadow-sm ring-0 hover:ring-2 hover:ring-primary/40 transition-all';
    });
    btnEl.className = 'thumbnail-btn relative aspect-square rounded-xl overflow-hidden bg-surface-container shadow-sm ring-2 ring-primary transition-all';
    document.getElementById('gallery-counter').innerText = `${index + 1} / 4 Foto`;
  }

  function addToCartMock() {
    const toast = document.getElementById('cart-toast');
    toast.classList.remove('translate-y-16', 'opacity-0', 'pointer-events-none');
    setTimeout(() => {
      toast.classList.add('translate-y-16', 'opacity-0', 'pointer-events-none');
    }, 2800);
  }

  function proceedBooking() {
    if (currentQty <= maxStock) {
      alert(`Melanjutkan booking ${currentQty} unit Tenda Kap-4 Pro Dome untuk 20-22 Des 2025.`);
    }
  }
</script></main>
<?php require __DIR__ . '/../includes/layout_user_bottom.php'; ?>
