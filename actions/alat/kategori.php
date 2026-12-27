<?php
/**
 * Kategori alat: tambah, ubah nama, aktif/nonaktif, hapus.
 * Field POST: csrf, op (save|delete), id (kosong = baru), name, is_active (opsional).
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

class KategoriError extends RuntimeException
{
}

$op = (string) ($_POST['op'] ?? '');
$id = (int) ($_POST['id'] ?? 0);

try {
    $pdo->beginTransaction();

    if ($op === 'delete') {
        if ($id <= 0) {
            throw new KategoriError('ID kategori tidak valid.');
        }
        $stmt = $pdo->prepare('SELECT name, is_active FROM categories WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $old = $stmt->fetch();
        if (!$old) {
            throw new KategoriError('Kategori tidak ditemukan.');
        }
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM equipment WHERE category_id = ?');
        $stmt->execute([$id]);
        if ((int) $stmt->fetchColumn() > 0) {
            throw new KategoriError('Kategori masih dipakai oleh alat. Nonaktifkan saja, jangan dihapus.');
        }
        $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
        log_action($pdo, 'category.delete', 'categories', $id, $old, null);
        $pdo->commit();
        staff_flash('Kategori dihapus.');

    } elseif ($op === 'save') {
        $name = trim(preg_replace('/\s+/', ' ', (string) ($_POST['name'] ?? '')));
        if ($name === '' || mb_strlen($name) > 100) {
            throw new KategoriError('Nama kategori wajib diisi (maksimal 100 karakter).');
        }
        $isActive = array_key_exists('is_active', $_POST)
            ? (filter_var($_POST['is_active'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0)
            : null;

        if ($id === 0) {
            $active = $isActive ?? 1;
            $pdo->prepare('INSERT INTO categories (name, is_active) VALUES (?, ?)')->execute([$name, $active]);
            $newId = (int) $pdo->lastInsertId();
            log_action($pdo, 'category.create', 'categories', $newId, null, ['name' => $name, 'is_active' => $active]);
            $pdo->commit();
            staff_flash('Kategori ditambahkan.');
        } else {
            $stmt = $pdo->prepare('SELECT name, is_active FROM categories WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            $old = $stmt->fetch();
            if (!$old) {
                throw new KategoriError('Kategori tidak ditemukan.');
            }
            $old['is_active'] = (int) $old['is_active'];
            $new = ['name' => $name, 'is_active' => $isActive ?? $old['is_active']];
            $pdo->prepare('UPDATE categories SET name = ?, is_active = ? WHERE id = ?')->execute([$new['name'], $new['is_active'], $id]);
            log_action($pdo, 'category.update', 'categories', $id, $old, $new);
            $pdo->commit();
            staff_flash('Kategori diperbarui.');
        }

    } else {
        throw new KategoriError('Operasi tidak dikenal.');
    }
} catch (KategoriError $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    staff_flash($e->getMessage(), 'error');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (($e->errorInfo[1] ?? 0) === 1062) {
        staff_flash('Nama kategori sudah dipakai.', 'error');
    } else {
        error_log($e->getMessage());
        staff_flash('Terjadi kesalahan pada server.', 'error');
    }
}

redirect($back);