<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_login();
$pageTitle = "Riwayat Sewa";
$bodyClass = "bg-surface text-on-surface font-body-md min-h-screen flex flex-col antialiased selection:bg-secondary-container";
$activeNav = 'riwayat';
require __DIR__ . '/../includes/layout_user_top.php';
?>
<header class="fixed top-0 w-full z-50 pt-safe bg-surface/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)]"><div class="h-16 px-margin flex items-center justify-between gap-space-sm"><div class="flex items-center gap-2"><img alt="CampRent Brand Logo" class="h-8 w-auto object-contain" src="<?= asset('images/logo.svg') ?>"/><span class="font-headline-sm text-headline-sm text-primary tracking-tight font-bold">CampRent</span></div><div class="flex items-center gap-space-xs"><a aria-label="Keranjang Penyewaan" class="relative w-11 h-11 flex items-center justify-center rounded-full text-on-surface hover:bg-surface-container active:scale-95 transition-all" data-path="keranjang-booking" href="#"><span class="material-symbols-outlined text-[24px]">shopping_bag</span><span class="absolute top-2 right-1.5 min-w-[18px] h-[18px] px-1 bg-tertiary-fixed-dim text-on-tertiary-fixed font-label-sm text-label-sm rounded-full flex items-center justify-center font-bold">2</span></a><a aria-label="Profil Saya" class="w-9 h-9 rounded-full bg-primary flex items-center justify-center shadow-sm ml-1 text-on-primary hover:opacity-90 active:scale-95 transition-all" data-path="profil-saya" href="#"><span class="material-symbols-outlined text-[20px]">person</span></a></div></div></header>
<main class="flex-1 w-full pt-16 pb-24 px-margin bg-surface"><div class="flex flex-col w-full pb-10 space-y-5">
<!-- Header & Filter Banner -->
<div class="flex flex-col gap-3">
<div class="flex items-center justify-between">
<div>
<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm font-bold uppercase tracking-wider mb-1">
<span class="material-symbols-outlined text-[14px]">receipt_long</span> Ekspedisi &amp; Logistik
        </span>
<h1 class="font-headline-lg-mobile text-headline-lg-mobile text-primary tracking-tight">Riwayat &amp; Pesanan Sewa</h1>
</div>
<div class="w-10 h-10 rounded-2xl bg-surface-container flex items-center justify-center text-primary shadow-sm">
<span class="material-symbols-outlined text-[22px]">tune</span>
</div>
</div>
<!-- Filter status pills / dropdown -->
<div class="flex items-center gap-2 overflow-x-auto pb-1 -mx-margin px-margin no-scrollbar">
<button class="flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-primary text-on-primary font-label-md text-label-md shrink-0 shadow-sm active:scale-95 transition-all">
<span>Semua Status</span>
<span class="w-5 h-5 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center text-[10px] font-bold">3</span>
</button>
<button class="flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-surface-container-low text-on-surface-variant hover:bg-surface-container font-label-md text-label-md shrink-0 active:scale-95 transition-all">
<span class="w-2 h-2 rounded-full bg-tertiary-fixed-dim"></span>
<span>Menunggu Bayar</span>
</button>
<button class="flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-surface-container-low text-on-surface-variant hover:bg-surface-container font-label-md text-label-md shrink-0 active:scale-95 transition-all">
<span class="w-2 h-2 rounded-full bg-secondary"></span>
<span>Siap / Aktif</span>
</button>
<button class="flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-surface-container-low text-on-surface-variant hover:bg-surface-container font-label-md text-label-md shrink-0 active:scale-95 transition-all">
<span class="w-2 h-2 rounded-full bg-outline"></span>
<span>Selesai</span>
</button>
<button class="flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-surface-container-low text-on-surface-variant hover:bg-surface-container font-label-md text-label-md shrink-0 active:scale-95 transition-all">
<span class="w-2 h-2 rounded-full bg-error"></span>
<span>Dibatalkan</span>
</button>
</div>
</div>
<!-- Kartu 1: Menunggu Pembayaran (CR-1110) -->
<div class="rounded-2xl bg-surface-container-lowest p-4 shadow-sm flex flex-col gap-3 relative overflow-hidden transition-all">
<div class="flex items-center justify-between gap-2">
<div class="flex items-center gap-2">
<div class="w-8 h-8 rounded-xl bg-tertiary-fixed/30 flex items-center justify-center text-tertiary">
<span class="material-symbols-outlined text-[18px]">pending_actions</span>
</div>
<div>
<span class="font-label-sm text-label-sm text-on-surface-variant block uppercase tracking-wider">Kode Booking</span>
<span class="font-headline-sm text-headline-sm text-primary tracking-tight">CR-1110</span>
</div>
</div>
<div class="flex items-center gap-1.5 flex-wrap justify-end">
<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-tertiary-fixed text-on-tertiary-fixed font-label-sm text-label-sm font-semibold">
<span class="material-symbols-outlined text-[12px]">schedule</span> Menunggu
        </span>
