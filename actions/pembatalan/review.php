<?php
/**
 * Staff approve/reject pembatalan.
 * approved → booking cancelled, stok lepas otomatis.
 * rejected → booking tetap berjalan.
 * Refund, deposit, dan aktivitas tercatat di audit_logs.
 *
 * Field POST: csrf, id, decision (approve|reject|process_refund),
 * note. Nominal refund dihitung server.
 */

require_once __DIR__ . '/../../includes/staff_remaining.php';
require_once __DIR__ . '/../../includes/refund_policy.php';

remaining_post(['staff', 'admin']);

$pdo  = db();
$user = current_user();
$back = staff_back('staff/pembatalan.php');

function review_fail(string $message, string $back): never
{
    staff_flash($message, 'error');
    redirect($back);
}

try {
    $id = remaining_id();
    $decision = remaining_input('decision');
    $note = remaining_input('note');

} catch (DomainException $e) {
    review_fail($e->getMessage(), $back);
}

// Validasi input.
if ($id <= 0) {
    review_fail('ID pembatalan tidak valid.', $back);
}

if (!in_array($decision, ['approve', 'reject', 'process_refund'], true)) {
    review_fail('Keputusan tidak valid.', $back);
}

if (mb_strlen($note) > 500) {
    review_fail('Catatan maksimal 500 karakter.', $back);
}

if ($decision === 'reject' && mb_strlen($note) < 3) {
    review_fail('Alasan penolakan wajib diisi.', $back);
}

