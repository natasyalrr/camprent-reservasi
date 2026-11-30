<?php
/**
 * Staff konfirmasi atau tolak booking berstatus pending.
 * Field POST: csrf, id, decision (confirm|reject), note (wajib untuk reject).
 * Konfirmasi mengecek ulang stok (pending/confirmed/rented yang beririsan menahan stok, booking ini dikecualikan).
 */
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/staff_helpers.php';
require_role(['staff', 'admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
    http_response_code(400);
    exit('Permintaan tidak valid.');
}

$pdo  = db();
$user = current_user();
$back = 'staff/reservasi.php';

class ReservasiError extends RuntimeException
{
}

$id       = (int) ($_POST['id'] ?? 0);
$decision = (string) ($_POST['decision'] ?? '');
$note     = trim((string) ($_POST['note'] ?? ''));

try {
    if ($id <= 0) {
        throw new ReservasiError('ID booking tidak valid.');
    }
    if (!in_array($decision, ['confirm', 'reject'], true)) {
        throw new ReservasiError('Keputusan harus confirm atau reject.');
    }
    if (mb_strlen($note) > 500) {
        throw new ReservasiError('Catatan maksimal 500 karakter.');
    }
    if ($decision === 'reject' && mb_strlen($note) < 3) {
        throw new ReservasiError('Alasan penolakan wajib diisi.');
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT * FROM bookings WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $booking = $stmt->fetch();
    if (!$booking) {
        throw new ReservasiError('Booking tidak ditemukan.');
    }
    if ($booking['booking_status'] !== 'pending') {
        throw new ReservasiError('Hanya booking berstatus pending yang bisa diproses (status saat ini: ' . $booking['booking_status'] . ').');
    }

    if ($decision === 'confirm') {
        // Kunci stok basecamp agar dua konfirmasi bersamaan tidak sama-sama lolos.
        $pdo->prepare('SELECT equipment_id FROM equipment_stocks WHERE basecamp_id = ? FOR UPDATE')->execute([$booking['basecamp_id']]);
        $shortages = booking_shortages($pdo, $booking);
        if ($shortages) {
            $parts = [];
            foreach ($shortages as $s) {
                $parts[] = $s['name'] . ' (butuh ' . $s['needed'] . ', tersedia ' . $s['available'] . ')';
            }
            throw new ReservasiError('Stok tidak cukup untuk mengonfirmasi booking ini: ' . implode('; ', $parts) . '.');
        }
    }

    $newStatus = $decision === 'confirm' ? 'confirmed' : 'rejected';
    $label     = $decision === 'confirm' ? 'Dikonfirmasi' : 'Ditolak';
    $who       = $user['nama'] ?? 'staff';
    $entry     = '[' . date('Y-m-d H:i') . " $label oleh $who]" . ($note !== '' ? " $note" : '');
    $notes     = trim(((string) $booking['notes']) . "\n" . $entry);

    $pdo->prepare('UPDATE bookings SET booking_status = ?, notes = ? WHERE id = ?')->execute([$newStatus, $notes, $id]);
    log_action(
        $pdo,
        'booking.' . $decision,
        'bookings',
        $id,
        ['booking_status' => 'pending'],
        ['booking_status' => $newStatus, 'note' => $note !== '' ? $note : null]
    );
    $pdo->commit();

    staff_flash($decision === 'confirm' ? 'Booking dikonfirmasi.' : 'Booking ditolak.');

} catch (ReservasiError $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    staff_flash($e->getMessage(), 'error');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    staff_flash('Terjadi kesalahan pada server.', 'error');
}

redirect($back);