<?php
/**
 * Staff konfirmasi atau tolak booking berstatus pending.
 * Field POST: csrf, id, decision (confirm|reject), note (wajib untuk reject).
 * Konfirmasi mengecek ulang stok (pending/confirmed/rented yang beririsan menahan stok, booking ini dikecualikan).
 */
require_once __DIR__ . '/../../includes/staff_remaining.php';
remaining_post(['staff', 'admin']);

$pdo = db();
$user = current_user();
$back = ($_POST['source'] ?? '') === 'dashboard'
    ? staff_back('staff/dashboard.php')
    : staff_back('staff/reservasi.php');

if (str_starts_with($back, 'staff/reservasi.php?')) {
    $filters = [];
    parse_str((string) parse_url($back, PHP_URL_QUERY), $filters);
    unset($filters['detail']);
    $back = 'staff/reservasi.php' . ($filters ? '?' . http_build_query($filters) : '');
}

class ReservasiError extends RuntimeException
{
}

try {
    $id = remaining_id();
    $decision = remaining_input('decision');
    $note = remaining_input('note');
    if (!in_array($decision, ['confirm', 'reject'], true)) {
        throw new ReservasiError('Keputusan harus confirm atau reject.');
    }
    if (mb_strlen($note) > 500) {
        throw new ReservasiError('Catatan maksimal 500 karakter.');
    }
    if ($decision === 'reject' && mb_strlen($note) < 3) {
        throw new ReservasiError('Alasan penolakan wajib diisi.');
    }

    // Baca data terbaru setelah memperoleh lock, bukan snapshot lama.
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $pdo->beginTransaction();

    // Urutan lock sama dengan actions/booking/create.php: basecamp dahulu.
    $lookup = $pdo->prepare('SELECT basecamp_id FROM bookings WHERE id = ?');
    $lookup->execute([$id]);
    $basecamp = $lookup->fetchColumn();
    if ($basecamp === false) {
        throw new ReservasiError('Booking tidak ditemukan.');
    }
    $lock = $pdo->prepare('SELECT id, is_active FROM basecamps WHERE id = ? FOR UPDATE');
    $lock->execute([$basecamp]);
    $branch = $lock->fetch();
    if (!$branch) {
        throw new ReservasiError('Basecamp tidak ditemukan.');
    }

    $stmt = $pdo->prepare('SELECT * FROM bookings WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $booking = $stmt->fetch();
    if (!$booking) {
        throw new ReservasiError('Booking tidak ditemukan.');
    }
    if ($booking['booking_status'] !== 'pending') {
        throw new ReservasiError('Hanya booking berstatus pending yang bisa diproses (status saat ini: ' . $booking['booking_status'] . ').');
    }

    if (staff_has_active_cancellation($pdo, $id)) {
        throw new ReservasiError('Periksa pengajuan di menu Pembatalan sebelum memutuskan reservasi ini.');
    }

    if ($decision === 'confirm') {
        if ($booking['end_date'] < date('Y-m-d')) {
            throw new ReservasiError('Masa sewa telah berakhir. Reservasi tidak dapat dikonfirmasi.');
        }
        if ($booking['basecamp_id'] !== $basecamp || !(int) $branch['is_active']) {
            throw new ReservasiError('Basecamp berubah atau tidak aktif.');
        }
        $demand = booking_demand($pdo, $id);
        if (!$demand || min($demand) <= 0) {
            throw new ReservasiError('Kebutuhan alat booking tidak valid.');
        }
        ksort($demand);
        $start = new DateTimeImmutable($booking['start_date']);
        $end = new DateTimeImmutable($booking['end_date']);
        if ($end < $start) {
            throw new ReservasiError('Rentang tanggal booking tidak valid.');
        }
        $stock = $pdo->prepare('SELECT es.total_units, es.unavailable_units, e.name, e.is_active
            FROM equipment_stocks es JOIN equipment e ON e.id = es.equipment_id
            WHERE es.equipment_id = ? AND es.basecamp_id = ? FOR UPDATE');
        $overlap = "b.basecamp_id = ? AND b.id <> ?
            AND b.booking_status IN ('pending','confirmed','rented')
            AND b.start_date <= ? AND b.end_date >= ?";
        $direct = $pdo->prepare("SELECT COALESCE(SUM(bi.quantity),0)
            FROM booking_items bi JOIN bookings b ON b.id = bi.booking_id
            WHERE bi.equipment_id = ? AND $overlap");
        $package = $pdo->prepare("SELECT COALESCE(SUM(bi.quantity * pi.quantity),0)
            FROM booking_items bi JOIN bookings b ON b.id = bi.booking_id
            JOIN package_items pi ON pi.package_id = bi.package_id
            WHERE pi.equipment_id = ? AND $overlap");
        foreach ($demand as $equipmentId => $needed) {
            $stock->execute([$equipmentId, $basecamp]);
            $row = $stock->fetch();
            $stock->closeCursor();
            if (!$row || !(int) $row['is_active']) {
                throw new ReservasiError('Alat tidak tersedia: ' . $equipmentId);
            }
            $usable = (int) $row['total_units'] - (int) $row['unavailable_units'];
            for ($day = $start; $day <= $end; $day = $day->modify('+1 day')) {
                $date = $day->format('Y-m-d');
                $args = [$equipmentId, $basecamp, $id, $date, $date];
                $direct->execute($args);
                $package->execute($args);
                $available = $usable - (int) $direct->fetchColumn() - (int) $package->fetchColumn();
                if ($available < $needed) {
                    throw new ReservasiError($row['name'] . ' pada ' . $date
                        . ': butuh ' . $needed . ', tersedia ' . max(0, $available) . '.');
                }
            }
        }
    }

    $newStatus = $decision === 'confirm' ? 'confirmed' : 'rejected';
    $label = $decision === 'confirm' ? 'Dikonfirmasi' : 'Ditolak';
    $who = $user['full_name'] ?? $user['nama'] ?? 'staff';
    $entry = '[' . date('Y-m-d H:i') . " $label oleh $who]" . ($note !== '' ? " $note" : '');
    $notes = trim(((string) $booking['notes']) . "\n" . $entry);

    $pdo->prepare('UPDATE bookings SET booking_status = ?, notes = ? WHERE id = ?')->execute([$newStatus, $notes, $id]);

    if ($decision === 'confirm') {

        $stmt = $pdo->prepare(
            'SELECT id FROM pickup_records
         WHERE booking_id = ?
         LIMIT 1'
        );

        $stmt->execute([$id]);

        if (!$stmt->fetch()) {

            $pickupCode = 'PU-' . strtoupper(
                bin2hex(random_bytes(16))
            );

            $stmt = $pdo->prepare(
                "INSERT INTO pickup_records (
                booking_id,
                pickup_code,
                pickup_status,
                checklist_confirmed,
                notes
            ) VALUES (?, ?, 'pending', 0, ?)"
            );

            $stmt->execute([
                $id,
                $pickupCode,
                'Kode pickup dibuat saat reservasi dikonfirmasi.'
            ]);

            $pickupId = (int) $pdo->lastInsertId();

            log_action(
                $pdo,
                'pickup.generate',
                'pickup_records',
                $pickupId,
                [],
                [
                    'booking_id' => $id,
                    'pickup_status' => 'pending'
                ]
            );
        }
    }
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

} catch (ReservasiError | DomainException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    staff_flash($e->getMessage(), 'error');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    staff_flash('Terjadi kesalahan pada server.', 'error');
}

redirect($back);