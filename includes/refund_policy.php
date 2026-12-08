<?php
/** Kebijakan pembatalan: pembayaran penuh, refund 75%, deposit terpisah. */
declare(strict_types=1);
require_once __DIR__ . '/payment_validation.php';

function refund_paid_cents(array $payments): int
{
    $sum = 0;
    foreach ($payments as $p) {
        if ($p['payment_status'] === 'paid') {
            $sum += dummy_payment_cents((string)$p['amount']);
        }
    }
    return $sum;
}

function refund_policy(array $booking, array $payments): array
{
    $total = dummy_payment_cents((string)$booking['total_amount']);
    $paid = refund_paid_cents($payments);
    if (dummy_payment_awaiting($payments)) {
        throw new DomainException('Selesaikan verifikasi pembayaran terlebih dahulu.');
    }
    if ($booking['payment_status'] === 'paid') {
        if ($total <= 0 || $paid !== $total) {
            throw new DomainException('Nominal pembayaran lunas tidak sesuai total booking. Periksa data pembayaran.');
        }
    } elseif (!in_array($booking['payment_status'], ['unpaid','pending'], true) || $paid !== 0) {
        throw new DomainException('Status pembayaran tidak konsisten. Periksa data pembayaran.');
    }
    // Pembulatan half-up ke dua desimal, tanpa aritmetika float.
    $refund = intdiv($paid * 3 + 2, 4);
    return ['paid'=>$paid, 'refund'=>$refund, 'deduction'=>$paid-$refund];
}

function refund_decimal(int $cents): string
{
    return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
}

function refund_rupiah(int $cents): string
{
    return 'Rp' . number_format(intdiv($cents,100), 0, ',', '.') . ($cents % 100 ? sprintf(',%02d', $cents % 100) : '');
}

/** Penyelesaian mengikuti nominal yang disetujui, termasuk riwayat lama. */
function refund_completion(array $booking, array $cancel, array $payments): array
{
    if ($booking['booking_status'] !== 'cancelled' || $cancel['status'] !== 'approved' || $cancel['refund_status'] !== 'pending') {
        throw new DomainException('Refund tidak dalam status menunggu penyelesaian.');
    }
    $refund = dummy_payment_cents((string)$cancel['refund_amount']);
    $paid = refund_paid_cents($payments);
    $total = dummy_payment_cents((string)$booking['total_amount']);
    if ($booking['payment_status'] !== 'paid' || $refund <= 0 || $refund > min($paid, $total)) {
        throw new DomainException('Nominal atau status refund tidak sesuai catatan pembayaran.');
    }
    return ['refund'=>$refund, 'full'=>$refund === $paid];
}
