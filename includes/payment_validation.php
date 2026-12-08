<?php
/** Validasi pembayaran simulasi saja; tidak ada transfer uang. */
declare(strict_types=1);

function dummy_payment_cents(string $amount): int
{
    if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $amount)) {
        throw new DomainException('Nominal pembayaran tidak valid.');
    }
    $parts = explode('.', $amount, 2);
    return (int)$parts[0] * 100 + (int)str_pad($parts[1] ?? '', 2, '0');
}

/** Pemeriksaan yang sama untuk tampilan dan transaksi, tanpa mengubah data. */
function dummy_payment_candidate(array $booking, array $payments, bool $hasCancellation, bool $allowExpired = false): array
{
    if ($booking['booking_status'] !== 'confirmed' || $booking['payment_status'] !== 'pending') {
        throw new DomainException('Reservasi harus sudah dikonfirmasi dan pembayaran masih pending.');
    }
    if ($hasCancellation) {
        throw new DomainException('Selesaikan pengajuan pembatalan terlebih dahulu.');
    }
    if (!$allowExpired && $booking['end_date'] < date('Y-m-d')) {
        throw new DomainException('Jadwal sewa telah berakhir.');
    }
    if (count($payments) !== 1 || $payments[0]['payment_method'] !== 'dummy' || $payments[0]['payment_status'] !== 'pending') {
        throw new DomainException('Hanya satu record pembayaran dummy pending yang dapat divalidasi.');
    }
    $total = dummy_payment_cents((string)$booking['total_amount']);
    if ($total <= 0 || dummy_payment_cents((string)$payments[0]['amount']) !== $total) {
        throw new DomainException('Nominal pembayaran tidak sesuai total reservasi.');
    }
    return $payments[0];
}

/** Metadata sandbox di notes; hanya action server yang boleh menulis marker ini.
 * payment_method tetap dummy agar tidak mengklaim transaksi bank/QRIS nyata.
 */
function dummy_payment_submission(array $payment): ?array
{
    if (($payment['payment_method'] ?? '') !== 'dummy') return null;
    $lines = preg_split('/\r?\n/', (string)($payment['notes'] ?? ''));
    foreach (array_reverse($lines) as $line) {
        if (preg_match('/^CAM PRENT SANDBOX V1\|(submitted|rejected|approved)\|(transfer|qris)\|([a-f0-9]{32})\|(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})$/D', $line, $m)) {
            return ['state'=>$m[1], 'method'=>$m[2], 'token'=>$m[3], 'at'=>$m[4]];
        }
    }
    return null;
}
function dummy_payment_note(array $payment, string $state, string $method, string $token): string
{
    if (!in_array($state, ['submitted','rejected','approved'], true) || !in_array($method, ['transfer','qris'], true) || !preg_match('/^[a-f0-9]{32}$/D', $token)) {
        throw new DomainException('Data konfirmasi simulasi tidak valid.');
    }
    return trim((string)($payment['notes'] ?? '') . "\nCAM PRENT SANDBOX V1|$state|$method|$token|" . date('Y-m-d H:i:s'));
}
function dummy_payment_method_label(string $method): string
{
    return ['transfer'=>'Transfer Bank (simulasi)', 'qris'=>'QRIS (simulasi)'][$method] ?? 'Dummy';
}
function dummy_payment_awaiting(array $payments): bool
{
    foreach ($payments as $p) {
        if (($p['payment_status'] ?? '') === 'pending' && (dummy_payment_submission($p)['state'] ?? '') === 'submitted') return true;
    }
    return false;
}
function dummy_payment_require_submission(array $payment, string $token): array
{
    $meta = dummy_payment_submission($payment);
    if (($meta['state'] ?? '') !== 'submitted' || !hash_equals($meta['token'], $token)) {
        throw new DomainException('Konfirmasi User belum tersedia atau sudah berubah. Muat ulang halaman.');
    }
    return $meta;
}
function dummy_payment_display_label(array $booking, array $payments): string
{
    if (in_array($booking['booking_status'], ['cancelled','rejected'], true) && in_array($booking['payment_status'], ['pending','unpaid'], true)) return 'Tidak perlu dibayar';
    if ($booking['payment_status'] === 'pending') {
        if (dummy_payment_awaiting($payments)) return 'Menunggu Verifikasi Staff';
        if (count($payments) === 1 && (dummy_payment_submission($payments[0])['state'] ?? '') === 'rejected') return 'Konfirmasi Pembayaran Ditolak';
    }
    return ['unpaid'=>'Belum Dibayar','pending'=>'Menunggu Pembayaran','paid'=>'Lunas','refunded'=>'Dana Dikembalikan'][$booking['payment_status']] ?? $booking['payment_status'];
}

/** Cegah pengajuan ganda dan hanya izinkan pengajuan ulang setelah ditolak. */
function dummy_payment_require_new_submission(array $payment): void
{
    $state = dummy_payment_submission($payment)['state'] ?? null;
    if ($state !== null && $state !== 'rejected') throw new DomainException('Konfirmasi sudah dikirim atau telah diselesaikan.');
}
