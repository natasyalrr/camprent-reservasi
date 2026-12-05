<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();
$pageTitle = "Booking & Keranjang";
$bodyClass = "bg-surface font-body-md text-body-md text-on-surface flex flex-col min-h-screen";
require __DIR__ . '/../includes/layout_user_top.php';
?>
<header class="fixed top-0 w-full z-50 pt-safe bg-surface/85 backdrop-blur-xl shadow-[0_1px_8px_rgba(31,61,43,0.05)]"><div class="h-16 px-space-sm flex items-center justify-between"><div class="flex items-center gap-space-xs"><button aria-label="Kembali" class="w-11 h-11 flex items-center justify-center rounded-full text-on-surface hover:bg-surface-container active:scale-95 transition-transform" onclick="history.back()"><span class="material-symbols-outlined text-[24px]">arrow_back</span></button><h1 class="font-headline-sm text-headline-sm text-on-surface truncate">Keranjang & Checkout</h1></div><div class="w-8 h-8 rounded-full bg-primary flex items-center justify-center ring-2 ring-surface-variant mr-space-xs"><span class="material-symbols-outlined text-on-primary text-[18px]">person</span></div></div></header>
<main class="flex flex-col relative w-full pt-16 pb-safe bg-surface min-h-screen"><div class="flex flex-col w-full pb-32">
<!-- Progress Stepper -->
<section class="px-space-md py-space-md bg-surface-container-low">
<div class="flex items-center justify-between relative">
<!-- Background Connecting Line -->
<div class="absolute left-6 right-6 top-4 h-1 bg-surface-variant rounded-full -z-0">
<div class="h-full bg-primary rounded-full w-1/3"></div>
</div>
<!-- Step 1 -->
<div class="flex flex-col items-center relative z-10">
<div class="w-8 h-8 rounded-full bg-primary text-on-primary flex items-center justify-center font-label-md text-label-md shadow-sm">
          1
        </div>
<span class="font-label-sm text-label-sm text-primary font-bold mt-space-xs text-center">Keranjang</span>
</div>
<!-- Step 2 -->
<div class="flex flex-col items-center relative z-10">
<div class="w-8 h-8 rounded-full bg-surface-container-highest text-on-surface-variant flex items-center justify-center font-label-md text-label-md">
          2
        </div>
<span class="font-label-sm text-label-sm text-on-surface-variant mt-space-xs text-center">Pembayaran</span>
</div>
<!-- Step 3 -->
<div class="flex flex-col items-center relative z-10">
<div class="w-8 h-8 rounded-full bg-surface-container-highest text-on-surface-variant flex items-center justify-center font-label-md text-label-md">
          3
        </div>