<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-error-container text-on-error-container font-label-sm text-label-sm font-semibold">
          Belum Dibayar
        </span>
</div>
</div>
<!-- Rental Info Snapshot -->
<div class="rounded-xl bg-surface-container-low p-3 flex flex-col gap-2.5">
<div class="flex items-center justify-between text-on-surface-variant">
<div class="flex items-center gap-1.5 font-label-md text-label-md">
<span class="material-symbols-outlined text-[18px] text-primary">calendar_month</span>
<span class="text-on-surface font-semibold">20 Des 2025 - 22 Des 2025</span>
</div>
<span class="px-2 py-0.5 rounded-md bg-surface-container text-on-surface-variant font-label-sm text-label-sm">2 Hari Sewa</span>
</div>
<div class="flex items-start gap-2 pt-1">
<span class="material-symbols-outlined text-[18px] text-on-surface-variant shrink-0 mt-0.5">backpack</span>
<p class="font-body-sm text-body-sm text-on-surface leading-snug">
          1x Tenda Kap-4 Pro, 1x Carrier 45L Forester, 1x Kompor Ultralight Windproof
        </p>
</div>
<div class="flex items-center justify-between pt-1 border-t-0 bg-surface-container-lowest/60 rounded-lg p-2.5">
<div>
<span class="block font-label-sm text-label-sm text-on-surface-variant">Total Tagihan (Termasuk Deposit)</span>
<span class="font-headline-sm text-headline-sm text-primary font-bold">Rp230.000</span>
</div>
<span class="font-label-sm text-label-sm text-on-surface-variant">Deposit Rp50.000</span>
</div>
</div>
<!-- Actions for Card 1 -->
<div class="grid grid-cols-2 gap-2 pt-1">
<button class="min-h-[44px] px-3 rounded-xl bg-error-container/40 text-error hover:bg-error-container font-label-md text-label-md font-semibold flex items-center justify-center gap-1.5 active:scale-95 transition-all" onclick="document.getElementById('modal-cancel').scrollIntoView({behavior: 'smooth'})">
<span class="material-symbols-outlined text-[18px]">cancel</span>
<span>Ajukan Batal</span>
</button>
<button class="min-h-[44px] px-3 rounded-xl bg-primary text-on-primary hover:bg-primary-container font-label-md text-label-md font-bold flex items-center justify-center gap-1.5 shadow-sm active:scale-95 transition-all" onclick="document.getElementById('modal-sandbox-pay').scrollIntoView({behavior: 'smooth'})">
<span class="material-symbols-outlined text-[18px]">payments</span>
<span>Bayar (Sandbox)</span>
</button>
</div>
</div>
<!-- Kartu 2: Siap Diambil / Dibayar (CR-1105) -->
<div class="rounded-2xl bg-surface-container-lowest p-4 shadow-sm flex flex-col gap-3 relative overflow-hidden">
<div class="flex items-center justify-between gap-2">
<div class="flex items-center gap-2">
<div class="w-8 h-8 rounded-xl bg-secondary-container flex items-center justify-center text-secondary">
<span class="material-symbols-outlined text-[18px]">verified</span>
</div>
<div>
<span class="font-label-sm text-label-sm text-on-surface-variant block uppercase tracking-wider">Kode Booking</span>
<span class="font-headline-sm text-headline-sm text-primary tracking-tight">CR-1105</span>
</div>
</div>
<div class="flex items-center gap-1.5 flex-wrap justify-end">
<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm font-semibold">
<span class="material-symbols-outlined text-[12px]">check_circle</span> Dikonfirmasi
        </span>
