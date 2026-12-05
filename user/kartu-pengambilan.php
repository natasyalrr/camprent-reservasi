<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$pageTitle = "Kartu Pengambilan";
$bodyClass = "bg-surface font-body-md text-body-md text-on-surface flex flex-col min-h-screen";
require __DIR__ . '/../includes/layout_user_top.php';
?>
<header class="fixed top-0 w-full z-50 pt-safe bg-surface/85 backdrop-blur-xl shadow-[0_1px_8px_rgba(31,61,43,0.05)]"><div class="h-16 px-space-sm flex items-center justify-between"><div class="flex items-center gap-space-xs"><button aria-label="Kembali" class="w-11 h-11 flex items-center justify-center rounded-full text-on-surface hover:bg-surface-container active:scale-95 transition-transform" onclick="history.back()"><span class="material-symbols-outlined text-[24px]">arrow_back</span></button><h1 class="font-headline-sm text-headline-sm text-on-surface truncate">Detail Peralatan</h1></div><div class="w-8 h-8 rounded-full bg-primary flex items-center justify-center ring-2 ring-surface-variant mr-space-xs"><span class="material-symbols-outlined text-on-primary text-[18px]">person</span></div></div></header>
<main class="flex flex-col relative w-full pt-16 pb-safe bg-surface min-h-screen"><div class="flex flex-col w-full pb-10">
<!-- Scenic Camp Ambient Header Strip -->
<div class="relative w-full h-44 overflow-hidden rounded-b-2xl shadow-sm">
<div class="w-full h-full bg-cover bg-center" data-alt="Stunning sunrise over Mount Prau caldera with billowing cloud ocean, golden atmospheric morning light casting soft glow on a mountain ridge tent, cinematic outdoor travel photography, warm earthy tones" style="background-image: url('<?= asset('images/hero-camping.jpg') ?>')">
</div>
<div class="absolute inset-0 bg-gradient-to-t from-inverse-surface/85 via-inverse-surface/40 to-transparent flex flex-col justify-end p-space-md">
<div class="flex items-center gap-space-xs text-tertiary-fixed mb-1">
<span class="material-symbols-outlined text-[18px]">verified</span>
<span class="font-label-sm uppercase tracking-wider text-tertiary-fixed">Tiket Resmi Penjelajah</span>
</div>
<p class="font-headline-sm text-headline-sm text-surface-bright leading-tight">Pos Penukaran Peralatan</p>
<p class="font-body-sm text-surface-container-high/90 text-xs">Simpan tiket digital ini saat tiba di pos penjemputan alat</p>
</div>
</div>
<div class="px-space-md flex flex-col gap-space-lg -mt-3 relative z-10">
<!-- 1. Search & Filter Input Section -->
<section class="bg-surface-container-lowest rounded-xl p-space-md shadow-md flex flex-col gap-space-md">
<div class="flex items-center justify-between">
<div class="flex items-center gap-space-xs">
<span class="material-symbols-outlined text-primary text-[20px]">manage_search</span>
<h2 class="font-headline-sm text-headline-sm text-on-surface">Cari & Verifikasi Booking</h2>
</div>
<span class="bg-surface-container-high text-on-surface-variant font-label-sm text-label-sm px-2.5 py-1 rounded-full">Sistem Aktif</span>
</div>
<div class="grid grid-cols-1 gap-space-sm">
<div>
<label class="block font-label-md text-label-md text-on-surface mb-1.5">Kode Booking Tiket</label>
<div class="relative flex items-center">
<span class="material-symbols-outlined absolute left-3 text-outline text-[20px]">confirmation_number</span>
<input class="w-full bg-surface-container-low text-on-surface font-body-md pl-10 pr-3 py-2.5 rounded-lg focus:outline-none focus:bg-surface-container-lowest transition-colors" id="bookingCodeInput" placeholder="Contoh: CR-XXXX" type="text" value="CR-1110"/>
</div>
</div>
<div>
<label class="block font-label-md text-label-md text-on-surface mb-1.5">No. WhatsApp / Email Terdaftar</label>
<div class="relative flex items-center">
<span class="material-symbols-outlined absolute left-3 text-outline text-[20px]">contact_phone</span>
<input class="w-full bg-surface-container-low text-on-surface font-body-md pl-10 pr-3 py-2.5 rounded-lg focus:outline-none focus:bg-surface-container-lowest transition-colors" id="contactInput" placeholder="0812xxxxxx / email@domain.com" type="text" value="081234567890"/>
</div>
</div>
</div>
<button class="w-full bg-primary hover:bg-primary-container active:scale-[0.98] text-on-primary py-3 px-space-md rounded-lg font-label-lg flex items-center justify-center gap-space-xs transition-transform shadow-sm" id="btnSearch">
<span class="material-symbols-outlined text-[20px]">search_check</span>
<span>Cari Tiket Pengambilan</span>
</button>
<!-- Verified Success State Pill -->
<div class="bg-secondary-container p-3 rounded-lg flex items-start gap-space-sm" id="statusBadge">
<span class="material-symbols-outlined text-primary text-[20px] shrink-0 mt-0.5" style="font-variation-settings: 'FILL' 1;">check_circle</span>
<div class="min-w-0">
<p class="font-label-lg text-primary leading-tight font-semibold">Tiket siap diambil!</p>
<p class="font-body-sm text-on-secondary-container text-xs mt-0.5">Pembayaran telah diverifikasi lunas via Virtual Account BCA.</p>
</div>
</div>
<!-- Helper Hint -->
<div class="bg-surface-container-high/60 p-2.5 rounded-lg flex items-center gap-2">
<span class="material-symbols-outlined text-on-surface-variant text-[16px] shrink-0">info</span>
<p class="font-label-sm text-on-surface-variant text-[11px] leading-tight">
          Kode tiket tidak ditemukan? Pastikan pelunasan sewa atau DP telah diproses minimal 15 menit sebelumnya.
        </p>
