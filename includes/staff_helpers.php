<?php
/**
 * Helper khusus Staff/Admin (Ani). Dimuat manual: require_once __DIR__ . '/../../includes/staff_helpers.php';
 * Bergantung pada bootstrap.php (e, redirect, current_user) dan db.php.
 */

const UPLOAD_DIR = ROOT_PATH . '/uploads/';

/** Kondisi SQL untuk jumlah dan daftar Siap Ambil. Parameter tunggal: tanggal WIB. */
function staff_ready_pickup_where(): string
{
    return "b.booking_status = 'confirmed' AND b.payment_status = 'paid'
    AND ? BETWEEN b.start_date AND b.end_date
    AND NOT EXISTS (SELECT 1 FROM cancellations c WHERE c.booking_id = b.id
                    AND c.status IN ('pending','approved'))
    AND EXISTS (SELECT 1 FROM pickup_records p WHERE p.booking_id = b.id
                AND p.pickup_status IN ('pending','verified') AND p.pickup_code <> '')";
}

/** Ringkasan seluruh basecamp. Tab status tetap memuat riwayat lengkap. */
function staff_reservation_summary(PDO $pdo, string $date): array
{
    $where = staff_ready_pickup_where();
    $ready = $pdo->prepare("SELECT COUNT(*) FROM bookings b WHERE $where");
    $ready->execute([$date]);
    $readyCount = (int) $ready->fetchColumn();

    // Reservasi yang menunggu pembatalan ditangani di menu Pembatalan.
    $stmt = $pdo->prepare(
        "SELECT COUNT(CASE WHEN b.end_date >= ? THEN 1 END) AS actionable,
                COALESCE(SUM(CASE WHEN b.end_date >= ? THEN b.total_amount ELSE 0 END), 0) AS amount,
                COUNT(CASE WHEN b.end_date < ? THEN 1 END) AS expired
         FROM bookings b
         WHERE b.booking_status = 'pending'
           AND NOT EXISTS (SELECT 1 FROM cancellations c WHERE c.booking_id = b.id
                           AND c.status IN ('pending', 'approved'))"
    );
    $stmt->execute([$date, $date, $date]);
    $pending = $stmt->fetch(PDO::FETCH_ASSOC);

    return [
        'ready' => $readyCount,
        'actionable' => (int) $pending['actionable'],
        'amount' => (float) $pending['amount'],
        'expired' => (int) $pending['expired'],
    ];
}

/* ---------- Flash message ---------- */

function staff_flash(string $message, string $type = 'success'): void
{
    $_SESSION['staff_flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Tujuan redirect setelah aksi: halaman yang sama (lengkap dengan query seperti ?booking=ID)
 * agar pesan validasi tampil di tempat dan Staff tidak perlu memilih ulang data.
 * Hanya menerima Referer same-host dengan berkas yang sama dengan $default.
 */
function staff_back(string $default): string
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $p = $ref !== '' ? parse_url($ref) : false;
    if (!$p || ($p['host'] ?? '') !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
        return $default;
    }
    $base = (string) (parse_url(BASE_URL, PHP_URL_PATH) ?? '');
    $path = ltrim(substr((string) ($p['path'] ?? ''), strlen($base)), '/');
    if ($path !== $default) {
        return $default;
    }
    return $default . (isset($p['query']) && $p['query'] !== '' ? '?' . $p['query'] : '');
}

/** Cetak pesan flash (sekali tampil). Panggil di halaman yang menampilkan hasil aksi. */
function staff_flash_render(): string
{
    $f = $_SESSION['staff_flash'] ?? null;
    unset($_SESSION['staff_flash']);
    if (!$f) {
        return '';
    }
    $cls = $f['type'] === 'error' ? 'bg-red-100 text-red-800 border-red-300' : 'bg-green-100 text-green-800 border-green-300';
    return '<div class="mb-4 px-4 py-3 rounded-lg border ' . $cls . '" role="alert">' . e($f['message']) . '</div>';
}

function staff_reservation_detail_back(): string
{
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $back = staff_back('staff/reservasi.php');
    if (!$id) {
        return $back;
    }
    $query = [];
    parse_str((string) parse_url($back, PHP_URL_QUERY), $query);
    $query['detail'] = $id;
    return 'staff/reservasi.php?' . http_build_query($query) . '#detail-reservasi';
}

/** Dipanggil sesudah baris booking dikunci agar keputusan tidak saling mendahului. */
function staff_has_active_cancellation(PDO $pdo, int $bookingId): bool
{
    $stmt = $pdo->prepare(
        "SELECT id FROM cancellations
         WHERE booking_id = ? AND status IN ('pending', 'approved')
         LIMIT 1 FOR UPDATE"
    );
    $stmt->execute([$bookingId]);
    return $stmt->fetchColumn() !== false;
}

/* ---------- Audit log ---------- */

function log_action(PDO $pdo, string $action, string $entityType, $entityId = null, ?array $old = null, ?array $new = null): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_values, new_values, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        current_user()['id'] ?? null,
        $action,
        $entityType,
        $entityId !== null ? (string) $entityId : null,
        $old !== null ? json_encode($old, JSON_UNESCAPED_UNICODE) : null,
        $new !== null ? json_encode($new, JSON_UNESCAPED_UNICODE) : null,
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}

