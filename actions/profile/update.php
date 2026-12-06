<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/profile.php';

// Hanya pengguna dengan role user.
require_role(['user']);

// Hanya menerima permintaan POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode permintaan tidak diizinkan.');
}

// Perlindungan terhadap CSRF.
if (
    !is_string($_POST['csrf'] ?? null) ||
    !csrf_verify()
) {
    http_response_code(400);
    exit('Sesi formulir tidak valid.');
}

// Nama field disesuaikan dengan frontend profil.
$fullName = is_string(
    $_POST['nama_lengkap'] ?? null
) ? trim($_POST['nama_lengkap']) : '';

$phone = is_string(
    $_POST['no_wa'] ?? null
) ? trim($_POST['no_wa']) : '';

try {

    profile_update(
        $fullName,
        $phone
    );

    profile_flash(
        true,
        'Perubahan profil berhasil disimpan.'
    );

} catch (DomainException $e) {

    profile_flash(
        false,
        $e->getMessage()
    );

} catch (Throwable $e) {

    error_log(
        'Pembaruan profil gagal: '
        . $e->getMessage()
    );

    profile_flash(
        false,
        'Profil gagal diperbarui. Silakan coba lagi.'
    );
}

redirect('user/profil.php');
