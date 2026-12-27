<?php
/**
 * Hapus alat. Jika sudah pernah dipakai (booking, paket, pengembalian, kerusakan, inspeksi),
 * alat hanya DINONAKTIFKAN (is_active = 0); jika belum pernah dipakai, dihapus permanen.
 * Field POST: csrf, id
 */
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/staff_helpers.php';
require_once __DIR__ . '/../../includes/staff_remaining.php';
remaining_role(['staff', 'admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
    http_response_code(400);
    exit('Permintaan tidak valid.');
}

$pdo  = db();
$back = staff_back('staff/alat.php');
$id   = trim((string) ($_POST['id'] ?? ''));

if ($id === '') {
    staff_flash('ID alat tidak valid.', 'error');
    redirect($back);
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT id, sku, name, image_path FROM equipment WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $old = $stmt->fetch();
    if (!$old) {
        $pdo->rollBack();
        staff_flash('Alat tidak ditemukan.', 'error');
        redirect($back);
    }

    $used = false;
    foreach (['booking_items', 'package_items', 'return_items', 'damage_reports', 'equipment_inspections'] as $table) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `$table` WHERE equipment_id = ?");
        $stmt->execute([$id]);
        if ((int) $stmt->fetchColumn() > 0) {
            $used = true;
            break;
        }
    }

    if ($used) {
        $pdo->prepare('UPDATE equipment SET is_active = 0 WHERE id = ?')->execute([$id]);
        log_action($pdo, 'equipment.deactivate', 'equipment', $id, ['is_active' => 1], ['is_active' => 0]);
        $pdo->commit();
        staff_flash('Alat sudah pernah dipakai, jadi dinonaktifkan (tidak dihapus).');
    } else {
        $pdo->prepare('DELETE FROM equipment_stocks WHERE equipment_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM equipment WHERE id = ?')->execute([$id]); // checklist ikut terhapus (CASCADE)
        log_action($pdo, 'equipment.delete', 'equipment', $id, ['sku' => $old['sku'], 'name' => $old['name']], null);
        $pdo->commit();
        delete_upload($old['image_path']);
        staff_flash('Alat dihapus.');
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    staff_flash('Terjadi kesalahan pada server.', 'error');
}

redirect($back);