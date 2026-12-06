<?php
/**
 * Menampilkan bukti pembayaran setelah cek login + hak akses.
 *   <img src="<?= e(payment_proof_url((int) $p['id'])) ?>">
 *
 *  - belum login        -> redirect ke login
 *  - staff / admin      -> boleh semua
 *  - user               -> hanya bukti booking miliknya
 *  - lainnya / tak ada  -> 404 (sama, agar ID tidak bisa ditebak)
 */
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/payment_proof.php';
require_login();

function proof_not_found(): never
{
    http_response_code(404);
    exit('Bukti pembayaran tidak ditemukan.');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    proof_not_found();
}

$user = current_user();
$st = db()->prepare(
    'SELECT p.payment_proof, b.user_id
       FROM payments p
       JOIN bookings b ON b.id = p.booking_id
      WHERE p.id = ? LIMIT 1'
);
$st->execute([$id]);
$row = $st->fetch();
if (!$row || empty($row['payment_proof'])) {
    proof_not_found();
}

$isStaff = in_array($user['role'], ['staff', 'admin'], true);
if (!$isStaff && (int) $row['user_id'] !== (int) $user['id']) {
    proof_not_found();
}

// basename: data lama bisa berbentuk "uploads/images/xxx.jpg"; hanya nama file yang dipakai.
$name = basename((string) $row['payment_proof']);
if (!preg_match('/^[A-Za-z0-9._-]+$/', $name)) {
    proof_not_found();
}
$base = realpath(PROOF_DIR);
$path = $base ? realpath($base . '/' . $name) : false;
if ($path === false || !str_starts_with($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) {
    proof_not_found();
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true)) {
    proof_not_found();
}

session_write_close();
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="bukti-' . $id . '.' . pathinfo($name, PATHINFO_EXTENSION) . '"');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
