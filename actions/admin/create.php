<?php
require_once __DIR__ . '/../../includes/staff_remaining.php';

remaining_post(['admin']);

remaining_run('admin/akun.php', function (PDO $pdo): string {

    $name = remaining_input('full_name');
    $email = strtolower(remaining_input('email'));
    $phone = remaining_input('phone');
    $role = remaining_input('role');
    $active = remaining_input('is_active');
    $password = $_POST['password'] ?? '';

    // Validasi input.
    if ($name === '' || mb_strlen($name) > 100) {
        throw new DomainException('Nama lengkap tidak valid.');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new DomainException('Email tidak valid.');
    }

    if (!in_array($role, ['user', 'staff', 'admin'], true)) {
        throw new DomainException('Role tidak valid.');
    }

    if (!in_array($active, ['0', '1'], true)) {
        throw new DomainException('Status akun tidak valid.');
    }

    if (!is_string($password) ||
        strlen($password) < 8 ||
        strlen($password) > 72 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password) ||
        !preg_match('/[^A-Za-z0-9]/', $password)) {

        throw new DomainException(
            'Password minimal 8 karakter dan harus mengandung huruf besar, huruf kecil, angka, serta simbol.'
        );
    }

    if ($phone !== '' &&
        !preg_match('/^[0-9+\-\s]{8,20}$/', $phone)) {

        throw new DomainException('Nomor telepon tidak valid.');
    }

    // Pastikan Admin masih aktif.
    $admins = $pdo->query(
        "SELECT id FROM users
         WHERE role='admin' AND is_active=1
         ORDER BY id FOR UPDATE"
    )->fetchAll(PDO::FETCH_COLUMN);

    if (!in_array(
        (int) current_user()['id'],
        array_map('intval', $admins),
        true
    )) {
        throw new DomainException('Hak Admin tidak aktif.');
    }

    // Cek email duplikat.
    $stmt = $pdo->prepare(
        'SELECT id FROM users WHERE email = ?'
    );

    $stmt->execute([$email]);

    if ($stmt->fetch()) {
        throw new DomainException('Email sudah terdaftar.');
    }

    // Simpan password dalam bentuk hash.
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare(
        'INSERT INTO users
        (full_name, email, phone, password_hash, role, is_active)
        VALUES (?, ?, ?, ?, ?, ?)'
    );

    $stmt->execute([
        $name,
        $email,
        $phone,
        $hash,
        $role,
        (int) $active
    ]);

    $id = (int) $pdo->lastInsertId();

    // Catat aktivitas tanpa menyimpan password.
    log_action(
        $pdo,
        'user.create',
        'users',
        $id,
        null,
        [
            'full_name' => $name,
            'role' => $role,
            'is_active' => (int) $active
        ]
    );

    return 'Akun baru berhasil ditambahkan.';
});
