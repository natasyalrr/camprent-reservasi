<?php
/**
 * payment_proof.php — penyimpanan & URL bukti pembayaran (PRIVAT).
 *
 * File disimpan di storage/payment-proofs/ (ditolak oleh .htaccess, tidak bisa dibuka lewat URL).
 * Satu-satunya jalan untuk melihatnya: actions/pembayaran/bukti.php (cek login + hak akses).
 * Kolom payments.payment_proof hanya berisi NAMA FILE, mis. "3f9a....jpg".
 */
declare(strict_types=1);

if (!defined('PROOF_DIR')) {
    define('PROOF_DIR', ROOT_PATH . '/storage/payment-proofs');
}

/** URL aman untuk <img src> / <a href>. */
function payment_proof_url(int $paymentId): string
{
    return url('actions/pembayaran/bukti.php?id=' . $paymentId);
}

/**
 * Simpan upload bukti ke folder privat. Pakai ini MENGGANTIKAN save_image() untuk bukti.
 * @return string nama file (simpan ke payments.payment_proof)
 * @throws Exception jika file tidak valid
 */
function save_payment_proof(array $file, int $userId, int $maxBytes = 5242880): string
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
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
    if (!isset($allowed[$mime])) {
        throw new Exception('Bukti harus berupa JPG, PNG, WEBP, atau PDF.');
    }
    if ($mime !== 'application/pdf' && @getimagesize($file['tmp_name']) === false) {
        throw new Exception('File gambar tidak valid.');
    }
    if (!is_dir(PROOF_DIR) && !mkdir(PROOF_DIR, 0755, true)) {
        throw new Exception('Folder penyimpanan bukti tidak dapat dibuat.');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], PROOF_DIR . '/' . $name)) {
        throw new Exception('Gagal menyimpan file.');
    }
    return $name;
}