</div>
</section>
<!-- 2. Authentic Camp Ticket Card -->
<section class="relative bg-surface-container-lowest rounded-2xl shadow-xl overflow-hidden">
<!-- Top Perforated Accent Header -->
<div class="bg-primary text-on-primary p-space-md relative overflow-hidden">
<div class="absolute -right-6 -bottom-6 w-24 h-24 rounded-full bg-primary-container/40 pointer-events-none"></div>
<div class="flex items-center justify-between mb-3 relative z-10">
<div class="flex items-center gap-1.5">
<span class="material-symbols-outlined text-[20px] text-tertiary-fixed">forest</span>
<span class="font-label-sm uppercase text-tertiary-fixed tracking-wider font-bold">CampRent Nusantara Gear</span>
</div>
<span class="bg-secondary-container text-on-secondary-fixed font-label-sm px-2.5 py-0.5 rounded-full uppercase tracking-tight font-bold">
            SIAP DIAMBIL (LUNAS)
          </span>
</div>
<div class="relative z-10 flex items-baseline justify-between">
<div>
<span class="font-label-sm text-on-primary-container block uppercase tracking-wider">Nomor Booking</span>
<span class="font-headline-lg-mobile text-headline-lg-mobile font-bold tracking-tight">#CR-1110</span>
</div>
<div class="text-right">
<span class="font-label-sm text-on-primary-container block">Sesi Ekspedisi</span>
<span class="font-label-md text-surface-bright">Okt 2025 • Reguler</span>
</div>
</div>
</div>
<!-- Ticket Body with Subtle Watermark Texture -->
<div class="p-space-md flex flex-col gap-space-md relative bg-gradient-to-b from-surface-container-lowest to-surface-container-low/40">
<!-- QR Code & Scanner Zone -->
<div class="bg-surface-container rounded-xl p-space-md flex flex-col items-center justify-center text-center shadow-inner">
<div class="p-3 bg-surface-container-lowest rounded-xl shadow-sm mb-2 relative">
<!-- Precise Vector SVG QR Code Representation -->
<svg class="w-36 h-36 text-on-surface" fill="currentColor" viewbox="0 0 100 100">
<!-- Corner Finder 1 -->
<rect class="text-primary" height="30" rx="3" width="30" x="0" y="0"></rect>
<rect fill="#ffffff" height="20" rx="2" width="20" x="5" y="5"></rect>
<rect class="text-primary" height="10" rx="1" width="10" x="10" y="10"></rect>
<!-- Corner Finder 2 -->
<rect class="text-primary" height="30" rx="3" width="30" x="70" y="0"></rect>
<rect fill="#ffffff" height="20" rx="2" width="20" x="75" y="5"></rect>
<rect class="text-primary" height="10" rx="1" width="10" x="80" y="10"></rect>
<!-- Corner Finder 3 -->
<rect class="text-primary" height="30" rx="3" width="30" x="0" y="70"></rect>
<rect fill="#ffffff" height="20" rx="2" width="20" x="5" y="75"></rect>
<rect class="text-primary" height="10" rx="1" width="10" x="10" y="80"></rect>
<!-- Data modules mosaic -->
<rect height="6" width="6" x="36" y="6"></rect>
<rect height="6" width="6" x="48" y="6"></rect>
<rect height="6" width="6" x="36" y="18"></rect>
<rect height="6" width="6" x="54" y="18"></rect>
<rect height="6" width="6" x="6" y="38"></rect>
<rect height="6" width="6" x="18" y="38"></rect>
<rect class="text-primary" height="10" width="10" x="36" y="36"></rect>
<rect height="6" width="6" x="54" y="36"></rect>
<rect height="8" width="8" x="48" y="48"></rect>
<rect height="6" width="6" x="64" y="48"></rect>
<rect height="6" width="6" x="78" y="38"></rect>
<rect height="6" width="6" x="88" y="44"></rect>
<rect height="8" width="8" x="36" y="64"></rect>
<rect height="6" width="6" x="48" y="74"></rect>
<rect height="6" width="6" x="60" y="64"></rect>
<rect height="8" width="8" x="72" y="74"></rect>
<rect height="8" width="8" x="86" y="74"></rect>
<rect height="6" width="6" x="64" y="86"></rect>
<rect height="6" width="10" x="80" y="88"></rect>
</svg>
<div class="absolute inset-0 flex items-center justify-center pointer-events-none">
<span class="material-symbols-outlined text-[20px] text-primary p-1 bg-surface-container-lowest rounded-full shadow-sm">hiking</span>
</div>
</div>
<span class="font-label-md text-on-surface font-semibold">Tunjukkan QR ini ke staf pos basecamp</span>
<span class="font-body-sm text-on-surface-variant text-xs mt-0.5">Untuk validasi penyerahan fisik alat kemah</span>
<!-- Mock Barcode Row -->
<div class="mt-3 flex flex-col items-center w-full px-space-sm pt-2">
<div class="flex items-center justify-center gap-[3px] h-6 w-full max-w-[240px] opacity-80 overflow-hidden">
<span class="w-[3px] h-full bg-on-surface"></span>
<span class="w-[1px] h-full bg-on-surface"></span>
<span class="w-[4px] h-full bg-on-surface"></span>
<span class="w-[2px] h-full bg-on-surface"></span>
<span class="w-[1px] h-full bg-on-surface"></span>
<span class="w-[5px] h-full bg-on-surface"></span>
<span class="w-[2px] h-full bg-on-surface"></span>
<span class="w-[3px] h-full bg-on-surface"></span>
<span class="w-[1px] h-full bg-on-surface"></span>
<span class="w-[4px] h-full bg-on-surface"></span>
<span class="w-[2px] h-full bg-on-surface"></span>
<span class="w-[1px] h-full bg-on-surface"></span>
<span class="w-[3px] h-full bg-on-surface"></span>
<span class="w-[2px] h-full bg-on-surface"></span>
<span class="w-[4px] h-full bg-on-surface"></span>
<span class="w-[1px] h-full bg-on-surface"></span>
<span class="w-[3px] h-full bg-on-surface"></span>
<span class="w-[2px] h-full bg-on-surface"></span>
<span class="w-[4px] h-full bg-on-surface"></span>
<span class="w-[1px] h-full bg-on-surface"></span>
</div>
<span class="font-label-sm text-on-surface-variant font-mono tracking-widest text-[11px] mt-1">*CR-1110-20251025-BDG*</span>
</div>
</div>
<!-- Ticket Tear / Perforation Notches -->
<div class="relative py-2 flex items-center justify-between">
<div class="absolute -left-7 w-6 h-6 rounded-full bg-background shadow-inner"></div>
<div class="w-full flex items-center justify-between gap-1 overflow-hidden px-1">
<span class="h-0.5 w-2 bg-outline-variant/60 rounded"></span>
<span class="h-0.5 w-2 bg-outline-variant/60 rounded"></span>
<span class="h-0.5 w-2 bg-outline-variant/60 rounded"></span>
<span class="h-0.5 w-2 bg-outline-variant/60 rounded"></span>
<span class="h-0.5 w-2 bg-outline-variant/60 rounded"></span>
<span class="h-0.5 w-2 bg-outline-variant/60 rounded"></span>
<span class="h-0.5 w-2 bg-outline-variant/60 rounded"></span>
<span class="h-0.5 w-2 bg-outline-variant/60 rounded"></span>
<span class="h-0.5 w-2 bg-outline-variant/60 rounded"></span>
<span class="h-0.5 w-2 bg-outline-variant/60 rounded"></span>
<span class="h-0.5 w-2 bg-outline-variant/60 rounded"></span>
<span class="h-0.5 w-2 bg-outline-variant/60 rounded"></span>
<span class="h-0.5 w-2 bg-outline-variant/60 rounded"></span>
<span class="h-0.5 w-2 bg-outline-variant/60 rounded"></span>
<span class="h-0.5 w-2 bg-outline-variant/60 rounded"></span>
<span class="h-0.5 w-2 bg-outline-variant/60 rounded"></span>
</div>
<div class="absolute -right-7 w-6 h-6 rounded-full bg-background shadow-inner"></div>
</div>
<!-- Identity & Expedition Info -->
<div class="grid grid-cols-1 gap-space-sm">
<div class="flex items-start gap-space-sm p-3 bg-surface-container rounded-lg">
<span class="material-symbols-outlined text-primary text-[20px] shrink-0 mt-0.5">person</span>
<div class="min-w-0">
<span class="font-label-sm text-on-surface-variant block">Nama Peminjam / ID</span>
<p class="font-label-lg text-on-surface font-semibold truncate">Ahmad Fauzi Rahman</p>
<div class="flex items-center gap-1 mt-0.5 text-primary">
<span class="material-symbols-outlined text-[14px]">shield</span>
<span class="font-label-sm text-[11px]">KTP Terverifikasi (3273*******004)</span>
</div>
</div>
</div>
<div class="flex items-start gap-space-sm p-3 bg-surface-container rounded-lg">
<span class="material-symbols-outlined text-primary text-[20px] shrink-0 mt-0.5">storefront</span>
<div class="min-w-0">
<span class="font-label-sm text-on-surface-variant block">Pos Pengambilan Resmi</span>
<p class="font-label-lg text-on-surface font-semibold">Basecamp Cihampelas Bandung</p>
<p class="font-body-sm text-on-surface-variant text-xs mt-0.5">Jl. Cihampelas No. 42, Coblong, Bandung</p>
</div>
</div>
<div class="flex items-start gap-space-sm p-3 bg-surface-container rounded-lg">
<span class="material-symbols-outlined text-secondary text-[20px] shrink-0 mt-0.5">terrain</span>
<div class="min-w-0">
<span class="font-label-sm text-on-surface-variant block">Destinasi Ekspedisi</span>
<p class="font-label-lg text-on-surface font-semibold">Gunung Prau Expedition (Via Patakbanteng)</p>
</div>
</div>
</div>
<!-- Timing Schedule Grid -->
<div class="grid grid-cols-2 gap-space-sm bg-surface-container-high/40 p-3 rounded-xl">
<div class="flex flex-col">
<div class="flex items-center gap-1 text-primary mb-1">
<span class="material-symbols-outlined text-[16px]">outbox</span>
<span class="font-label-sm font-semibold uppercase">Ambil Alat</span>
</div>
<p class="font-label-md text-on-surface font-bold">Sabtu, 25 Okt 2025</p>
<p class="font-body-sm text-on-surface-variant text-xs">Pukul 08:30 WIB</p>
</div>
<div class="flex flex-col">
<div class="flex items-center gap-1 text-tertiary mb-1">
<span class="material-symbols-outlined text-[16px]">move_to_inbox</span>
<span class="font-label-sm font-semibold uppercase">Batas Kembali</span>
</div>
<p class="font-label-md text-on-surface font-bold">Senin, 27 Okt 2025</p>
<p class="font-body-sm text-on-surface-variant text-xs">Maks. 18:00 WIB</p>
</div>
</div>
<!-- Gear Manifest List -->
<div class="flex flex-col gap-2">
<span class="font-label-sm text-on-surface-variant uppercase tracking-wider font-semibold">Daftar Peralatan Sewa</span>
<div class="flex items-center justify-between p-2.5 bg-surface-container rounded-lg">
<div class="flex items-center gap-space-xs min-w-0">
<div class="w-8 h-8 rounded-lg bg-surface-container-lowest flex items-center justify-center shrink-0 text-primary">
<span class="material-symbols-outlined text-[20px]">camping</span>
</div>
<div class="min-w-0">
<p class="font-label-md text-on-surface font-semibold truncate">Tenda Dome Kap-4 Double Layer</p>
<p class="font-body-sm text-on-surface-variant text-[11px]">Seri Borneo 4 Pro • Termasuk pasak & frame</p>
</div>
</div>
<span class="font-label-sm bg-surface-container-high text-on-surface px-2 py-0.5 rounded-full shrink-0">1 Unit</span>
</div>
<div class="flex items-center justify-between p-2.5 bg-surface-container rounded-lg">
<div class="flex items-center gap-space-xs min-w-0">
<div class="w-8 h-8 rounded-lg bg-surface-container-lowest flex items-center justify-center shrink-0 text-primary">
<span class="material-symbols-outlined text-[20px]">local_fire_department</span>
</div>
<div class="min-w-0">
<p class="font-label-md text-on-surface font-semibold truncate">Kompor Ultralight Windproof</p>
<p class="font-body-sm text-on-surface-variant text-[11px]">Fire-Maple FMS-105 • Kotak box orisinil</p>
</div>
</div>
<span class="font-label-sm bg-surface-container-high text-on-surface px-2 py-0.5 rounded-full shrink-0">1 Unit</span>
</div>
</div>
<!-- Financial Summary -->
<div class="p-3 bg-surface-container-low rounded-xl flex flex-col gap-1.5">
<div class="flex justify-between items-center text-body-sm text-on-surface-variant text-xs">
<span>Biaya Sewa (3 Hari 2 Malam)</span>
<span class="font-semibold text-on-surface">Rp130.000</span>
</div>
<div class="flex justify-between items-center text-body-sm text-on-surface-variant text-xs">
<div class="flex items-center gap-1">
<span>Deposit Jaminan Fisik</span>
<span class="material-symbols-outlined text-[14px] text-outline" title="Dikembalikan 100% saat alat kembali utuh">help_outline</span>
</div>
<span class="font-semibold text-on-surface">Rp50.000</span>
</div>
<div class="pt-2 flex justify-between items-center">
<div>
<span class="font-label-sm uppercase text-on-surface-variant block text-[10px]">Status Pembayaran</span>
<span class="font-label-md text-primary font-bold">LUNAS (VA BCA)</span>
</div>
<div class="text-right">
<span class="font-label-sm uppercase text-on-surface-variant block text-[10px]">Total Transaksi</span>
<span class="font-headline-sm text-headline-sm text-on-surface font-bold">Rp180.000</span>
</div>
</div>
<span class="font-body-sm text-primary text-[11px] mt-1 bg-secondary-container/40 p-1.5 rounded text-center">
            *Deposit Rp50.000 otomatis ditransfer kembali ke rekening peminjam saat checkout.
          </span>
