<?php
/**
 * Tambah/ubah alat + stok per basecamp (equipment_stocks) + checklist serah terima + gambar.
 * Field POST (multipart/form-data): csrf, id, sku, name, category_id, brand, daily_rate, weight_kg,
 *   capacity_label, weather_rating, dimensions, material, description, is_active, image (file),
 *   stock[basecamp_id][total_units], stock[basecamp_id][unavailable_units], checklist (satu item per baris).
 * id kosong = alat baru (ID dibuat otomatis dari nama). Basecamp/checklist yang tidak dikirim dibiarkan.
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
$user = current_user();
$back = staff_back('staff/alat.php');

class AlatFormError extends RuntimeException
{
}

function alat_text($value, int $max, string $label, bool $required = false): ?string
{
    if ($value !== null && !is_scalar($value)) {
        throw new AlatFormError("$label tidak valid.");
    }
    $value = trim((string) ($value ?? ''));
    if ($value === '') {
        if ($required) {
            throw new AlatFormError("$label wajib diisi.");
        }
        return null;
    }
    if (mb_strlen($value) > $max) {
        throw new AlatFormError("$label maksimal $max karakter.");
    }
    return $value;
}

$newImage = null;
$message  = '';

try {
    /* ---------- Validasi ---------- */
    $id         = alat_text($_POST['id'] ?? null, 80, 'ID');
    $name       = alat_text($_POST['name'] ?? null, 180, 'Nama alat', true);
    $sku        = strtoupper((string) alat_text($_POST['sku'] ?? null, 32, 'SKU', true));
    $brand      = alat_text($_POST['brand'] ?? null, 120, 'Merek', true);
    $capacity   = alat_text($_POST['capacity_label'] ?? null, 120, 'Kapasitas');
    $weather    = alat_text($_POST['weather_rating'] ?? null, 180, 'Ketahanan cuaca');
    $dimensions = alat_text($_POST['dimensions'] ?? null, 220, 'Dimensi');
    $material   = alat_text($_POST['material'] ?? null, 250, 'Bahan');
    $descr      = alat_text($_POST['description'] ?? null, 5000, 'Deskripsi');

    if (!preg_match('/^[A-Z0-9-]{3,32}$/', $sku)) {
        throw new AlatFormError('SKU hanya boleh huruf, angka, dan tanda hubung (3-32 karakter).');
    }
    $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($categoryId === false) {
        throw new AlatFormError('Kategori wajib dipilih.');
    }
    $rate = $_POST['daily_rate'] ?? null;
    if (!is_numeric($rate) || (float) $rate <= 0 || (float) $rate > 99999999) {
        throw new AlatFormError('Tarif harian harus berupa angka lebih dari 0.');
    }
    $rate = round((float) $rate, 2);

    $weight = $_POST['weight_kg'] ?? null;
    if ($weight === null || $weight === '') {
        $weight = null;
    } elseif (!is_numeric($weight) || (float) $weight < 0 || (float) $weight > 99999) {
        throw new AlatFormError('Berat tidak valid.');
    } else {
        $weight = round((float) $weight, 3);
    }

    $isActive = array_key_exists('is_active', $_POST)
        ? (filter_var($_POST['is_active'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0)
        : null;

    $stmt = $pdo->prepare('SELECT is_active FROM categories WHERE id = ?');
    $stmt->execute([$categoryId]);
    $cat = $stmt->fetch();
    if (!$cat || !$cat['is_active']) {
        throw new AlatFormError('Kategori tidak ditemukan atau nonaktif.');
    }

    // Stok per basecamp
    $basecampIds = $pdo->query('SELECT id FROM basecamps')->fetchAll(PDO::FETCH_COLUMN);
    $stockIn = $_POST['stock'] ?? null;
    if ($stockIn !== null && !is_array($stockIn)) {
        throw new AlatFormError('Format stok tidak valid.');
    }
    foreach ($stockIn ?? [] as $bc => $row) {
        if (!in_array((string) $bc, $basecampIds, true) || !is_array($row)) {
            throw new AlatFormError("Basecamp tidak valid: $bc");
        }
        $t = filter_var($row['total_units'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000]]);
        if ($t === false) {
            throw new AlatFormError("Stok total basecamp $bc harus bilangan bulat 0 atau lebih.");
        }
        if (isset($row['unavailable_units']) && $row['unavailable_units'] !== '') {
            $u = filter_var($row['unavailable_units'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($u === false || $u > $t) {
                throw new AlatFormError("Unit tidak layak sewa basecamp $bc tidak boleh melebihi stok total.");
            }
        }
    }

    // Checklist serah terima (satu item per baris)
    $checklist = null;
    if (array_key_exists('checklist', $_POST)) {
        if (!is_string($_POST['checklist'])) {
            throw new AlatFormError('Format checklist tidak valid.');
        }
        $checklist = array_values(array_filter(array_map('trim', preg_split('/\R/', $_POST['checklist'])), fn($t) => $t !== ''));
        if (count($checklist) > 30) {
            throw new AlatFormError('Checklist maksimal 30 item.');
        }
        foreach ($checklist as $t) {
            if (mb_strlen($t) > 255) {
                throw new AlatFormError('Tiap item checklist maksimal 255 karakter.');
            }
        }
    }

    // Gambar
    if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try {
            $newImage = save_image($_FILES['image'], (int) $user['id']);
        } catch (Exception $e) {
            throw new AlatFormError($e->getMessage());
        }
    }

    /* ---------- Simpan ---------- */
    $pdo->beginTransaction();
    $oldImage = null;

    if ($id === null) {
        $isNew = true;
        $id = unique_slug($pdo, 'equipment', 'id', $name);
        $pdo->prepare(
            'INSERT INTO equipment (id, sku, name, category_id, brand, daily_rate, weight_kg, capacity_label,
                                    weather_rating, dimensions, material, image_path, description, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$id, $sku, $name, $categoryId, $brand, $rate, $weight, $capacity, $weather,
                    $dimensions, $material, $newImage, $descr, $isActive ?? 1]);
        $old = null;
    } else {
        $isNew = false;
        $stmt = $pdo->prepare('SELECT * FROM equipment WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $old = $stmt->fetch();
        if (!$old) {
            throw new AlatFormError('Alat tidak ditemukan.');
        }
        $oldImage = $old['image_path'];

// Pertahankan spesifikasi lama jika field tidak dikirim oleh form.
$weight = array_key_exists('weight_kg', $_POST)
    ? $weight : $old['weight_kg'];

$capacity = array_key_exists('capacity_label', $_POST)
    ? $capacity : $old['capacity_label'];

$weather = array_key_exists('weather_rating', $_POST)
    ? $weather : $old['weather_rating'];

$dimensions = array_key_exists('dimensions', $_POST)
    ? $dimensions : $old['dimensions'];

$material = array_key_exists('material', $_POST)
    ? $material : $old['material'];
        $pdo->prepare(
            'UPDATE equipment SET sku = ?, name = ?, category_id = ?, brand = ?, daily_rate = ?, weight_kg = ?,
                    capacity_label = ?, weather_rating = ?, dimensions = ?, material = ?, image_path = ?,
                    description = ?, is_active = ?
             WHERE id = ?'
        )->execute([$sku, $name, $categoryId, $brand, $rate, $weight, $capacity, $weather, $dimensions,
                    $material, $newImage ?? $oldImage, $descr, $isActive ?? (int) $old['is_active'], $id]);
    }

    // Stok per basecamp
    $existing = [];
    $stmt = $pdo->prepare('SELECT basecamp_id, unavailable_units FROM equipment_stocks WHERE equipment_id = ?');
    $stmt->execute([$id]);
    foreach ($stmt->fetchAll() as $r) {
        $existing[$r['basecamp_id']] = (int) $r['unavailable_units'];
    }
    $upsert = $pdo->prepare(
        'INSERT INTO equipment_stocks (equipment_id, basecamp_id, total_units, unavailable_units)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE total_units = VALUES(total_units), unavailable_units = VALUES(unavailable_units)'
    );
    $finalStocks = [];
    foreach ($basecampIds as $bc) {
        $row = $stockIn[$bc] ?? null;
        if ($row === null && !$isNew) {
            continue; // saat ubah, basecamp yang tidak dikirim dibiarkan
        }
        $total = $row !== null ? (int) $row['total_units'] : 0;
        $unavailable = (isset($row['unavailable_units']) && $row['unavailable_units'] !== '')
            ? (int) $row['unavailable_units']
            : ($existing[$bc] ?? 0);
        if ($unavailable > $total) {
            throw new AlatFormError("Unit tidak layak sewa basecamp $bc ($unavailable) melebihi stok total ($total).");
        }
        $upsert->execute([$id, $bc, $total, $unavailable]);
        $finalStocks[$bc] = ['total_units' => $total, 'unavailable_units' => $unavailable];
    }

    // Checklist serah terima
    if ($checklist !== null) {
        $pdo->prepare('DELETE FROM equipment_checklists WHERE equipment_id = ?')->execute([$id]);
        $ins = $pdo->prepare('INSERT INTO equipment_checklists (equipment_id, item_text, sort_order) VALUES (?, ?, ?)');
        foreach ($checklist as $i => $text) {
            $ins->execute([$id, $text, $i + 1]);
        }
    }

    log_action(
        $pdo,
        $isNew ? 'equipment.create' : 'equipment.update',
        'equipment',
        $id,
        $old ? ['sku' => $old['sku'], 'name' => $old['name'], 'category_id' => (int) $old['category_id'],
                'daily_rate' => (float) $old['daily_rate'], 'is_active' => (int) $old['is_active']] : null,
        ['sku' => $sku, 'name' => $name, 'category_id' => $categoryId, 'daily_rate' => $rate,
         'is_active' => $isActive ?? ($old ? (int) $old['is_active'] : 1), 'stocks' => $finalStocks]
    );

    $pdo->commit();

    if ($newImage !== null && $oldImage !== null) {
        delete_upload($oldImage); // hanya menghapus file di uploads/, gambar bawaan seed aman
    }
    staff_flash($isNew ? 'Alat ditambahkan.' : 'Alat diperbarui.');

} catch (AlatFormError $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    delete_upload($newImage);
    staff_flash($e->getMessage(), 'error');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    delete_upload($newImage);
    if (($e->errorInfo[1] ?? 0) === 1062) {
        staff_flash('SKU sudah dipakai alat lain.', 'error');
    } else {
        error_log($e->getMessage());
        staff_flash('Terjadi kesalahan pada server.', 'error');
    }
}

redirect($back);