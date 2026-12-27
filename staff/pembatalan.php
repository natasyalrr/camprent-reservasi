<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/staff_remaining.php';
require_once __DIR__ . '/../includes/refund_policy.php';
remaining_role(['staff', 'admin']);
$pageTitle = "Pembatalan";
$bodyClass = "bg-surface font-body-md text-on-surface antialiased";
$activeMenu = 'pembatalan';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/staff_helpers.php';

$pdo = db();
$sel = "SELECT c.id, c.reason, c.status, c.refund_amount, c.refund_status, c.refund_notes, c.reviewed_at, c.created_at,
               b.id AS booking_id, b.booking_code, b.renter_name, b.renter_phone, b.start_date, b.end_date,
               b.total_days, b.subtotal, b.total_amount, b.payment_status, u.full_name AS reviewer
        FROM cancellations c
        JOIN bookings b ON b.id = c.booking_id
        LEFT JOIN users u ON u.id = c.reviewed_by";
$pending = $pdo->query("$sel WHERE c.status = 'pending' ORDER BY c.created_at ASC, c.id ASC")->fetchAll();
$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
if (!in_array($status, ['approved', 'rejected'], true)) $status = '';
$where = " WHERE c.status <> 'pending'";
$params = [];
if ($q !== '') {
    $where .= " AND (b.booking_code LIKE ? OR b.renter_name LIKE ?)";
    $params = ['%' . $q . '%', '%' . $q . '%'];
}
if ($status !== '') {
    $where .= ' AND c.status = ?';
    $params[] = $status;
}
$count = $pdo->prepare('SELECT COUNT(*) FROM cancellations c JOIN bookings b ON b.id = c.booking_id' . $where);
$count->execute($params);
$total = (int) $count->fetchColumn();
$perPage = 10;
$pages = max(1, (int) ceil($total / $perPage));
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;
$stmt = $pdo->prepare($sel . $where . " ORDER BY c.reviewed_at DESC, c.id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$history = $stmt->fetchAll();
$pageUrl = fn(int $p): string => url('staff/pembatalan.php?' . http_build_query(['q' => $q, 'status' => $status, 'page' => $p]));

$items = [];
$bookingIds = array_values(array_unique(array_column($pending, 'booking_id')));
if ($bookingIds) {
    $ph = implode(',', array_fill(0, count($bookingIds), '?'));
    $s = $pdo->prepare("SELECT booking_id, item_name, quantity FROM booking_items WHERE booking_id IN ($ph) ORDER BY id");
    $s->execute($bookingIds);
    foreach ($s->fetchAll() as $it) {
        $items[$it['booking_id']][] = $it['quantity'] . 'x ' . $it['item_name'];
    }
}
$payments = [];
if ($bookingIds) {
    $ph = implode(',', array_fill(0, count($bookingIds), '?'));
    $s = $pdo->prepare("SELECT id, booking_id, payment_code, payment_method, amount, payment_status, payment_proof, paid_at, notes FROM payments WHERE booking_id IN ($ph) ORDER BY id");
    $s->execute($bookingIds);
    foreach ($s->fetchAll() as $pay) {
        $payments[$pay['booking_id']][] = $pay;
    }
}
$payMethodTxt = ['bank_transfer' => 'Transfer Bank', 'e_wallet' => 'E-Wallet', 'cash' => 'Tunai', 'dummy' => 'Pembayaran Sandbox'];
$payStatusTxt = ['paid' => 'Lunas', 'pending' => 'Menunggu', 'failed' => 'Gagal', 'refunded' => 'Dikembalikan'];
require_once __DIR__ . '/../includes/payment_proof.php';
// Bukti pembayaran privat: hanya lewat endpoint yang mengecek login & hak akses.
$proofUrl = static function (int $paymentId, ?string $file): ?string {
    if ($file === null || $file === '') return null;
    if (!preg_match('/\.(?:jpe?g|png|webp)$/i', $file)) return null;
    return payment_proof_url($paymentId);
};
$refundTxt = ['processed' => 'Refund selesai (simulasi)', 'pending' => 'Refund menunggu diproses', 'not_required' => 'Tanpa refund'];
require __DIR__ . '/../includes/layout_staff_top.php';
?>
<main class="relative pt-16 min-h-screen bg-surface w-full px-space-xl py-space-xl"><div class="flex flex-col w-full">
  <?= staff_flash_render() ?>
<!-- Top Ambient Banner & Atmosphere -->
<div class="relative w-full rounded-2xl overflow-hidden bg-primary mb-space-lg shadow-sm">
<div class="absolute inset-0 bg-cover bg-center opacity-25 mix-blend-luminosity" data-alt="Panoramic majestic view of Indonesian volcanic peaks rising above a soft sea of sunset clouds, an orange expedition tent perched on a rugged mountain ridge, warm golden dusk glow, ambient wilderness atmosphere matching deep forest greens and earth tones" style="background-image: url('<?= asset('images/tenda-dome.jpg') ?>')"></div>
<div class="relative z-10 p-space-lg md:p-space-xl flex flex-col md:flex-row md:items-center justify-between gap-space-md text-surface">
<div class="max-w-2xl">
<div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-secondary-fixed/20 text-secondary-fixed font-label-sm text-label-sm uppercase tracking-wider mb-space-sm backdrop-blur-sm">
<span class="material-symbols-outlined text-[16px]">policy</span>
          Prosedur Pembatalan Sewa
        </div>
<h1 class="font-headline-lg text-headline-lg font-headline-lg text-surface tracking-tight mb-space-xs">
          Pusat Permohonan &amp; Keputusan Pembatalan Sewa
        </h1>
<p class="font-body-md text-body-md text-secondary-fixed-dim leading-relaxed">
          Refund otomatis 75% dari biaya sewa yang sudah lunas, tanpa refund jika belum membayar.
        </p>
</div>
<!-- Quick Operational Metrics -->
<div class="flex items-center gap-space-md bg-[#1f3d2b]/80 backdrop-blur-md p-space-md rounded-xl border border-secondary/30 shrink-0">
<div class="w-12 h-12 rounded-xl bg-tertiary-container flex items-center justify-center text-on-tertiary-container shadow-sm">
<span class="material-symbols-outlined text-[28px]" style="font-variation-settings: 'FILL' 1;">pending_actions</span>
</div>
<div class="flex flex-col">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary-fixed-dim">Perlu Ditinjau</span>
<div class="flex items-baseline gap-1.5">
<span class="font-headline-md text-headline-md text-tertiary-fixed font-bold"><?= count($pending) ?> Permohonan</span>
<span class="w-2 h-2 rounded-full bg-tertiary-fixed-dim animate-ping"></span>
</div>
<span class="font-label-sm text-label-sm text-surface-container-high/80">Permohonan belum diputuskan</span>
</div>
</div>
</div>
</div>
<!-- Section 1: Active Pending Requests -->
<div class="flex flex-col gap-space-md mb-space-xl">
<div class="flex items-center justify-between">
<div class="flex items-center gap-3">
<h2 class="font-headline-sm text-headline-sm text-on-surface tracking-tight">Menunggu Keputusan Staf</h2>
<span class="px-2.5 py-0.5 rounded-full bg-tertiary-fixed text-on-tertiary-fixed font-label-sm text-label-sm font-bold flex items-center gap-1 shadow-sm">
<span class="w-1.5 h-1.5 rounded-full bg-tertiary animate-pulse"></span>
          <?= count($pending) ?> Antrean
        </span>
</div>
<span class="font-label-sm text-label-sm text-on-surface-variant flex items-center gap-1">
<span class="material-symbols-outlined text-[16px]">sync</span>
        Data saat halaman dimuat
      </span>
</div>
<!-- Active Cards Grid -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-space-lg">
<?php foreach ($pending as $c):
    $its = $items[$c['booking_id']] ?? [];
    $expired = $c['end_date'] < date('Y-m-d');
    $policy = null; $policyError = '';
    try { $policy = refund_policy($c, $payments[$c['booking_id']] ?? []); } catch (DomainException $ex) { $policyError = $ex->getMessage(); }
?>
<div class="flex flex-col bg-surface-container-lowest rounded-xl shadow-sm border border-outline-variant/30 overflow-hidden transition-all duration-300 hover:shadow-md" id="card-cr-<?= (int) $c['id'] ?>">
<div class="px-space-lg py-space-md bg-surface-container-low flex items-center justify-between border-b border-outline-variant/20">
<div class="flex items-center gap-space-sm">
<span class="font-headline-sm text-headline-sm text-primary font-bold tracking-tight"><?= e($c['booking_code']) ?></span>
<span class="px-2.5 py-0.5 rounded-full bg-tertiary-container/20 text-tertiary-container font-label-md text-label-md font-semibold border border-tertiary-container/30 flex items-center gap-1">
<span class="w-1.5 h-1.5 rounded-full bg-tertiary-container"></span>
Menunggu Keputusan
</span>
</div>
<div class="flex items-center gap-1 text-on-surface-variant font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[16px] text-primary">schedule</span>
<span>Diajukan <?= e(waktu_pendek($c['created_at'])) ?></span>
</div>
</div>
<div class="p-space-lg flex flex-col gap-space-md flex-1">
<div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md p-space-md rounded-lg bg-surface-container/50 border border-outline-variant/20">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant">Penyewa Terdaftar</span>
<span class="font-label-lg text-label-lg text-on-surface font-bold mt-0.5"><?= e($c['renter_name']) ?></span>
<a class="font-body-sm text-body-sm text-primary hover:underline flex items-center gap-1 mt-0.5" href="tel:<?= e(preg_replace('/\D+/', '', (string) $c['renter_phone'])) ?>">
<span class="material-symbols-outlined text-[15px]">call</span>
<?= e($c['renter_phone']) ?>
</a>
</div>
<div class="flex flex-col">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant">Jadwal &amp; Biaya Sewa</span>
<span class="font-label-lg text-label-lg text-on-surface mt-0.5"><?= e(rentang_tanggal($c['start_date'], $c['end_date'])) ?> (<?= (int) $c['total_days'] ?> Hari)</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Total: <strong class="text-on-surface font-semibold"><?= e(rupiah((float) $c['total_amount'])) ?></strong> (Sewa <?= e(rupiah((float) $c['subtotal'])) ?>)</span>
</div>
<?php if ($its): ?>
<div class="sm:col-span-2 pt-space-xs border-t border-outline-variant/30 flex flex-wrap items-center gap-2">
<span class="font-label-sm text-label-sm text-on-surface-variant">Alat yang Dipesan:</span>
<?php foreach ($its as $label): ?>
<span class="px-2 py-0.5 rounded-md bg-surface-container-high text-on-surface font-label-sm text-label-sm flex items-center gap-1">
<span class="material-symbols-outlined text-[14px] text-primary">camping</span> <?= e($label) ?>
</span>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>
<div class="flex flex-col gap-space-xs">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant">Pembayaran Tercatat:</span>
<?php $pays = $payments[$c['booking_id']] ?? []; ?>
<?php if (!$pays): ?>
<p class="p-space-sm rounded-lg bg-surface-container-low font-body-sm text-body-sm text-on-surface-variant">Belum ada catatan pembayaran untuk reservasi ini.</p>
<?php endif; ?>
<?php foreach ($pays as $pay): $proof = $proofUrl((int) $pay['id'], $pay['payment_proof']); ?>
<div class="p-space-sm rounded-lg bg-surface-container-low border border-outline-variant/20 flex items-center justify-between gap-space-sm">
<div class="flex flex-col">
<span class="font-label-lg text-label-lg text-on-surface font-semibold"><?= e($pay['payment_code']) ?> &middot; <?= e(rupiah((float) $pay['amount'])) ?></span>
<span class="font-body-sm text-body-sm text-on-surface-variant"><?= e($payMethodTxt[$pay['payment_method']] ?? $pay['payment_method']) ?> &middot; <?= e($payStatusTxt[$pay['payment_status']] ?? $pay['payment_status']) ?><?= $pay['paid_at'] ? ' &middot; ' . e(waktu_pendek($pay['paid_at'])) : '' ?></span>
</div>
<?php if ($proof): ?>
<a href="<?= e($proof) ?>" target="_blank" rel="noopener" class="shrink-0 inline-flex items-center gap-2 text-primary font-label-sm text-label-sm font-bold hover:underline">
<img src="<?= e($proof) ?>" alt="Bukti pembayaran <?= e($pay['payment_code']) ?>" class="w-12 h-12 object-cover rounded-md border border-outline-variant/40" loading="lazy">
<span>Pratinjau Bukti</span>
</a>
<?php else: ?>
<span class="shrink-0 font-label-sm text-label-sm text-on-surface-variant">Bukti belum diunggah</span>
<?php endif; ?>
</div>
<?php endforeach; ?>
</div>
<div class="flex flex-col gap-space-xs">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant">Keterangan Alasan Pelanggan:</span>
<div class="p-space-md rounded-lg bg-surface-container-low border-l-4 border-tertiary-container">
<p class="font-body-md text-body-md text-on-surface italic leading-relaxed">“<?= e($c['reason']) ?>”</p>
</div>
</div>
<form method="post" action="<?= e(url('actions/pembatalan/review.php')) ?>" class="mt-auto pt-space-md border-t border-outline-variant/30 flex flex-col gap-space-sm">
<?= csrf_field() ?>
<input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
<span class="font-label-md text-label-md text-primary font-bold flex items-center gap-1.5 uppercase tracking-wide">
<span class="material-symbols-outlined text-[18px]">gavel</span>
Panel Keputusan &amp; Penyesuaian Dana
</span>
<div class="flex flex-col gap-1 p-3 rounded-lg bg-surface-container-low text-sm">
<?php if ($expired): ?>
<p class="text-error">Masa sewa telah berakhir. Pengajuan hanya dapat ditolak. Tuliskan alasannya di bawah.</p>
<?php elseif ($policy !== null): ?>
<p>Pembayaran diterima: <strong><?= e(refund_rupiah($policy['paid'])) ?></strong></p>
<p>Potongan pembatalan (25% jika lunas): <strong><?= e(refund_rupiah($policy['deduction'])) ?></strong></p>
<p class="font-bold text-primary">Refund otomatis (75% jika lunas): <?= e(refund_rupiah($policy['refund'])) ?></p>
<p>Deposit tidak termasuk refund biaya sewa. Refund diselesaikan melalui riwayat keputusan.</p>
<?php else: ?><p class="text-error"><?= e($policyError) ?></p><?php endif; ?>
</div>
<div class="flex flex-col">
<label class="font-label-sm text-label-sm text-on-surface-variant mb-1">Catatan Keputusan (wajib jika menolak)</label>
<textarea name="note" class="w-full p-2.5 bg-surface-container-lowest border border-outline-variant rounded-lg font-body-sm text-body-sm text-on-surface focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary" rows="2"></textarea>
</div>
<div class="flex items-center gap-space-sm pt-space-xs">
<?php if (!$expired && $policy !== null): ?>
<button name="decision" value="approve" class="flex-1 inline-flex items-center justify-center gap-2 px-space-md py-2.5 rounded-lg bg-primary hover:bg-[#1f3d2b] active:scale-[0.99] text-on-primary font-label-lg text-label-lg shadow-sm transition-all" type="submit">
<span class="material-symbols-outlined text-[18px]">check_circle</span>
Setujui &amp; Catat Refund
</button>
<?php endif; ?>
<button name="decision" value="reject" class="inline-flex items-center justify-center gap-1.5 px-space-md py-2.5 rounded-lg bg-transparent hover:bg-error/10 text-error border border-error/40 font-label-lg text-label-lg transition-colors" type="submit">
<span class="material-symbols-outlined text-[18px]">cancel</span>
Tolak
</button>
</div>
</form>
</div>
</div>
<?php endforeach; ?>
<?php if (!$pending): ?>
<div class="lg:col-span-2 p-space-lg rounded-xl bg-surface-container-lowest border border-outline-variant/30 text-center text-on-surface-variant font-body-md text-body-md">Tidak ada permohonan yang menunggu keputusan.</div>
<?php endif; ?>
</div>
</div>
<!-- Section 2: Audit Trail / Historical Table -->
<div class="flex flex-col bg-surface-container-lowest rounded-xl shadow-sm border border-outline-variant/30 overflow-hidden mb-space-lg">
<!-- Header Tabel -->
<div class="p-space-lg bg-surface-container-low flex flex-col md:flex-row md:items-center justify-between gap-space-md border-b border-outline-variant/20">
<div>
<h3 class="font-headline-sm text-headline-sm text-on-surface tracking-tight">Riwayat Keputusan Pembatalan</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">Audit log resmi keputusan refund, penahanan deposit, dan pembatalan sewa CampRent Nusantara.</p>
</div>
<!-- Quick filters -->
<div class="flex flex-wrap items-center gap-2">
<form method="get" class="flex flex-wrap items-center gap-2">
<div class="relative">
<span class="material-symbols-outlined absolute left-3 top-2.5 text-[18px] text-on-surface-variant">search</span>
<input class="pl-9 pr-3 py-1.5 bg-surface-container-lowest rounded-lg border border-outline-variant/40 w-48 lg:w-64" placeholder="Cari kode/penyewa..." type="search" name="q" value="<?= e($q) ?>">
</div>
<select name="status" class="px-3 py-1.5 bg-surface-container-high rounded-lg">
<option value="">Semua Status</option>
<option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>Disetujui</option>
<option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
</select>
<button type="submit" class="px-3 py-1.5 bg-primary text-on-primary rounded-lg">Cari</button>
<a class="px-3 py-1.5 rounded-lg bg-surface-container-high" href="<?= e(url('staff/pembatalan.php')) ?>">Reset</a>
</form>

<button class="inline-flex items-center gap-1 px-3 py-1.5 bg-surface-container-high rounded-lg font-label-sm text-label-sm text-on-surface hover:bg-surface-variant transition-colors"
type="button"
onclick="window.location.href='<?= e(url('actions/laporan/export.php?type=pembatalan')) ?>'">
<span class="material-symbols-outlined text-[16px]">download</span>
<span>Ekspor CSV</span>
</button>
</div>
</div>
<!-- Responsive Table -->
<div class="overflow-x-auto">
<table class="w-full text-left border-collapse">
<thead>
<tr class="border-b border-outline-variant/30 bg-surface-container-high/40">
<th class="py-space-sm px-space-md font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant">Kode Booking</th>
<th class="py-space-sm px-space-md font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant">Nama Penyewa</th>
<th class="py-space-sm px-space-md font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant">Alasan Pembatalan</th>
<th class="py-space-sm px-space-md font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant">Status Keputusan</th>
<th class="py-space-sm px-space-md font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant">Catatan Staf Logistik</th>
<th class="py-space-sm px-space-md font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant">Nominal Refund</th>
<th class="py-space-sm px-space-md font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant">Petugas &amp; Waktu</th>
</tr>
</thead>
<tbody class="divide-y divide-outline-variant/20 font-body-sm text-body-sm">
<?php foreach ($history as $h): $ok = $h['status'] === 'approved'; ?>
<tr class="hover:bg-surface-container-low/60 transition-colors">
<td class="py-space-md px-space-md font-label-md text-label-md font-bold text-primary"><?= e($h['booking_code']) ?></td>
<td class="py-space-md px-space-md font-label-md text-label-md text-on-surface">
<div class="flex flex-col">
<span class="font-bold"><?= e($h['renter_name']) ?></span>
<span class="font-label-sm text-label-sm text-on-surface-variant"><?= e($h['renter_phone']) ?></span>
</div>
</td>
<td class="py-space-md px-space-md text-on-surface-variant max-w-xs"><span class="line-clamp-2"><?= e($h['reason']) ?></span></td>
<td class="py-space-md px-space-md whitespace-nowrap">
<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full <?= $ok ? 'bg-secondary-fixed text-on-secondary-fixed' : 'bg-error-container text-on-error-container' ?> font-label-sm text-label-sm font-bold">
<span class="material-symbols-outlined text-[14px]"><?= $ok ? 'check' : 'close' ?></span>
<?= $ok ? 'Disetujui' : 'Ditolak' ?>
</span>
</td>
<td class="py-space-md px-space-md text-on-surface max-w-xs">
<div class="flex flex-col">
<span class="<?= $ok ? 'text-secondary' : 'text-error' ?> font-medium"><?= e($refundTxt[$h['refund_status']] ?? $h['refund_status']) ?></span>
<?php if ($h['refund_notes']): ?><span class="font-label-sm text-label-sm text-on-surface-variant"><?= e($h['refund_notes']) ?></span><?php endif; ?>
</div>
</td>
<td class="py-space-md px-space-md font-label-md text-label-md font-bold text-primary whitespace-nowrap"><?= e(refund_rupiah(dummy_payment_cents((string)$h['refund_amount']))) ?>
<?php if ($ok && $h['refund_status'] === 'pending' && (float)$h['refund_amount'] > 0): ?>
<form method="post" action="<?= e(url('actions/pembatalan/review.php')) ?>" class="mt-2" onsubmit="return confirm('Catat penyelesaian refund simulasi ini?');">
<?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$h['id'] ?>">
<button name="decision" value="process_refund" type="submit" class="px-3 py-2 bg-primary text-on-primary rounded-lg text-sm">Selesaikan Refund (Simulasi)</button>
</form>
<?php endif; ?></td>
<td class="py-space-md px-space-md text-on-surface-variant whitespace-nowrap">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm text-on-surface font-semibold"><?= e($h['reviewer'] ?? '-') ?></span>
<span class="font-label-sm text-label-sm text-outline"><?= $h['reviewed_at'] ? e(waktu_pendek($h['reviewed_at'])) : '-' ?></span>
</div>
</td>
</tr>
<?php endforeach; ?>
<?php if (!$history): ?>
<tr><td colspan="7" class="py-8 text-center text-on-surface-variant font-body-md text-body-md">Belum ada keputusan pembatalan.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
<!-- Table Pagination Footer -->
<div class="px-space-lg py-space-sm bg-surface-container-low flex items-center justify-between border-t border-outline-variant/20 font-label-sm text-label-sm text-on-surface-variant">
<span>Menampilkan <?= $total ? $offset + 1 : 0 ?>–<?= $offset + count($history) ?> dari <?= $total ?> keputusan pembatalan</span>
<div class="flex items-center gap-1">
<?php if ($page > 1): ?>
<a class="px-3 py-1 rounded-md bg-surface-container" href="<?= e($pageUrl($page - 1)) ?>">Sebelumnya</a>
<?php endif; ?>
<span class="px-3 py-1 rounded-md bg-primary text-on-primary font-bold"><?= $page ?> / <?= $pages ?></span>
<?php if ($page < $pages): ?>
<a class="px-3 py-1 rounded-md bg-surface-container" href="<?= e($pageUrl($page + 1)) ?>">Selanjutnya</a>
<?php endif; ?>
</div>
</div>
</div>

</div></main>
<?php require __DIR__ . '/../includes/layout_staff_bottom.php'; ?>