</div>
</div>
</section>
<!-- 3. Operational Terms Alert Box -->
<section class="bg-surface-container-low rounded-xl p-space-md shadow-sm flex flex-col gap-space-sm">
<div class="flex items-center gap-space-xs text-tertiary">
<span class="material-symbols-outlined text-[22px]">assignment_late</span>
<h3 class="font-headline-sm text-headline-sm text-on-surface">Ketentuan Pengambilan di Pos</h3>
</div>
<div class="flex items-start gap-2.5 bg-surface-container-lowest p-3 rounded-lg">
<span class="material-symbols-outlined text-tertiary text-[20px] shrink-0 mt-0.5">badge</span>
<p class="font-body-sm text-on-surface-variant text-xs leading-relaxed">
<strong class="text-on-surface font-semibold">Wajib Membawa Identitas Asli:</strong> KTP / SIM / Paspor fisik sesuai nama pemesan harus dititipkan kepada kasir basecamp selama masa sewa berlangsung.
        </p>
</div>
<div class="flex items-start gap-2.5 bg-surface-container-lowest p-3 rounded-lg">
<span class="material-symbols-outlined text-primary text-[20px] shrink-0 mt-0.5">fact_check</span>
<p class="font-body-sm text-on-surface-variant text-xs leading-relaxed">
<strong class="text-on-surface font-semibold">Inspeksi Kondisi Bersama:</strong> Buka dan tes seluruh tenda, frame, serta kompor bersama kru lapangan sebelum meninggalkan basecamp.
        </p>
