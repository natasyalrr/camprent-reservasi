<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/**
 * Mengambil profil pengguna yang sedang login.
 */
function profile_get(): array
{
    $user = current_user();

    if (
        !$user ||
        ($user['role'] ?? '') !== 'user' ||
        (int) ($user['id'] ?? 0) <= 0
    ) {
        throw new DomainException(
            'Silakan login sebagai pengguna.'
        );
    }

    $stmt = db()->prepare("
        SELECT
            id,
            full_name,
            email,
            phone,
            role,
            created_at,
            updated_at
        FROM users
        WHERE id = ?
          AND role = 'user'
          AND is_active = 1
        LIMIT 1
    ");

    $stmt->execute([$user['id']]);

    $profile = $stmt->fetch();

    if (!$profile) {
        throw new DomainException(
            'Profil pengguna tidak ditemukan.'
        );
    }

    return $profile;
}

/**
 * Validasi nama lengkap dan nomor telepon.
 */
function profile_validate(
    string $fullName,
    string $phone
): array {
    $fullName = trim($fullName);

    $phone = preg_replace(
        '/[\s-]/',
        '',
        trim($phone)
    );

    if (
        mb_strlen($fullName) < 3 ||
        mb_strlen($fullName) > 100
    ) {
        throw new DomainException(
            'Nama lengkap harus 3–100 karakter.'
        );
    }

    if (!preg_match(
        '/^(\+62|62|0)8\d{7,12}$/',
        $phone
    )) {
        throw new DomainException(
            'Nomor WhatsApp tidak valid.'
        );
    }

    return [
        'full_name' => $fullName,
        'phone' => $phone
    ];
}

/**
 * Memperbarui profil milik pengguna sendiri.
 *
 * Email, password, role, dan status akun
 * tidak dapat diubah melalui fungsi ini.
 */
function profile_update(
    string $fullName,
    string $phone
): array {
    $profile = profile_get();

    $data = profile_validate(
        $fullName,
        $phone
    );

    $stmt = db()->prepare("
        UPDATE users
        SET full_name = ?,
            phone = ?
        WHERE id = ?
          AND role = 'user'
          AND is_active = 1
    ");

    $stmt->execute([
        $data['full_name'],
        $data['phone'],
        $profile['id']
    ]);

    // Ambil ulang data setelah pembaruan.
    $updated = profile_get();

    // Sinkronisasi nama pada sesi login.
    $_SESSION['user']['nama'] =
        $updated['full_name'];

    $_SESSION['user']['phone'] =
        $updated['phone'];

    $_SESSION['user']['email'] =
        $updated['email'];

    return $updated;
}

/**
 * Menyimpan pesan hasil pembaruan profil.
 */
function profile_flash(
    bool $success,
    string $message
): void {
    $_SESSION['profile_flash'] = [
        'success' => $success,
        'message' => $message
    ];
}

/**
 * Mengambil pesan sekali tampil.
 */
function profile_flash_get(): ?array
{
    $flash = $_SESSION['profile_flash'] ?? null;

    unset($_SESSION['profile_flash']);

    return $flash;
}
