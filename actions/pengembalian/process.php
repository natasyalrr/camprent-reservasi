<?php
/**
 * Proses pengembalian alat oleh Staff: catat kondisi tiap alat, laporan kerusakan/kehilangan,
 * potong deposit, perbarui stok layak sewa, lalu selesaikan booking.
 *
 * Field POST: csrf, booking_id, notes,
 *   item[<equipment_id>][returned | damaged | missing | condition | notes | damaged_cost | missing_cost]
 * Aturan per alat: returned + missing = jumlah dipinjam; damaged adalah bagian dari returned.
 * condition: Prima | Perlu Cuci | Servis Ringan. Alat yang tidak dikirim dianggap kembali lengkap dan Prima.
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
$back = 'staff/pengembalian.php';

class ReturnFormError extends RuntimeException
{
}

function pengembalian_int($value, string $label): int
{
    $v = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000]]);
    if ($v === false) {
        throw new ReturnFormError("$label harus bilangan bulat 0 atau lebih.");
    }
    return $v;
}

function pengembalian_money($value, string $label): float
{
    if ($value === null || $value === '') {
        return 0.0;
    }
    if (!is_numeric($value) || (float) $value < 0 || (float) $value > 99999999) {
        throw new ReturnFormError("$label tidak valid.");
    }
    return round((float) $value, 2);
}

$bookingId    = (int) ($_POST['booking_id'] ?? 0);
$generalNotes = trim((string) ($_POST['notes'] ?? ''));

try {
    if ($bookingId <= 0) {
        throw new ReturnFormError('ID booking tidak valid.');
    }
    if (mb_strlen($generalNotes) > 1000) {
        throw new ReturnFormError('Catatan maksimal 1000 karakter.');
    }
    $itemsIn = $_POST['item'] ?? [];
    if (!is_array($itemsIn)) {
        throw new ReturnFormError('Format data alat tidak valid.');
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT * FROM bookings WHERE id = ? FOR UPDATE');
    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch();
    if (!$booking) {
        throw new ReturnFormError('Booking tidak ditemukan.');
    }
    if ($booking['booking_status'] !== 'rented') {
        throw new ReturnFormError('Hanya booking berstatus rented yang bisa diproses pengembaliannya (status saat ini: ' . $booking['booking_status'] . ').');
    }
    $stmt = $pdo->prepare('SELECT id FROM returns WHERE booking_id = ?');
    $stmt->execute([$bookingId]);
    if ($stmt->fetch()) {
        throw new ReturnFormError('Pengembalian booking ini sudah tercatat.');
    }

    $demand = booking_demand($pdo, $bookingId);
    if (!$demand) {
        throw new ReturnFormError('Booking ini tidak memiliki item alat.');
    }
    foreach (array_keys($itemsIn) as $eid) {
        if (!isset($demand[$eid])) {
            throw new ReturnFormError("Alat $eid tidak ada di booking ini.");
        }
    }

    /* ---------- Validasi tiap alat ---------- */
    $lines = [];
    $totalCost = 0.0;
    $anyDamaged = false;
    $anyMissing = false;
    $badUnits = 0;

    foreach ($demand as $eid => $expected) {
        $row = $itemsIn[$eid] ?? [];
        if (!is_array($row)) {
            throw new ReturnFormError("Data alat $eid tidak valid.");
        }
        $missing = (isset($row['missing']) && $row['missing'] !== '') ? pengembalian_int($row['missing'], "Jumlah hilang ($eid)") : 0;
        $damaged = (isset($row['damaged']) && $row['damaged'] !== '') ? pengembalian_int($row['damaged'], "Jumlah rusak ($eid)") : 0;
        $returned = (isset($row['returned']) && $row['returned'] !== '')
            ? pengembalian_int($row['returned'], "Jumlah kembali ($eid)")
            : max(0, $expected - $missing);

        if ($returned + $missing !== $expected) {
            throw new ReturnFormError("Alat $eid: kembali ($returned) + hilang ($missing) harus sama dengan jumlah dipinjam ($expected).");
        }
        if ($damaged > $returned) {
            throw new ReturnFormError("Alat $eid: jumlah rusak ($damaged) tidak boleh melebihi yang kembali ($returned).");
        }

        $cond = trim((string) ($row['condition'] ?? 'Prima'));
        if ($cond === '') {
            $cond = 'Prima';
        }
        if (!in_array($cond, ['Prima', 'Perlu Cuci', 'Servis Ringan'], true)) {
            throw new ReturnFormError("Kondisi alat $eid tidak valid.");
        }
        $note = trim((string) ($row['notes'] ?? ''));
        if (mb_strlen($note) > 1000) {
            throw new ReturnFormError("Catatan alat $eid maksimal 1000 karakter.");
        }
        if ($damaged + $missing > 0 && mb_strlen($note) < 3) {
            throw new ReturnFormError("Alat $eid: deskripsi kerusakan atau kehilangan wajib diisi.");
        }

        $damagedCost = pengembalian_money($row['damaged_cost'] ?? null, "Biaya penggantian rusak ($eid)");
        $missingCost = pengembalian_money($row['missing_cost'] ?? null, "Biaya penggantian hilang ($eid)");
        if ($damaged === 0 && $damagedCost > 0) {
            throw new ReturnFormError("Alat $eid: biaya rusak diisi padahal tidak ada unit rusak.");
        }
        if ($missing === 0 && $missingCost > 0) {
            throw new ReturnFormError("Alat $eid: biaya hilang diisi padahal tidak ada unit hilang.");
        }

        $final = ($missing > 0 && $returned === 0) ? 'Hilang' : ($damaged > 0 ? 'Rusak' : $cond);
        $lines[$eid] = [
            'expected' => $expected, 'returned' => $returned, 'damaged' => $damaged, 'missing' => $missing,
            'condition' => $final, 'note' => $note !== '' ? $note : null,
            'damaged_cost' => $damagedCost, 'missing_cost' => $missingCost,
        ];
        $totalCost += $damagedCost + $missingCost;
        $anyDamaged = $anyDamaged || $damaged > 0;
        $anyMissing = $anyMissing || $missing > 0;
        $badUnits += $damaged + $missing;
    }

        /* ---------- Deposit ---------- */
    $stmt = $pdo->prepare(
        "SELECT * FROM deposit_records WHERE booking_id = ? AND deposit_status = 'received' ORDER BY id DESC LIMIT 1 FOR UPDATE"
    );
    $stmt->execute([$bookingId]);
    $deposit = $stmt->fetch();
    $deduction = 0.0;
    $depositRefund = 0.0;
    $depositStatus = null;
    if ($deposit) {
        $depositAmount = (float) $deposit['deposit_amount'];
        $deduction = min($depositAmount, $totalCost);
        $depositRefund = $depositAmount - $deduction;
        $depositStatus = $deduction <= 0 ? 'refunded' : ($depositRefund > 0 ? 'partially_refunded' : 'forfeited');
    }
    $covered = $deposit && $totalCost > 0 && $deduction >= $totalCost;
    $compStatus = $covered ? 'paid' : 'pending';

    /* ---------- Simpan ---------- */
    $returnStatus = 'complete';
    if ($anyMissing && $anyDamaged) {
        $returnStatus = 'partial';
    } elseif ($anyMissing) {
        $returnStatus = 'missing';
    } elseif ($anyDamaged) {
        $returnStatus = 'damaged';
    }

    $pdo->prepare('INSERT INTO returns (booking_id, returned_at, received_by, return_status, notes) VALUES (?, NOW(), ?, ?, ?)')
        ->execute([$bookingId, $user['id'], $returnStatus, $generalNotes !== '' ? $generalNotes : null]);
    $returnId = (int) $pdo->lastInsertId();

    $insItem = $pdo->prepare(
        'INSERT INTO return_items (return_id, equipment_id, quantity_returned, quantity_damaged, quantity_missing, condition_status, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $insDamage = $pdo->prepare(
        "INSERT INTO damage_reports (return_id, equipment_id, damage_type, quantity, description, replacement_amount,
                                     compensation_status, reported_by, resolved_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, IF(? = 'paid', NOW(), NULL))"
    );
    $updStock = $pdo->prepare(
        'UPDATE equipment_stocks SET unavailable_units = LEAST(total_units, unavailable_units + ?)
         WHERE equipment_id = ? AND basecamp_id = ?'
    );
    $insInspect = $pdo->prepare(
        'INSERT INTO equipment_inspections (equipment_id, basecamp_id, condition_status, inspected_on, note, inspector_user_id)
         VALUES (?, ?, ?, CURDATE(), ?, ?)'
    );

    foreach ($lines as $eid => $l) {
        $insItem->execute([$returnId, $eid, $l['returned'], $l['damaged'], $l['missing'], $l['condition'], $l['note']]);
        if ($l['damaged'] > 0) {
            $insDamage->execute([$returnId, $eid, 'damaged', $l['damaged'], $l['note'], $l['damaged_cost'], $compStatus, $user['id'], $compStatus]);
        }
        if ($l['missing'] > 0) {
            $insDamage->execute([$returnId, $eid, 'missing', $l['missing'], $l['note'], $l['missing_cost'], $compStatus, $user['id'], $compStatus]);
        }
        if ($l['damaged'] + $l['missing'] > 0) {
            // Unit rusak/hilang tidak boleh masuk stok layak sewa.
            $updStock->execute([$l['damaged'] + $l['missing'], $eid, $booking['basecamp_id']]);
        }
        if (in_array($l['condition'], ['Perlu Cuci', 'Servis Ringan', 'Rusak'], true)) {
            $insInspect->execute([$eid, $booking['basecamp_id'], $l['condition'], $l['note'], $user['id']]);
        }
    }

    if ($deposit) {
        $pdo->prepare(
            'UPDATE deposit_records SET deduction_amount = ?, refund_amount = ?, deposit_status = ?,
                    refunded_at = NOW(), processed_by = ? WHERE id = ?'
        )->execute([$deduction, $depositRefund, $depositStatus, $user['id'], $deposit['id']]);
    }

    $who = $user['nama'] ?? 'staff';
    $entry = '[' . date('Y-m-d H:i') . " Pengembalian diproses oleh $who]" . ($generalNotes !== '' ? " $generalNotes" : '');
    $pdo->prepare("UPDATE bookings SET booking_status = 'completed', notes = ? WHERE id = ?")
        ->execute([trim(((string) $booking['notes']) . "\n" . $entry), $bookingId]);

    log_action(
        $pdo,
        'return.process',
        'bookings',
        $bookingId,
        ['booking_status' => 'rented'],
        ['booking_status' => 'completed', 'return_id' => $returnId, 'return_status' => $returnStatus,
         'unit_rusak_hilang' => $badUnits, 'total_penggantian' => $totalCost,
         'deposit_status' => $depositStatus, 'potongan_deposit' => $deduction]
    );
    $pdo->commit();

    $msg = 'Pengembalian diproses. Booking selesai.';
    if ($badUnits > 0) {
        $msg .= " Ada $badUnits unit rusak/hilang (total penggantian Rp" . number_format($totalCost, 0, ',', '.') . ').';
    }
    if ($deposit) {
        $msg .= ' Potongan deposit Rp' . number_format($deduction, 0, ',', '.')
              . ', dikembalikan Rp' . number_format($depositRefund, 0, ',', '.') . '.';
    }
    staff_flash($msg);

} catch (ReturnFormError $e) {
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