</div>
</section>
<!-- 4. Interactive Staff Checklist -->
<section class="bg-surface-container-lowest rounded-xl p-space-md shadow-md flex flex-col gap-space-sm">
<div class="flex items-center justify-between">
<div class="flex items-center gap-space-xs">
<span class="material-symbols-outlined text-primary text-[20px]">checklist</span>
<h3 class="font-headline-sm text-headline-sm text-on-surface">Checklist Serah Petugas</h3>
</div>
<span class="font-label-sm text-primary font-semibold">3 dari 4 Terpenuhi</span>
</div>
<p class="font-body-sm text-on-surface-variant text-xs">Petugas menandai kondisi kelayakan fisik sebelum serah terima kunci:</p>
<div class="flex flex-col gap-2 mt-1" id="staffChecklistGroup">
<label class="flex items-start gap-space-xs p-2.5 rounded-lg bg-surface-container cursor-pointer transition-colors hover:bg-surface-container-high">
<input checked="" class="mt-1 w-4 h-4 accent-primary rounded cursor-pointer" type="checkbox"/>
<div class="min-w-0">
<span class="font-label-md text-on-surface font-semibold block leading-tight">Resleting Tenda & Seam Tape</span>
<span class="font-body-sm text-on-surface-variant text-xs">Kondisi prima tanpa robek, waterproof sealant utuh.</span>
</div>
</label>
<label class="flex items-start gap-space-xs p-2.5 rounded-lg bg-surface-container cursor-pointer transition-colors hover:bg-surface-container-high">
<input checked="" class="mt-1 w-4 h-4 accent-primary rounded cursor-pointer" type="checkbox"/>
<div class="min-w-0">
<span class="font-label-md text-on-surface font-semibold block leading-tight">Frame Alloy & Pasak Baja</span>
<span class="font-body-sm text-on-surface-variant text-xs">Komplit 2 set lengkung, 12 pasak lurus tidak bengkok.</span>
</div>
</label>
<label class="flex items-start gap-space-xs p-2.5 rounded-lg bg-surface-container cursor-pointer transition-colors hover:bg-surface-container-high">
<input checked="" class="mt-1 w-4 h-4 accent-primary rounded cursor-pointer" type="checkbox"/>
<div class="min-w-0">
<span class="font-label-md text-on-surface font-semibold block leading-tight">Pemantik & Karet Regulator Kompor</span>
<span class="font-body-sm text-on-surface-variant text-xs">Percikan api normal, seal gas tidak getas/bocor.</span>
</div>
</label>
<label class="flex items-start gap-space-xs p-2.5 rounded-lg bg-surface-container-high/60 cursor-pointer transition-colors hover:bg-surface-container-high">
<input class="mt-1 w-4 h-4 accent-primary rounded cursor-pointer" id="checkKtp" type="checkbox"/>
<div class="min-w-0">
<span class="font-label-md text-on-surface font-semibold block leading-tight text-primary">Verifikasi KTP Fisik Peminjam</span>
<span class="font-body-sm text-on-surface-variant text-xs">Menunggu penyerahan fisik KTP Ahmad Fauzi oleh kasir pos.</span>
</div>
</label>
</div>
</section>
<!-- 5. Action Buttons & Navigation -->
<div class="flex flex-col gap-space-sm pt-2">
<!-- Main Action: Download / Print -->
<button class="w-full bg-primary hover:bg-primary-container active:scale-[0.98] text-on-primary py-3.5 px-space-md rounded-xl font-label-lg flex items-center justify-center gap-space-xs transition-all shadow-md" onclick="handleDownload()">
<span class="material-symbols-outlined text-[22px]">download</span>
<span>Unduh PDF Kartu Pengambilan</span>
</button>
<!-- Secondary Outlined Actions -->
<div class="grid grid-cols-2 gap-space-sm">
<a class="w-full bg-surface-container-lowest hover:bg-surface-container active:scale-[0.98] text-on-surface py-3 px-space-sm rounded-xl font-label-md flex items-center justify-center gap-1.5 shadow-sm text-center" href="https://maps.google.com" target="_blank">
<span class="material-symbols-outlined text-primary text-[18px]">near_me</span>
<span class="truncate">Arah ke Basecamp</span>
</a>
<a class="w-full bg-surface-container-lowest hover:bg-surface-container active:scale-[0.98] text-on-surface py-3 px-space-sm rounded-xl font-label-md flex items-center justify-center gap-1.5 shadow-sm text-center" href="https://wa.me/6281234567890" target="_blank">
<span class="material-symbols-outlined text-secondary text-[18px]">chat</span>
<span class="truncate">WhatsApp Pos</span>
</a>
</div>
</div>
<!-- Friendly Footer Touch -->
<div class="text-center py-space-sm">
<p class="font-label-sm text-on-surface-variant text-[11px] leading-relaxed">
        Selamat berpetualang ke alam liar! Jaga kelestarian alam dengan membawa kembali sampah Anda (Leave No Trace).
      </p>
