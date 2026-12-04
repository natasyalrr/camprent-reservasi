<?php
/**
 * Tandai klaim kerusakan/kehilangan sebagai lunas atau dibebaskan.
 * Field POST: csrf, id (damage_reports.id), decision (paid|waived). Membebaskan klaim hanya untuk Admin.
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

class KlaimError extends RuntimeException
{
}

$id       = (int) ($_POST['id'] ?? 0);
$decision = (string) ($_POST['decision'] ?? '');

try {
    if ($id <= 0 || !in_array($decision, ['paid', 'waived'], true)) {
        throw new KlaimError('Data klaim tidak valid.');
    }
    if ($decision === 'waived' && ($user['role'] ?? '') !== 'admin') {
        throw new KlaimError('Hanya Admin yang dapat membebaskan klaim.');
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT id, compensation_status, replacement_amount FROM damage_reports WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $claim = $stmt->fetch();
    if (!$claim) {
        throw new KlaimError('Klaim tidak ditemukan.');
    }
    if ($claim['compensation_status'] !== 'pending') {
        throw new KlaimError('Klaim ini sudah diselesaikan (' . $claim['compensation_status'] . ').');
    }

    $pdo->prepare('UPDATE damage_reports SET compensation_status = ?, resolved_at = NOW() WHERE id = ?')->execute([$decision, $id]);
    log_action($pdo, 'compensation.' . $decision, 'damage_reports', $id,
        ['compensation_status' => 'pending'],
        ['compensation_status' => $decision, 'replacement_amount' => (float) $claim['replacement_amount']]);
    $pdo->commit();

    staff_flash($decision === 'paid' ? 'Pembayaran ganti rugi dikonfirmasi.' : 'Klaim dibebaskan.');

} catch (KlaimError $e) {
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