try {

    $pdo->beginTransaction();

    $abort = function (string $message) use ($pdo, $back): never {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        review_fail($message, $back);
    };

    // ==========================================
    // PERBAIKAN URUTAN DATABASE LOCKING
    // ==========================================

    // Cari booking yang terkait dengan pembatalan.
    $stmt = $pdo->prepare(
        'SELECT booking_id FROM cancellations WHERE id = ?'
    );

    $stmt->execute([$id]);
    $bookingId = $stmt->fetchColumn();

    if ($bookingId === false) {
        $abort('Pengajuan pembatalan tidak ditemukan.');
    }

    // Lock booking terlebih dahulu.
    // Konsisten dengan pengajuan pembatalan User
    // dan proses serah terima pickup Staff.
    $stmt = $pdo->prepare(
        'SELECT * FROM bookings WHERE id = ? FOR UPDATE'
    );

    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch();

    if (!$booking) {
        $abort('Booking tidak ditemukan.');
    }

    // Lock dan baca ulang data pembatalan terbaru.
    $stmt = $pdo->prepare(
        'SELECT * FROM cancellations WHERE id = ? FOR UPDATE'
    );

    $stmt->execute([$id]);
    $cancel = $stmt->fetch();

    if (!$cancel) {
        $abort('Pengajuan pembatalan tidak ditemukan.');
    }

    // Pastikan relasi pembatalan masih sama.
    if ((int) $cancel['booking_id'] !== (int) $bookingId) {
        $abort('Relasi pembatalan berubah.');
    }

    // Penyelesaian refund adalah keputusan terpisah, bukan persetujuan ulang.
    if ($decision === 'process_refund') {
        $stmt = $pdo->prepare("SELECT id FROM cancellations WHERE booking_id = ? AND status = 'approved' AND id <> ? FOR UPDATE");
        $stmt->execute([$bookingId, $id]);
        if ($stmt->fetchColumn() !== false) $abort('Ada lebih dari satu pembatalan disetujui. Periksa data sebelum refund.');
        $stmt = $pdo->prepare('SELECT * FROM payments WHERE booking_id = ? FOR UPDATE');
        $stmt->execute([$bookingId]);
        $settlement = refund_completion($booking, $cancel, $stmt->fetchAll());
        $pdo->prepare("UPDATE cancellations SET refund_status = 'processed' WHERE id = ?")
            ->execute([$id]);
        // Pertahankan status paid untuk refund parsial (75%).
        if ($settlement['full']) {
            $pdo->prepare("UPDATE bookings SET payment_status = 'refunded' WHERE id = ?")->execute([$bookingId]);
            $pdo->prepare("UPDATE payments SET payment_status = 'refunded' WHERE booking_id = ? AND payment_status = 'paid'")->execute([$bookingId]);
        }
        log_action($pdo, 'cancellation.refund_processed', 'cancellations', $id,
            ['refund_status'=>'pending'],
            ['refund_status'=>'processed', 'refund_amount'=>refund_decimal($settlement['refund']), 'booking_id'=>(int)$bookingId]);
        $pdo->commit();
        staff_flash('Penyelesaian refund tercatat (simulasi).');
        redirect($back);
    }

    // Cegah keputusan pembatalan berulang.
    if ($cancel['status'] !== 'pending') {
        $abort(
            'Pengajuan ini sudah diputuskan (' .
            $cancel['status'] . ').'
        );
    }

    // ==========================================
    // PROSES PEMBATALAN
    // ==========================================

    $who   = $user['nama'] ?? 'staff';
    $stamp = date('Y-m-d H:i');

    // Proses penolakan pembatalan.
    if ($decision === 'reject') {

        $pdo->prepare(
            "UPDATE cancellations
             SET status = 'rejected',
                 refund_amount = 0,
                 refund_status = 'not_required',
                 refund_notes = ?,
                 reviewed_by = ?,
                 reviewed_at = NOW()
             WHERE id = ?"
        )->execute([
            $note,
            $user['id'],
            $id
        ]);

        $pdo->prepare(
            'UPDATE bookings SET notes = ? WHERE id = ?'
        )->execute([
            trim(
                ((string) $booking['notes']) .
                "\n[$stamp Pembatalan ditolak oleh $who] $note"
            ),
            $booking['id']
        ]);

        log_action(
            $pdo,
            'cancellation.reject',
            'cancellations',
            $id,
            [
                'status' => 'pending'
            ],
            [
                'status' => 'rejected',
                'note' => $note,
                'booking_id' => (int) $booking['id']
            ]
        );

        $pdo->commit();

        staff_flash(
            'Pembatalan ditolak. Booking tetap berjalan.'
        );

        redirect($back);
    }

    // ==========================================
    // PROSES PERSETUJUAN PEMBATALAN
    // ==========================================

    if ($booking['end_date'] < date('Y-m-d')) {
        $abort('Pembatalan tidak dapat disetujui karena masa sewa telah berakhir.');
    }
    if (!in_array(
        $booking['booking_status'],
        ['pending', 'confirmed'],
        true
    )) {
        $abort(
            'Booking berstatus ' .
            $booking['booking_status'] .
            ' tidak dapat dibatalkan.'
        );
    }

    // Hitung ulang dari data yang dikunci; abaikan nominal dari browser.
    $stmt = $pdo->prepare('SELECT * FROM payments WHERE booking_id = ? FOR UPDATE');
    $stmt->execute([$bookingId]);
    $policy = refund_policy($booking, $stmt->fetchAll());
    $refund = refund_decimal($policy['refund']);
    $refundStatus = $policy['refund'] === 0 ? 'not_required' : 'pending';
    $paymentStatus = $booking['payment_status'];

    // Simpan persetujuan pembatalan.
    $pdo->prepare(
        "UPDATE cancellations
         SET status = 'approved',
             refund_amount = ?,
             refund_status = ?,
             refund_notes = ?,
             reviewed_by = ?,
             reviewed_at = NOW()
         WHERE id = ?"
    )->execute([
        $refund,
        $refundStatus,
        $note !== '' ? $note : null,
        $user['id'],
        $id
    ]);

    $entry =
        "[$stamp Pembatalan disetujui oleh $who]" .
        ($note !== '' ? " $note" : '');

    // Ubah status booking menjadi cancelled.
    // Stok tersedia kembali karena booking cancelled
    // tidak lagi diperhitungkan sebagai booking aktif.
    $pdo->prepare(
        "UPDATE bookings
         SET booking_status = 'cancelled',
             payment_status = ?,
             notes = ?
         WHERE id = ?"
    )->execute([
        $paymentStatus,
        trim(
            ((string) $booking['notes']) .
            "\n" . $entry
        ),
        $booking['id']
    ]);

    // Deposit terpisah dari refund sewa.
    // Jangan tandai dikembalikan sebelum
    // pengembalian deposit diverifikasi.
    $stmt = $pdo->prepare(
        "SELECT id
         FROM deposit_records
         WHERE booking_id = ?
         AND deposit_status = 'received'
         FOR UPDATE"
    );

    $stmt->execute([$booking['id']]);

    $hasDeposit = (bool) $stmt->fetchColumn();

    // Catat aktivitas pada audit log.
    log_action(
        $pdo,
        'cancellation.approve',
        'cancellations',
        $id,
        [
            'status' => 'pending',
            'booking_status' => $booking['booking_status']
        ],
        [
            'status' => 'approved',
            'booking_status' => 'cancelled',
            'booking_id' => (int) $booking['id'],
            'refund_amount' => $refund,
            'refund_policy_percent' => 75,
            'deduction_amount' => refund_decimal($policy['deduction']),
            'refund_status' => $refundStatus,
            'deposit_requires_review' => $hasDeposit
        ]
    );

    // Simpan seluruh perubahan.
    $pdo->commit();

    staff_flash(
        'Pembatalan disetujui. Booking dibatalkan dan stok dilepas.' .
        ($hasDeposit
            ? ' Deposit masih perlu diselesaikan secara terpisah.'
            : '') .
        ($refundStatus === 'pending'
            ? ' Refund masih menunggu penyelesaian simulasi.'
            : '')
    );

    redirect($back);

} catch (DomainException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    review_fail($e->getMessage(), $back);
} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    review_fail(
        'Terjadi kesalahan pada server.',
        $back
    );
}