<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-primary-fixed text-on-primary-fixed font-label-sm text-label-sm font-semibold">
          Lunas
        </span>
</div>
</div>
<div class="rounded-xl bg-surface-container-low p-3 flex flex-col gap-2.5">
<div class="flex items-center justify-between text-on-surface-variant">
<div class="flex items-center gap-1.5 font-label-md text-label-md">
<span class="material-symbols-outlined text-[18px] text-primary">calendar_today</span>
<span class="text-on-surface font-semibold">15 Des 2025 - 17 Des 2025</span>
</div>
<span class="px-2 py-0.5 rounded-md bg-secondary-fixed text-on-secondary-fixed font-label-sm text-label-sm font-bold">Siap Ambil</span>
</div>
<div class="flex items-start gap-2 pt-1">
<span class="material-symbols-outlined text-[18px] text-on-surface-variant shrink-0 mt-0.5">camping</span>
<p class="font-body-sm text-body-sm text-on-surface leading-snug">
          1x Tenda Kap-4 Double Layer, 1x Carrier 60L Expedition, 1x Sleeping Bag Polar
        </p>
</div>
<div class="flex items-center justify-between pt-1 bg-surface-container-lowest/60 rounded-lg p-2.5">
<div>
<span class="block font-label-sm text-label-sm text-on-surface-variant">Total Biaya Sewa</span>
<span class="font-headline-sm text-headline-sm text-primary font-bold">Rp170.000</span>
</div>
<span class="font-label-sm text-label-sm text-on-surface-variant">Basecamp Cihampelas</span>
</div>
</div>
<!-- Actions for Card 2 -->
<div class="grid grid-cols-2 gap-2 pt-1">
<button class="min-h-[44px] px-3 rounded-xl bg-surface-container text-on-surface hover:bg-surface-container-high font-label-md text-label-md font-semibold flex items-center justify-center gap-1.5 active:scale-95 transition-all">
<span class="material-symbols-outlined text-[18px] text-secondary">support_agent</span>
<span>Basecamp CS</span>
</button>
<button class="min-h-[44px] px-3 rounded-xl bg-tertiary-fixed-dim text-on-tertiary-fixed hover:bg-tertiary-fixed font-label-md text-label-md font-bold flex items-center justify-center gap-1.5 active:scale-95 transition-all shadow-sm">
<span class="material-symbols-outlined text-[18px]">qr_code_2</span>
<span>Kartu Ambil (QR)</span>
</button>
</div>
</div>
<!-- Kartu 3: Dibatalkan & Refund (CR-1088) -->
<div class="rounded-2xl bg-surface-container-lowest p-4 shadow-sm flex flex-col gap-3 relative overflow-hidden opacity-95">
<div class="flex items-center justify-between gap-2">
<div class="flex items-center gap-2">
<div class="w-8 h-8 rounded-xl bg-surface-container-highest flex items-center justify-center text-on-surface-variant">
<span class="material-symbols-outlined text-[18px]">history</span>
</div>
<div>
<span class="font-label-sm text-label-sm text-on-surface-variant block uppercase tracking-wider">Kode Booking</span>
<span class="font-headline-sm text-headline-sm text-on-surface-variant tracking-tight line-through">CR-1088</span>
</div>
</div>
<div class="flex items-center gap-1.5 flex-wrap justify-end">
<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-error-container text-on-error-container font-label-sm text-label-sm font-semibold">
          Dibatalkan
        </span>
<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container font-label-sm text-label-sm font-semibold">
          Disetujui Staff
        </span>
