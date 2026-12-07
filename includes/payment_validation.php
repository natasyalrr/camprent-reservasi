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
function dummy_payment_candidate(array $booking, array $payments, bool $hasCancellation): array
{
    if ($booking['booking_status'] !== 'confirmed' || $booking['payment_status'] !== 'pending') {
        throw new DomainException('Reservasi harus sudah dikonfirmasi dan pembayaran masih pending.');
    }
    if ($hasCancellation) {
        throw new DomainException('Selesaikan pengajuan pembatalan terlebih dahulu.');
    }
    if ($booking['end_date'] < date('Y-m-d')) {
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