<div class="flex justify-center items-center gap-1 text-outline mt-1">
<span class="material-symbols-outlined text-[14px]">eco</span>
<span class="font-label-sm text-[10px] uppercase tracking-widest">Salam Lestari • CampRent 2025</span>
</div>
</div>
</div>
</div>
<script>
  // Simple interactive feedback simulation
  function handleDownload() {
    const originalText = "Unduh PDF Kartu Pengambilan";
    const btn = event.currentTarget;
    btn.innerHTML = `<span class="material-symbols-outlined text-[22px] animate-spin">sync</span><span>Menyiapkan PDF E-Tiket...</span>`;
    setTimeout(() => {
      btn.innerHTML = `<span class="material-symbols-outlined text-[22px]">check</span><span>Tiket Berhasil Diunduh!</span>`;
      setTimeout(() => {
        btn.innerHTML = `<span class="material-symbols-outlined text-[22px]">download</span><span>${originalText}</span>`;
      }, 2500);
    }, 1200);
  }

  // Interactive booking search mock
  document.getElementById('btnSearch').addEventListener('click', function() {
    const code = document.getElementById('bookingCodeInput').value.trim().toUpperCase();
    const status = document.getElementById('statusBadge');
    
    if (code === 'CR-1110') {
      status.className = "bg-secondary-container p-3 rounded-lg flex items-start gap-space-sm";
      status.innerHTML = `
        <span class="material-symbols-outlined text-primary text-[20px] shrink-0 mt-0.5" style="font-variation-settings: 'FILL' 1;">check_circle</span>
        <div class="min-w-0">
          <p class="font-label-lg text-primary leading-tight font-semibold">Tiket siap diambil!</p>
          <p class="font-body-sm text-on-secondary-container text-xs mt-0.5">Pembayaran telah diverifikasi lunas via Virtual Account BCA.</p>
        </div>
      `;
    } else {
      status.className = "bg-error-container p-3 rounded-lg flex items-start gap-space-sm";
      status.innerHTML = `
        <span class="material-symbols-outlined text-error text-[20px] shrink-0 mt-0.5">error</span>
        <div class="min-w-0">
          <p class="font-label-lg text-error leading-tight font-semibold">Kode booking tidak ditemukan</p>
          <p class="font-body-sm text-on-error-container text-xs mt-0.5">Kode '${code}' belum terdaftar atau belum menyelesaikan pembayaran DP.</p>
        </div>
      `;
    }
  });
</script></main>
<?php require __DIR__ . '/../includes/layout_user_bottom.php'; ?>