</div>
</div>
<!-- Catatan Staff & Refund Audit -->
<div class="rounded-xl bg-surface-container-high/60 p-3 flex flex-col gap-2">
<div class="flex items-center gap-1.5 text-on-surface-variant font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[16px] text-secondary">verified_user</span>
<span class="font-bold text-on-surface">Catatan Staff Logistik CampRent:</span>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant bg-surface-container-lowest/80 rounded-lg p-2.5 leading-relaxed">
        “Pengembalian dana Rp120.000 dan deposit Rp50.000 telah ditransfer ke rekening BCA penyewa.”
      </p>
<div class="flex items-center justify-between text-on-surface-variant font-label-sm text-label-sm px-1">
<span>ID Pengembalian: #REF-9921</span>
<span class="text-secondary font-semibold">Status: Selesai</span>
</div>
</div>
</div>
<!-- MODAL 1: Panel Pembayaran Sandbox (CR-1110) -->
<section class="rounded-2xl bg-surface-container-lowest p-4 shadow-md flex flex-col gap-4 relative" id="modal-sandbox-pay">
<div class="flex items-center justify-between border-b-0 pb-1">
<div class="flex items-center gap-2">
<div class="w-8 h-8 rounded-full bg-tertiary-fixed-dim text-on-tertiary-fixed flex items-center justify-center font-bold text-sm">
<span class="material-symbols-outlined text-[18px]">developer_mode</span>
</div>
<div>
<span class="px-2 py-0.2 rounded bg-tertiary-container text-on-tertiary-container font-label-sm text-label-sm uppercase font-bold tracking-wider inline-block">Sandbox Testing</span>
<h2 class="font-headline-sm text-headline-sm text-primary tracking-tight mt-0.5">Pembayaran Sewa</h2>
</div>
</div>
<span class="text-on-surface-variant font-label-sm text-label-sm">Simulasi Mock</span>
</div>
<!-- Summary Box -->
<div class="rounded-xl bg-surface-container-low p-3.5 flex items-center justify-between">
<div>
<span class="text-on-surface-variant font-label-sm text-label-sm block">Pesanan Terpilih</span>
<span class="font-label-lg text-label-lg text-primary font-bold">Kode CR-1110</span>
</div>
<div class="text-right">
<span class="text-on-surface-variant font-label-sm text-label-sm block">Total Tagihan</span>
<span class="font-headline-sm text-headline-sm text-primary font-bold">Rp230.000</span>
</div>
</div>
<!-- Payment Selector -->
<div class="flex flex-col gap-2">
<label class="font-label-md text-label-md text-on-surface font-semibold flex items-center gap-1.5">
<span class="material-symbols-outlined text-[18px] text-primary">account_balance_wallet</span>
<span>Pilih Jalur Pembayaran [Sandbox]:</span>
</label>
<div class="space-y-2">
<label class="flex items-center justify-between p-3 rounded-xl bg-surface-container hover:bg-secondary-container/30 cursor-pointer transition-colors">
<div class="flex items-center gap-3">
<input checked="" class="accent-primary w-4 h-4" name="payment_channel" type="radio" value="va"/>
<div>
<p class="font-label-md text-label-md text-on-surface font-bold">Transfer Bank Virtual Account [Sandbox]</p>
<p class="font-body-sm text-body-sm text-on-surface-variant">BCA, Mandiri, atau BRI Automatic Verification</p>
</div>
</div>
<span class="material-symbols-outlined text-primary text-[20px]">account_balance</span>
</label>
<label class="flex items-center justify-between p-3 rounded-xl bg-surface-container hover:bg-secondary-container/30 cursor-pointer transition-colors">
<div class="flex items-center gap-3">
<input class="accent-primary w-4 h-4" name="payment_channel" type="radio" value="ewallet"/>
<div>
<p class="font-label-md text-label-md text-on-surface font-bold">E-Wallet Instant [Sandbox]</p>
<p class="font-body-sm text-body-sm text-on-surface-variant">GoPay, OVO, atau DANA Saldo Demo</p>
</div>
</div>
<span class="material-symbols-outlined text-primary text-[20px]">smartphone</span>
</label>
<label class="flex items-center justify-between p-3 rounded-xl bg-surface-container hover:bg-secondary-container/30 cursor-pointer transition-colors">
<div class="flex items-center gap-3">
<input class="accent-primary w-4 h-4" name="payment_channel" type="radio" value="qris"/>
<div>
<p class="font-label-md text-label-md text-on-surface font-bold">QRIS Pembayaran Instan [Sandbox]</p>
<p class="font-body-sm text-body-sm text-on-surface-variant">Pindai kode responsif langsung tervalidasi</p>
</div>
</div>
<span class="material-symbols-outlined text-primary text-[20px]">qr_code_scanner</span>
</label>
</div>
</div>
<!-- Simulation Trigger Box -->
<div class="rounded-xl bg-primary-fixed-dim/30 p-3.5 flex flex-col gap-3" id="sandbox-action-box">
<div class="flex items-start gap-2 text-on-primary-fixed-variant">
<span class="material-symbols-outlined text-[20px] shrink-0 mt-0.5 text-primary">info</span>
<p class="font-body-sm text-body-sm">
          Mode Sandbox aktif. Tidak ada saldo rekening riil yang dipotong. Klik tombol di bawah untuk menguji alur verifikasi otomatis.
        </p>