<span class="font-label-sm text-label-sm text-on-surface-variant mt-space-xs text-center">Selesai</span>
</div>
</div>
</section>
<!-- Section 1: Daftar Item Keranjang -->
<section class="px-space-md pt-space-md flex flex-col gap-space-md">
<div class="flex items-center justify-between">
<h2 class="font-headline-sm text-headline-sm text-on-surface">Peralatan Dipilih</h2>
<span class="font-label-sm text-label-sm px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container">2 Perlengkapan</span>
</div>
<!-- Item 1: Tenda Dome -->
<div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col gap-space-sm">
<div class="flex gap-space-md">
<div class="w-24 h-24 rounded-lg overflow-hidden bg-surface-container flex-shrink-0">
<img alt="Tenda Kap-4 Dome Pro" class="w-full h-full object-cover" src="<?= asset('images/tenda-dome.jpg') ?>"/>
</div>
<div class="flex flex-col justify-between flex-grow min-w-0">
<div>
<h3 class="font-label-lg text-label-lg text-on-surface font-semibold truncate">Tenda Kap-4 Dome Pro</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">Durasi 2 Hari (25 Okt - 27 Okt)</p>
</div>
<div class="flex items-baseline gap-1 mt-1">
<span class="font-label-lg text-label-lg font-bold text-primary">Rp90.000</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">/ Rp45rb x 2hr</span>
</div>
</div>
</div>
<div class="flex items-center justify-between pt-space-xs mt-space-xs border-t-0 bg-surface-container-low p-space-sm rounded-lg">
<div class="flex items-center gap-1.5 min-w-0">
<span class="material-symbols-outlined text-[16px] text-primary" style="font-variation-settings: 'FILL' 1;">check_circle</span>
<span class="font-label-sm text-label-sm text-primary font-medium truncate">Stok Pos Bandung: 5 unit siap</span>
</div>
<!-- Stepper -->
<div class="flex items-center bg-surface-container-lowest rounded-full p-0.5 shadow-sm">
<button aria-label="Kurang satu" class="w-7 h-7 rounded-full flex items-center justify-center text-on-surface-variant hover:bg-surface-container active:scale-95 transition-transform" type="button">
<span class="material-symbols-outlined text-[16px]">remove</span>
</button>
<span class="w-8 text-center font-label-md text-label-md text-on-surface font-bold">1</span>
<button aria-label="Tambah satu" class="w-7 h-7 rounded-full flex items-center justify-center text-primary hover:bg-surface-container active:scale-95 transition-transform" type="button">
<span class="material-symbols-outlined text-[16px]">add</span>
</button>
</div>
</div>
</div>
<!-- Item 2: Kompor Ultralight -->
<div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col gap-space-sm">
<div class="flex gap-space-md">
<div class="w-24 h-24 rounded-lg overflow-hidden bg-surface-container flex-shrink-0">
<img alt="Kompor Ultralight Windproof" class="w-full h-full object-cover" src="<?= asset('images/kompor-portable.jpg') ?>"/>
</div>
<div class="flex flex-col justify-between flex-grow min-w-0">
<div>
<h3 class="font-label-lg text-label-lg text-on-surface font-semibold truncate">Kompor Ultralight Windproof</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">Durasi 2 Hari (25 Okt - 27 Okt)</p>
</div>
<div class="flex items-baseline gap-1 mt-1">
<span class="font-label-lg text-label-lg font-bold text-primary">Rp30.000</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">/ Rp15rb x 2hr</span>
</div>
</div>
</div>
<div class="flex items-center justify-between pt-space-xs mt-space-xs border-t-0 bg-surface-container-low p-space-sm rounded-lg">
<div class="flex items-center gap-1.5 min-w-0">
<span class="material-symbols-outlined text-[16px] text-primary" style="font-variation-settings: 'FILL' 1;">check_circle</span>
<span class="font-label-sm text-label-sm text-primary font-medium truncate">Stok Tersedia: 12 unit siap</span>
</div>
<!-- Stepper -->
<div class="flex items-center bg-surface-container-lowest rounded-full p-0.5 shadow-sm">
<button aria-label="Kurang satu" class="w-7 h-7 rounded-full flex items-center justify-center text-on-surface-variant hover:bg-surface-container active:scale-95 transition-transform" type="button">
<span class="material-symbols-outlined text-[16px]">remove</span>
</button>
<span class="w-8 text-center font-label-md text-label-md text-on-surface font-bold">1</span>
<button aria-label="Tambah satu" class="w-7 h-7 rounded-full flex items-center justify-center text-primary hover:bg-surface-container active:scale-95 transition-transform" type="button">
<span class="material-symbols-outlined text-[16px]">add</span>
</button>
</div>
</div>
</div>
<!-- Suggestion / Stock Alert Card: Matras Tiup -->
<div class="bg-tertiary-fixed/30 rounded-xl p-space-md flex flex-col gap-space-xs">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-[20px] text-tertiary">warning</span>
<h4 class="font-label-md text-label-md font-bold text-on-tertiary-fixed-variant">Rekomendasi Tambahan: Matras Tiup Inflatable</h4>
</div>
<p class="font-body-sm text-body-sm text-on-tertiary-fixed-variant">
        Sisa 1 unit terakhir di basecamp pilihan Anda. Mau tambahkan untuk perlindungan ekstra dari udara dingin?
      </p>
<div class="flex items-center justify-between mt-space-xs pt-space-xs">
<span class="font-label-md text-label-md font-bold text-tertiary">+ Rp20.000 / hari</span>
<button class="px-3 py-1.5 rounded-full bg-primary text-on-primary font-label-md text-label-md shadow-sm active:scale-95 transition-transform" type="button">
          + Tambah Gear
        </button>
</div>
</div>
</section>
<!-- Section 2: Form Jadwal & Titik Pengambilan -->
<section class="px-space-md pt-space-lg flex flex-col gap-space-md">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-[22px] text-primary">calendar_month</span>
<h2 class="font-headline-sm text-headline-sm text-on-surface">Jadwal & Pengambilan</h2>
</div>
<div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col gap-space-md">
<!-- Dates Display/Selector -->
<div class="grid grid-cols-2 gap-space-sm">
<div class="p-space-sm rounded-lg bg-surface-container-low flex flex-col">
<span class="font-label-sm text-label-sm text-on-surface-variant flex items-center gap-1">
<span class="material-symbols-outlined text-[14px]">login</span> Mulai Ambil
          </span>
