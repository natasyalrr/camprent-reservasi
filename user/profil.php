<?php
require_once __DIR__ . '/../includes/profile.php';
require_role(['user']);

try {
    $profile = profile_get();
    $userId = (int) $profile['id'];
    $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');

    // Semua statistik dibatasi ke pemilik sesi login.
    $stmt = db()->prepare("SELECT
        COUNT(CASE WHEN b.booking_status IN ('rented', 'completed') THEN 1 END) AS total_sewa,
        COUNT(CASE WHEN (b.booking_status = 'rented' AND b.end_date < ?)
            OR (b.booking_status = 'completed' AND DATE(r.returned_at) > b.end_date)
            THEN 1 END) AS keterlambatan
        FROM `bookings` b LEFT JOIN `returns` r ON r.booking_id = b.id
        WHERE b.user_id = ?");
    $stmt->execute([$today, $userId]);
    $stats = $stmt->fetch();

    $stmt = db()->prepare("SELECT COALESCE(SUM(GREATEST(d.deposit_amount - d.deduction_amount - d.refund_amount, 0)), 0)
        FROM `deposit_records` d JOIN `bookings` b ON b.id = d.booking_id
        WHERE b.user_id = ? AND d.deposit_status = 'received'");
    $stmt->execute([$userId]);
    $activeDeposit = (float) $stmt->fetchColumn();

    $stmt = db()->prepare("SELECT b.booking_code, c.reason, c.status,
        c.refund_amount, c.refund_status, c.refund_notes
        FROM `cancellations` c JOIN `bookings` b ON b.id = c.booking_id
        WHERE b.user_id = ? ORDER BY c.created_at DESC, c.id DESC");
    $stmt->execute([$userId]);
    $cancellations = $stmt->fetchAll();
} catch (DomainException $ex) {
    http_response_code(403);
    exit('Profil tidak tersedia. Silakan masuk kembali menggunakan akun User.');
} catch (Throwable $ex) {
    error_log('Gagal memuat profil: ' . $ex->getMessage());
    http_response_code(500);
    exit('Profil gagal dimuat. Silakan coba lagi.');
}

$initials = '';
foreach (array_slice(preg_split('/\s+/u', trim($profile['full_name']), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 2) as $part) {
    if (preg_match('/^./u', $part, $match)) {
        $initials .= function_exists('mb_strtoupper') ? mb_strtoupper($match[0], 'UTF-8') : strtoupper($match[0]);
    }
}
$initials = $initials !== '' ? $initials : 'U';
$joined = new DateTimeImmutable($profile['created_at']);
$months = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$memberSince = $months[(int) $joined->format('n')] . ' ' . $joined->format('Y');
$flash = profile_flash_get();
$statusLabels = ['pending' => 'Menunggu Keputusan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
$refundLabels = ['not_required' => 'Tidak diperlukan', 'pending' => 'Menunggu proses', 'processed' => 'Sudah diproses'];
$pageTitle = "Profil Saya";
$bodyClass = "bg-surface text-on-surface font-body-md min-h-screen flex flex-col antialiased selection:bg-secondary-container";
$activeNav = 'profil';
require __DIR__ . '/../includes/layout_user_top.php';
?>
<header class="fixed top-0 w-full z-50 pt-safe bg-surface/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)]"><div class="h-16 px-margin flex items-center justify-between gap-space-sm"><div class="flex items-center gap-2"><img alt="CampRent Brand Logo" class="h-8 w-auto object-contain" src="<?= asset('images/logo.svg') ?>"/><span class="font-headline-sm text-headline-sm text-primary tracking-tight font-bold">CampRent</span></div><div class="flex items-center gap-space-xs"><a aria-label="Keranjang Penyewaan" class="relative w-11 h-11 flex items-center justify-center rounded-full text-on-surface hover:bg-surface-container active:scale-95 transition-all" href="<?= e(url('user/booking.php')) ?>"><span class="material-symbols-outlined text-[24px]">shopping_bag</span></a><a aria-label="Profil Saya" class="w-9 h-9 rounded-full bg-primary flex items-center justify-center shadow-sm ml-1 text-on-primary hover:opacity-90 active:scale-95 transition-all" href="<?= e(url('user/profil.php')) ?>"><span class="material-symbols-outlined text-[20px]">person</span></a></div></div></header>
<main class="flex-1 w-full pt-16 pb-24 px-margin bg-surface"><div class="flex flex-col w-full pb-10 space-y-space-lg">
<!-- Profile Header Card -->
<section class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm relative overflow-hidden">
<!-- Subtle organic top accent banner -->
<div class="absolute top-0 left-0 right-0 h-20 bg-gradient-to-r from-secondary-container via-surface-container to-tertiary-fixed/30 -z-0"></div>
<div class="relative z-10 pt-4 flex flex-col items-center text-center">
<!-- Avatar with Explorer Badge -->
<div class="relative mb-3">
<div class="w-20 h-20 rounded-full bg-primary-container text-on-primary flex items-center justify-center font-display text-2xl font-bold shadow-md ring-4 ring-surface-container-lowest">
          <?= e($initials) ?>
        </div>
<div class="absolute bottom-0 right-0 bg-primary text-on-primary w-6 h-6 rounded-full flex items-center justify-center shadow-sm" title="Akun aktif">
<span class="material-symbols-outlined text-[14px]" style="font-variation-settings: 'FILL' 1;">person</span>
</div>
</div>
<!-- Identity & Tenure -->
<h1 class="font-headline-md text-headline-md text-on-surface"><?= e($profile['full_name']) ?></h1>
<div class="flex items-center gap-1.5 mt-1">
<span class="inline-flex items-center px-2 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed-variant font-label-sm text-label-sm">
          Penyewa Aktif
        </span>
<span class="text-outline text-xs">•</span>
<span class="font-body-sm text-body-sm text-on-surface-variant flex items-center gap-0.5">
<span class="material-symbols-outlined text-[14px]">calendar_today</span>
          Member sejak <?= e($memberSince) ?>
        </span>
</div>
<!-- 3 Quick Summary Metric Cards -->
<div class="grid grid-cols-3 gap-2 w-full mt-5 pt-4 bg-surface-container-low rounded-xl p-2.5">
<div class="flex flex-col items-center justify-center p-2 rounded-lg bg-surface-container-lowest text-center shadow-xs">
<span class="font-headline-sm text-headline-sm text-primary"><?= (int) $stats['total_sewa'] ?></span>
<span class="font-label-sm text-label-sm text-on-surface-variant mt-0.5">Total Sewa</span>
</div>
<div class="flex flex-col items-center justify-center p-2 rounded-lg bg-surface-container-lowest text-center shadow-xs">
<div class="flex items-center gap-0.5">
<span class="font-headline-sm text-headline-sm text-secondary"><?= (int) $stats['keterlambatan'] ?></span>

</div>
<span class="font-label-sm text-label-sm text-on-surface-variant mt-0.5">Keterlambatan</span>
</div>
<div class="flex flex-col items-center justify-center p-2 rounded-lg bg-surface-container-lowest text-center shadow-xs">
<span class="font-headline-sm text-headline-sm text-tertiary"><?= e(rupiah($activeDeposit)) ?></span>
<span class="font-label-sm text-label-sm text-on-surface-variant mt-0.5">Deposit Aktif</span>
</div>
</div>
</div>
</section>
<!-- Card 1: Data Pribadi -->
<section class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm">
<div class="flex items-center gap-2 mb-4">
<div class="w-8 h-8 rounded-full bg-secondary-fixed flex items-center justify-center text-on-secondary-fixed-variant">
<span class="material-symbols-outlined text-[18px]">badge</span>
</div>
<div>
<h2 class="font-headline-sm text-headline-sm text-on-surface">Data Pribadi</h2>
<p class="font-body-sm text-body-sm text-on-surface-variant">Informasi identitas resmi penyewaan logistik luar ruang.</p>
</div>
</div>
<?php if ($flash): ?>
<div role="status" class="mb-4 p-3 rounded-lg <?= $flash['success'] ? 'bg-secondary-fixed text-on-secondary-fixed-variant' : 'bg-error-container text-on-error-container' ?>">
    <?= e($flash['message']) ?>
</div>
<?php endif; ?>
<form class="space-y-3.5" method="post" action="<?= e(url('actions/profile/update.php')) ?>">
<?= csrf_field() ?>
<!-- Nama Lengkap -->
<div>
<label class="block font-label-md text-label-md text-on-surface mb-1" for="nama_lengkap">Nama Lengkap</label>
<div class="relative">
<input class="w-full px-3.5 py-2.5 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md focus:outline-none focus:ring-2 focus:ring-primary/20 focus:bg-surface-container-lowest transition-all" id="nama_lengkap" name="nama_lengkap" required minlength="3" maxlength="100" type="text" value="<?= e($profile['full_name']) ?>"/>
<span class="material-symbols-outlined absolute right-3 top-3 text-[18px] text-outline">edit</span>
</div>
</div>
<!-- Email (Disabled / Readonly) -->
<div>
<div class="flex items-center justify-between mb-1">
<label class="font-label-md text-label-md text-on-surface" for="email_val">Email Terdaftar</label>
<span class="inline-flex items-center gap-1 font-label-sm text-label-sm text-primary">
<span class="material-symbols-outlined text-[13px]" style="font-variation-settings: 'FILL' 1;">lock</span>
            Tidak dapat diubah
          </span>
</div>
<div class="relative">
<input class="w-full px-3.5 py-2.5 rounded-lg bg-surface-variant text-on-surface-variant font-body-md text-body-md cursor-not-allowed opacity-90 pl-9" disabled="" id="email_val" type="email" value="<?= e($profile['email']) ?>"/>
<span class="material-symbols-outlined absolute left-3 top-3 text-[18px] text-outline">lock</span>
</div>
</div>
<!-- Nomor WhatsApp -->
<div>
<label class="block font-label-md text-label-md text-on-surface mb-1" for="no_wa">Nomor WhatsApp</label>
<div class="relative">
<input class="w-full px-3.5 py-2.5 rounded-lg bg-surface-container-low text-on-surface font-body-md text-body-md focus:outline-none focus:ring-2 focus:ring-primary/20 focus:bg-surface-container-lowest transition-all" id="no_wa" name="no_wa" required maxlength="30" type="tel" value="<?= e($profile['phone'] ?? '') ?>"/>
<span class="material-symbols-outlined absolute right-3 top-3 text-[18px] text-outline">chat</span>
</div>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant">Alamat domisili dan kontak darurat belum didukung pada versi ini.</p>
<div class="pt-2">
<button class="w-full h-12 bg-primary-container hover:bg-primary active:scale-[0.99] text-on-primary font-label-lg text-label-lg rounded-xl flex items-center justify-center gap-2 shadow-sm transition-all" type="submit">
<span class="material-symbols-outlined text-[18px]">save</span>
          Simpan Perubahan Data
        </button>
</div>
</form>
</section>
<!-- Card 2: Ganti Kata Sandi -->
<section class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm">
<div class="flex items-center gap-2 mb-4">
<div class="w-8 h-8 rounded-full bg-secondary-fixed flex items-center justify-center text-on-secondary-fixed-variant">
<span class="material-symbols-outlined text-[18px]">key</span>
</div>
<div>
<h2 class="font-headline-sm text-headline-sm text-on-surface">Ganti Kata Sandi</h2>
<p class="font-body-sm text-body-sm text-on-surface-variant">Jaga keamanan akun untuk melindungi data deposit dan sewa.</p>
</div>
</div>
<p class="bg-surface-container-low rounded-lg p-3 font-body-sm text-body-sm text-on-surface-variant">Fitur perubahan kata sandi belum tersedia pada versi ini.</p>
</section>
<!-- Card 3: Status Pengajuan Pembatalan & Refund -->
<section class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm">
<div class="flex items-center justify-between mb-4">
<div class="flex items-center gap-2">
<div class="w-8 h-8 rounded-full bg-secondary-fixed flex items-center justify-center text-on-secondary-fixed-variant">
<span class="material-symbols-outlined text-[18px]">currency_exchange</span>
</div>
<div>
<h2 class="font-headline-sm text-headline-sm text-on-surface">Status Pembatalan &amp; Refund</h2>
<p class="font-body-sm text-body-sm text-on-surface-variant">Histori tiket refund transaksi persewaan tenda &amp; alat.</p>
</div>
</div>
</div>
<!-- Refund List: data milik pengguna aktif -->
<div class="space-y-3">
<?php if (!$cancellations): ?>
<p class="bg-surface-container-low rounded-xl p-3.5 font-body-sm text-body-sm text-on-surface-variant">Belum ada pengajuan pembatalan.</p>
<?php else: ?>
<?php foreach ($cancellations as $cancellation): ?>
<div class="bg-surface-container-low p-3.5 rounded-xl space-y-2.5">
    <div class="flex items-start justify-between gap-2 flex-wrap">
        <span class="font-label-md text-label-md text-primary font-bold"><?= e($cancellation['booking_code']) ?></span>
        <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-secondary-fixed text-on-secondary-fixed-variant font-label-sm text-label-sm"><?= e($statusLabels[$cancellation['status']] ?? $cancellation['status']) ?></span>
    </div>
    <p class="font-body-sm text-body-sm text-on-surface-variant"><strong>Alasan:</strong> <?= e($cancellation['reason']) ?></p>
    <div class="bg-surface-container-lowest p-2.5 rounded-lg font-body-sm text-body-sm text-on-surface-variant">
        <p><strong>Nominal refund:</strong> <?= e(rupiah((float) $cancellation['refund_amount'])) ?></p>
        <p><strong>Status refund:</strong> <?= e($refundLabels[$cancellation['refund_status']] ?? $cancellation['refund_status']) ?></p>
        <?php if (!empty($cancellation['refund_notes'])): ?>
        <p><strong>Catatan:</strong> <?= e($cancellation['refund_notes']) ?></p>
        <?php endif; ?>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>
</div>
</section>
<!-- Logout / Tombol Keluar -->
<div class="pt-2">
    <form method="post"
          action="<?= e(url('auth/logout.php')) ?>"
          onsubmit="return confirm('Apakah Anda yakin ingin keluar dari akun CampRent?');">

        <?= csrf_field() ?>

        <button
            type="submit"
            class="w-full h-12 rounded-xl bg-error-container/60 hover:bg-error-container text-on-error-container font-label-lg text-label-lg flex items-center justify-center gap-2 active:scale-[0.99] transition-all">

            <span class="material-symbols-outlined text-[20px] text-error">logout</span>
            Keluar dari Akun
        </button>

    </form>

    <p class="text-center font-label-sm text-label-sm text-outline mt-3">
        CampRent — Sahabat Petualangan Alam
    </p>
</div>
</div>
</main>
<?php require __DIR__ . '/../includes/layout_user_bottom.php'; ?>