/* ---------- Slug (ID alat, ID paket, slug artikel) ---------- */

function slugify(string $text, int $maxLength = 70): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = substr(trim($text, '-'), 0, $maxLength);
    return rtrim($text, '-') !== '' ? rtrim($text, '-') : 'item';
}

function unique_slug(PDO $pdo, string $table, string $column, string $base): string
{
    $allowed = ['equipment' => 'id', 'packages' => 'id', 'articles' => 'slug'];
    if (($allowed[$table] ?? null) !== $column) {
        throw new InvalidArgumentException('Tabel atau kolom tidak diizinkan.');
    }
    $base = slugify($base);
    $slug = $base;
    $i = 2;
    $stmt = $pdo->prepare("SELECT 1 FROM `$table` WHERE `$column` = ?");
    while (true) {
        $stmt->execute([$slug]);
        if (!$stmt->fetchColumn()) {
            return $slug;
        }
        $slug = $base . '-' . $i++;
    }
}

/* ---------- Upload gambar aman ---------- */

function save_image(array $file, int $userId, int $maxBytes = 2097152): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new Exception('Upload gagal atau tidak ada file.');
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new Exception('File tidak valid.');
    }
    if ($file['size'] <= 0 || $file['size'] > $maxBytes) {
        throw new Exception('Ukuran file maksimal ' . intdiv($maxBytes, 1048576) . ' MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
        throw new Exception('File bukan gambar JPG, PNG, atau WEBP yang valid.');
    }
    $dir = UPLOAD_DIR . 'images/';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new Exception('Folder upload tidak dapat dibuat.');
    }
    $name = hash('sha256', date('YmdHis') . '|' . $userId . '|' . random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)) {
        throw new Exception('Gagal menyimpan file.');
    }
    return 'uploads/images/' . $name;
}

function delete_upload(?string $relativePath): void
{
    if (!$relativePath || strpos($relativePath, 'uploads/') !== 0) {
        return;
    }
    $full = realpath(ROOT_PATH . '/' . $relativePath);
    $base = realpath(UPLOAD_DIR);
    if ($full && $base && strpos($full, $base) === 0 && is_file($full)) {
        unlink($full);
    }
}

/* ---------- Kebutuhan alat sebuah booking ---------- */

/** [equipment_id => jumlah]. Item paket diuraikan menjadi isi paketnya. */
function booking_demand(PDO $pdo, int $bookingId): array
{
    $demand = [];
    $stmt = $pdo->prepare('SELECT equipment_id, package_id, quantity FROM booking_items WHERE booking_id = ?');
    $stmt->execute([$bookingId]);
    $pkgStmt = $pdo->prepare('SELECT equipment_id, quantity FROM package_items WHERE package_id = ?');
    foreach ($stmt->fetchAll() as $item) {
        $qty = (int) $item['quantity'];
        if ($item['equipment_id'] !== null) {
            $demand[$item['equipment_id']] = ($demand[$item['equipment_id']] ?? 0) + $qty;
        } else {
            $pkgStmt->execute([$item['package_id']]);
            foreach ($pkgStmt->fetchAll() as $pi) {
                $demand[$pi['equipment_id']] = ($demand[$pi['equipment_id']] ?? 0) + $qty * (int) $pi['quantity'];
            }
        }
    }
    return $demand;
}