</div>
<button class="min-h-[48px] w-full rounded-xl bg-primary text-on-primary font-label-lg text-label-lg font-bold flex items-center justify-center gap-2 hover:bg-primary-container active:scale-95 transition-all shadow-sm" id="btn-simulate-pay" onclick="simulateSuccessPayment()">
<span class="material-symbols-outlined text-[20px]">task_alt</span>
<span>Simulasikan Bayar Berhasil</span>
</button>
<div class="hidden rounded-xl bg-secondary-container p-3 text-on-secondary-container font-label-md text-label-md text-center flex items-center justify-center gap-2" id="payment-success-msg">
<span class="material-symbols-outlined text-[20px]">verified</span>
<span>Berhasil! Booking CR-1110 telah berstatus Lunas (Simulasi).</span>
</div>
</div>
</section>
<!-- MODAL 2: Panel Form Pengajuan Pembatalan -->
<section class="rounded-2xl bg-surface-container-lowest p-4 shadow-md flex flex-col gap-4 relative" id="modal-cancel">
<div class="flex items-center justify-between">
<div class="flex items-center gap-2">
<div class="w-8 h-8 rounded-full bg-error-container text-error flex items-center justify-center">
<span class="material-symbols-outlined text-[18px]">report_problem</span>
</div>
<div>
<h2 class="font-headline-sm text-headline-sm text-primary tracking-tight">Ajukan Pembatalan Sewa</h2>
<span class="font-label-sm text-label-sm text-on-surface-variant">Target Order: CR-1110</span>
</div>
</div>
<span class="px-2 py-0.5 rounded-full bg-error-container/60 text-error font-label-sm text-label-sm font-semibold">Permohonan</span>
</div>
<!-- Info Policy Box -->
<div class="rounded-xl bg-surface-container-high/60 p-3 flex items-start gap-2.5">
<span class="material-symbols-outlined text-[20px] text-tertiary-container shrink-0 mt-0.5">policy</span>
<p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
<strong class="text-on-surface">Kebijakan CampRent:</strong> Pembatalan paling lambat <span class="text-primary font-bold">24 jam sebelum</span> jadwal pengambilan untuk pengembalian dana 100% dan pengembalian deposit penuh.
      </p>
</div>
<!-- Form Inputs -->
<div class="flex flex-col gap-3">
<div class="flex flex-col gap-1.5">
<label class="font-label-md text-label-md text-on-surface font-semibold" for="cancel-reason">
          Alasan Pembatalan <span class="text-error">*</span>