<span class="font-label-md text-label-md text-on-surface font-bold mt-1">25 Okt 2025</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">08:00 WIB</span>
</div>
<div class="p-space-sm rounded-lg bg-surface-container-low flex flex-col">
<span class="font-label-sm text-label-sm text-on-surface-variant flex items-center gap-1">
<span class="material-symbols-outlined text-[14px]">logout</span> Pengembalian
          </span>
<span class="font-label-md text-label-md text-on-surface font-bold mt-1">27 Okt 2025</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">18:00 WIB</span>
</div>
</div>
<!-- Basecamp Dropdown -->
<div class="flex flex-col gap-1.5">
<label class="font-label-md text-label-md font-semibold text-on-surface">Titik Pos Basecamp</label>
<div class="relative">
<select class="w-full bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg py-3 px-space-md appearance-none focus:outline-none focus:ring-0">
<option selected="">Pos Basecamp Cihampelas Bandung</option>
<option>Pos Basecamp Dago Giri</option>
<option>Pos Basecamp Cibodas Puncak</option>
</select>
<span class="material-symbols-outlined absolute right-3 top-3.5 pointer-events-none text-on-surface-variant text-[20px]">expand_more</span>
</div>
<p class="font-label-sm text-label-sm text-on-surface-variant">Alat dicek bersama staf sebelum serah terima.</p>
</div>
</div>
</section>
<!-- Section 3: Data Kontak Pemesan -->
<section class="px-space-md pt-space-lg flex flex-col gap-space-md">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-[22px] text-primary">badge</span>
<h2 class="font-headline-sm text-headline-sm text-on-surface">Data Pemesan</h2>
</div>
<div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col gap-space-md">
<!-- Nama Lengkap -->
<div class="flex flex-col gap-1">
<label class="font-label-md text-label-md font-semibold text-on-surface">Nama Lengkap (KTP)</label>
<div class="relative flex items-center">
<input class="w-full bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg py-2.5 px-space-md pr-10 focus:outline-none" type="text" value="Ahmad Fauzi Rahman"/>
<span class="material-symbols-outlined text-[20px] text-primary absolute right-3" style="font-variation-settings: 'FILL' 1;">check_circle</span>
</div>
</div>
<!-- WhatsApp & Email -->
<div class="flex flex-col gap-space-sm">
<div class="flex flex-col gap-1">
<label class="font-label-md text-label-md font-semibold text-on-surface">Nomor WhatsApp Aktif</label>
<div class="relative flex items-center">
<input class="w-full bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg py-2.5 px-space-md pr-10 focus:outline-none" type="text" value="0812-3456-7890"/>
<span class="material-symbols-outlined text-[20px] text-primary absolute right-3" style="font-variation-settings: 'FILL' 1;">check_circle</span>
</div>
</div>
<div class="flex flex-col gap-1">
<label class="font-label-md text-label-md font-semibold text-on-surface">Email Konfirmasi</label>
<div class="relative flex items-center">
<input class="w-full bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg py-2.5 px-space-md pr-10 focus:outline-none" type="email" value="ahmad.fauzi@gmail.com"/>
<span class="material-symbols-outlined text-[20px] text-primary absolute right-3" style="font-variation-settings: 'FILL' 1;">check_circle</span>
</div>
</div>
</div>
<!-- Kontak Darurat -->
<div class="flex flex-col gap-1">
<label class="font-label-md text-label-md font-semibold text-on-surface">Kontak Darurat (Keluarga / Kerabat)</label>
<input class="w-full bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg py-2.5 px-space-md focus:outline-none" type="text" value="Rina Fauzi (Istri) - 0812-1111-2222"/>
</div>
<!-- Tujuan Pendakian -->
<div class="flex flex-col gap-1">
<label class="font-label-md text-label-md font-semibold text-on-surface">Destinasi & Jumlah Rombongan</label>
<input class="w-full bg-surface-container-low text-on-surface font-body-md text-body-md rounded-lg py-2.5 px-space-md focus:outline-none" type="text" value="Gunung Prau via Dieng (3 Orang Anggota)"/>
</div>
</div>
</section>
<!-- Section 4: Ringkasan Biaya Sewa -->
<section class="px-space-md pt-space-lg flex flex-col gap-space-md">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-[22px] text-primary">receipt_long</span>
<h2 class="font-headline-sm text-headline-sm text-on-surface">Rincian Pembayaran</h2>
</div>
<div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col gap-space-sm">
<div class="flex justify-between items-center text-on-surface-variant font-body-sm text-body-sm">
<span>Sewa Peralatan (2 Hari)</span>
<span class="font-medium text-on-surface">Rp120.000</span>
</div>
<div class="flex justify-between items-center text-on-surface-variant font-body-sm text-body-sm">
<span class="flex items-center gap-1">
          Jaminan Deposit
          <span class="material-symbols-outlined text-[15px] text-secondary">info</span>