/** Alat yang stoknya tidak cukup untuk booking ini. Kosong berarti aman. Booking itu sendiri dikecualikan. */
function booking_shortages(PDO $pdo, array $booking): array
{
    $shortages = [];
    $stockStmt = $pdo->prepare(
        'SELECT total_units - unavailable_units FROM equipment_stocks WHERE equipment_id = ? AND basecamp_id = ?'
    );
    $overlap = "b.basecamp_id = ? AND b.booking_status IN ('pending', 'confirmed', 'rented') AND b.id <> ?
                AND b.start_date <= ? AND b.end_date >= ?";
    $direct = $pdo->prepare(
        "SELECT COALESCE(SUM(bi.quantity), 0) FROM booking_items bi
         JOIN bookings b ON b.id = bi.booking_id
         WHERE bi.equipment_id = ? AND $overlap"
    );
    $viaPackage = $pdo->prepare(
        "SELECT COALESCE(SUM(bi.quantity * pi.quantity), 0) FROM booking_items bi
         JOIN package_items pi ON pi.package_id = bi.package_id
         JOIN bookings b ON b.id = bi.booking_id
         WHERE pi.equipment_id = ? AND $overlap"
    );
    $nameStmt = $pdo->prepare('SELECT name FROM equipment WHERE id = ?');

    foreach (booking_demand($pdo, (int) $booking['id']) as $equipmentId => $needed) {
        $stockStmt->execute([$equipmentId, $booking['basecamp_id']]);
        $usable = (int) ($stockStmt->fetchColumn() ?: 0);
        $args = [$equipmentId, $booking['basecamp_id'], $booking['id'], $booking['end_date'], $booking['start_date']];
        $direct->execute($args);
        $viaPackage->execute($args);
        $available = $usable - (int) $direct->fetchColumn() - (int) $viaPackage->fetchColumn();
        if ($available < $needed) {
            $nameStmt->execute([$equipmentId]);
            $shortages[] = [
                'equipment_id' => $equipmentId,
                'name'         => $nameStmt->fetchColumn() ?: $equipmentId,
                'needed'       => $needed,
                'available'    => max(0, $available),
            ];
        }
    }
    return $shortages;
}


/* ---------- Format tampilan (dipakai halaman staff) ---------- */

function bulan_pendek(int $n): string
{
    $b = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return $b[$n] ?? '';
}

/** Inisial dua huruf dari nama: "Raka Mahendra" → "RM". */
function inisial(string $nama): string
{
    $s = '';
    foreach (array_slice(preg_split('/\s+/', trim($nama)), 0, 2) as $p) {
        $s .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $s !== '' ? $s : '?';
}

/** "20 - 22 Des 2026" atau "30 Nov - 2 Des 2026". */
function rentang_tanggal(string $a, string $b): string
{
    $ta = strtotime($a);
    $tb = strtotime($b);
    if (date('Y-n', $ta) === date('Y-n', $tb)) {
        return date('j', $ta) . ' - ' . date('j', $tb) . ' ' . bulan_pendek((int) date('n', $tb)) . ' ' . date('Y', $tb);
    }
    return date('j', $ta) . ' ' . bulan_pendek((int) date('n', $ta)) . ' - ' . date('j', $tb) . ' ' . bulan_pendek((int) date('n', $tb)) . ' ' . date('Y', $tb);
}

/** "24 Nov 14:15 WIB". */
function waktu_pendek(string $dt): string
{
    $t = strtotime($dt);
    return date('j', $t) . ' ' . bulan_pendek((int) date('n', $t)) . ' ' . date('H:i', $t) . ' WIB';
}