</label>
<textarea class="w-full rounded-xl bg-surface-container-low p-3 font-body-sm text-body-sm text-on-surface focus:outline-none focus:bg-surface-container placeholder:text-on-surface-variant/60 resize-none transition-colors" id="cancel-reason" placeholder="Jelaskan alasan pembatalan sewa, misal: kendala cuaca buruk pendakian, perubahan jadwal tim, dsb..." rows="3"></textarea>
</div>
<!-- File Attachment -->
<div class="flex flex-col gap-1.5">
<span class="font-label-md text-label-md text-on-surface font-semibold">Lampiran Bukti (Opsional)</span>
<label class="flex flex-col items-center justify-center p-4 rounded-xl bg-surface-container-low hover:bg-surface-container cursor-pointer transition-colors text-center">
<div class="w-10 h-10 rounded-full bg-surface-container-highest flex items-center justify-center text-primary mb-1">
<span class="material-symbols-outlined text-[20px]">upload_file</span>
</div>
<span class="font-label-md text-label-md text-primary font-semibold">Unggah Surat Edaran / Tiket / Bukti</span>
<span class="font-label-sm text-label-sm text-on-surface-variant mt-0.5">Format PDF, JPG, atau PNG (Maks 5MB)</span>
<input accept=".pdf,image/*" class="hidden" onchange="showUploadedState(this)" type="file"/>
</label>
<div class="hidden font-label-sm text-label-sm text-secondary flex items-center gap-1 px-1" id="upload-status">
<span class="material-symbols-outlined text-[16px]">check_circle</span>
<span id="upload-filename">Surat_Edaran_Taman_Nasional.pdf berhasil dipilih</span>
</div>
</div>
</div>
<!-- Actions -->
<div class="grid grid-cols-2 gap-2 pt-1">
<button class="min-h-[48px] rounded-xl bg-surface-container text-on-surface hover:bg-surface-container-high font-label-md text-label-md font-semibold flex items-center justify-center active:scale-95 transition-all" onclick="window.scrollTo({top: 0, behavior: 'smooth'})">
        Batal
      </button>
<button class="min-h-[48px] rounded-xl bg-error text-on-error hover:bg-error/90 font-label-md text-label-md font-bold flex items-center justify-center gap-1.5 shadow-sm active:scale-95 transition-all" onclick="handleCancellationSubmit()">
<span class="material-symbols-outlined text-[18px]">send</span>
<span>Kirim Pengajuan</span>
</button>
</div>
<div class="hidden rounded-xl bg-secondary-container text-on-secondary-container p-3 font-label-md text-label-md text-center flex items-center justify-center gap-2" id="cancellation-toast">
<span class="material-symbols-outlined text-[18px]">done</span>
<span>Pengajuan pembatalan telah dikirimkan ke Tim Staff CampRent.</span>
</div>
</section>
</div>
<script>
  function simulateSuccessPayment() {
    const btn = document.getElementById('btn-simulate-pay');
    const msg = document.getElementById('payment-success-msg');
    btn.innerHTML = '<span class="material-symbols-outlined animate-spin text-[20px]">progress_activity</span> <span>Memproses Transaksi...</span>';
    btn.disabled = true;
    setTimeout(() => {
      btn.classList.add('hidden');
      msg.classList.remove('hidden');
    }, 900);
  }

  function showUploadedState(input) {
    if (input.files && input.files[0]) {
      const status = document.getElementById('upload-status');
      const filename = document.getElementById('upload-filename');
      filename.textContent = input.files[0].name + " terlampir";
      status.classList.remove('hidden');
    }
  }

  function handleCancellationSubmit() {
    const reason = document.getElementById('cancel-reason').value;
    const toast = document.getElementById('cancellation-toast');
    if (!reason.trim()) {
      alert('Mohon isi alasan pengajuan pembatalan terlebih dahulu.');
      document.getElementById('cancel-reason').focus();
      return;
    }
    toast.classList.remove('hidden');
    setTimeout(() => {
      window.scrollTo({top: 0, behavior: 'smooth'});
    }, 1200);
  }
</script></main>
<?php require __DIR__ . '/../includes/layout_user_bottom.php'; ?>