</span>
<span class="font-medium text-on-surface">Rp50.000</span>
</div>
<div class="flex justify-between items-center text-on-surface-variant font-body-sm text-body-sm">
<span>Sanitasi & Quality Control</span>
<span class="font-medium text-on-surface">Rp10.000</span>
</div>
<div class="h-px bg-surface-variant my-space-xs"></div>
<div class="flex justify-between items-baseline">
<span class="font-label-lg text-label-lg font-bold text-on-surface">Total Pembayaran</span>
<span class="font-headline-sm text-headline-sm font-bold text-primary">Rp180.000</span>
</div>
<!-- Deposit Note -->
<div class="bg-surface-container p-space-sm rounded-lg flex items-start gap-2 mt-space-xs">
<span class="material-symbols-outlined text-[18px] text-primary flex-shrink-0 mt-0.5">verified_user</span>
<p class="font-label-sm text-label-sm text-on-surface-variant">
          Jaminan deposit Rp50.000 akan ditransfer kembali 100% setelah alat dikembalikan dalam kondisi baik & bersih.
        </p>
</div>
</div>
</section>
<!-- Section 5: Preview State Sukses Booking -->
<section class="px-space-md pt-space-lg mb-space-md">
<div class="bg-secondary-container text-on-secondary-container rounded-xl p-space-md shadow-sm flex flex-col gap-space-sm">
<div class="flex items-center gap-2">
<div class="w-8 h-8 rounded-full bg-primary text-on-primary flex items-center justify-center flex-shrink-0">
<span class="material-symbols-outlined text-[18px]">done</span>
</div>
<div class="flex flex-col">
<span class="font-label-lg text-label-lg font-bold">Booking Berhasil Dibuat!</span>
<span class="font-label-sm text-label-sm opacity-90">Simpan bukti pemesanan ini</span>
</div>
</div>
<div class="bg-surface-container-lowest/80 rounded-lg p-space-sm flex items-center justify-between">
<span class="font-label-md text-label-md text-on-surface-variant">Kode Reservasi</span>
<span class="font-headline-sm text-headline-sm font-bold text-primary tracking-wider">CR-1110</span>
</div>
<p class="font-body-sm text-body-sm text-on-secondary-fixed-variant leading-relaxed">
        Silakan simpan kode ini untuk verifikasi pengambilan alat di basecamp atau periksa status terkini melalui menu Riwayat.
      </p>
</div>
</section>
<!-- Sticky Bottom Action Bar -->
<div class="fixed bottom-0 left-0 right-0 z-40 bg-surface/95 backdrop-blur-md px-space-md py-space-sm shadow-[0_-4px_16px_rgba(31,61,43,0.08)] pb-safe">
<div class="flex items-center justify-between max-w-lg mx-auto gap-space-md">
<div class="flex flex-col min-w-0">
<span class="font-label-sm text-label-sm text-on-surface-variant">Total Akhir</span>
<div class="flex items-baseline gap-1">
<span class="font-headline-sm text-headline-sm font-bold text-primary truncate">Rp180.000</span>
</div>
<span class="font-label-sm text-label-sm text-secondary-fixed-variant truncate">Termasuk deposit</span>
</div>
<button class="flex-grow max-w-[210px] h-12 bg-primary hover:bg-primary-container text-on-primary rounded-xl font-label-lg text-label-lg font-semibold flex items-center justify-center gap-1.5 shadow-md active:scale-95 transition-transform" type="button">
<span>Lanjut Bayar</span>
<span class="material-symbols-outlined text-[18px]">arrow_forward</span>
</button>
</div>
</div>
</div></main>
<?php require __DIR__ . '/../includes/layout_user_bottom.php'; ?>
