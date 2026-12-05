<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/admin_account_data.php';

remaining_role(['admin']);

$pageTitle = "Manajemen Akun";
$bodyClass = "bg-surface font-body-md text-on-surface antialiased";
$activeMenu = 'akun';

$users = admin_account_data();

$currentId = (int) current_user()['id'];

$totalUsers = count($users);

$totalAdmin = count(array_filter(
    $users,
    fn($u) => $u['role'] === 'admin'
));

$totalStaff = count(array_filter(
    $users,
    fn($u) => $u['role'] === 'staff'
));

$totalCustomer = count(array_filter(
    $users,
    fn($u) => $u['role'] === 'user'
));

$totalActive = count(array_filter(
    $users,
    fn($u) => (int) $u['is_active'] === 1
));

$totalInactive = $totalUsers - $totalActive;

$q = is_string($_GET['q'] ?? null)
    ? trim($_GET['q']) : '';

$role = is_string($_GET['role'] ?? null)
    ? $_GET['role'] : '';

$status = is_string($_GET['status'] ?? null)
    ? $_GET['status'] : '';

$filteredUsers = array_filter(
    $users,
    function ($u) use ($q, $role, $status) {

        $matchSearch =
            $q === '' ||
            mb_stripos($u['full_name'], $q) !== false ||
            mb_stripos($u['email'], $q) !== false ||
            mb_stripos((string) $u['phone'], $q) !== false;

        $matchRole =
            $role === '' ||
            $u['role'] === $role;

        $matchStatus =
            $status === '' ||
            (string) $u['is_active'] === $status;

        return $matchSearch &&
            $matchRole &&
            $matchStatus;
    }
);

$roleLabels = [
    'admin' => 'Administrator',
    'staff' => 'Staff Operasional',
    'user' => 'Pelanggan'
];

require __DIR__ . '/../includes/layout_staff_top.php';
?>

<main class="w-full pt-16 bg-surface min-h-[calc(100vh-4rem)] p-space-lg">

<div class="flex flex-col w-full gap-space-lg">

<?= staff_flash_render() ?>

<!-- Page Header -->

<div class="flex flex-col lg:flex-row lg:items-end justify-between gap-space-md">

    <div class="flex flex-col gap-2">

        <div class="inline-flex items-center gap-2 text-primary font-label-sm uppercase tracking-wider">

            <span class="material-symbols-outlined">
                admin_panel_settings
            </span>

            Administrasi &amp; Hak Akses

        </div>

        <h1 class="font-headline-lg text-headline-lg text-on-surface">
            Manajemen Akun &amp; Otorisasi
        </h1>

        <p class="font-body-md text-body-md text-on-surface-variant">
            Kelola akun Administrator, Staff Operasional,
            dan pelanggan CampRent.
        </p>

    </div>

</div>

<!-- Statistics -->

<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-space-md">

    <?php
    $stats = [
        ['Total Akun', $totalUsers, 'group'],
        ['Administrator', $totalAdmin, 'admin_panel_settings'],
        ['Staff Operasional', $totalStaff, 'badge'],
        ['Pelanggan', $totalCustomer, 'person']
    ];
    ?>

    <?php foreach ($stats as $stat): ?>

    <div class="p-space-lg rounded-xl bg-surface-container-lowest shadow-sm">

        <div class="flex items-center justify-between">

            <div>

                <span class="font-label-sm text-label-sm uppercase text-on-surface-variant">
                    <?= e($stat[0]) ?>
                </span>

                <div class="font-headline-lg text-headline-lg text-on-surface mt-1">
                    <?= (int) $stat[1] ?>
                </div>

            </div>

            <div class="w-11 h-11 rounded-xl bg-secondary-container text-primary flex items-center justify-center">

                <span class="material-symbols-outlined">
                    <?= e($stat[2]) ?>
                </span>

            </div>

        </div>

    </div>

    <?php endforeach; ?>

</div>

<!-- Active Summary -->

<div class="flex flex-wrap items-center gap-space-md">

    <span class="px-3 py-2 rounded-full bg-secondary-container text-on-secondary-container">

        <?= $totalActive ?> Akun Aktif

    </span>

    <span class="px-3 py-2 rounded-full bg-error-container text-on-error-container">

        <?= $totalInactive ?> Akun Nonaktif

    </span>

</div>

<!-- Filter Toolbar -->

<div class="p-space-md rounded-xl bg-surface-container-lowest shadow-sm flex flex-wrap items-center justify-between gap-space-md">

    <form method="get"
        class="flex flex-wrap items-center gap-2 flex-1">

        <input
            class="h-11 px-4 rounded-lg bg-surface-container-low text-on-surface flex-1"
            type="search"
            name="q"
            value="<?= e($q) ?>"
            placeholder="Cari nama, email, telepon..."
        />

        <select name="role"
            class="h-11 px-3 rounded-lg bg-surface-container-low text-on-surface">

            <option value="">Semua Role</option>

            <?php foreach ($roleLabels as $key => $label): ?>

            <option value="<?= e($key) ?>"
                <?= $role === $key ? 'selected' : '' ?>>

                <?= e($label) ?>

            </option>

            <?php endforeach; ?>

        </select>

        <select name="status"
            class="h-11 px-3 rounded-lg bg-surface-container-low text-on-surface">

            <option value="">Semua Status</option>

            <option value="1"
                <?= $status === '1' ? 'selected' : '' ?>>
                Aktif
            </option>

            <option value="0"
                <?= $status === '0' ? 'selected' : '' ?>>
                Nonaktif
            </option>

        </select>

        <button type="submit"
            class="h-11 px-4 rounded-lg bg-secondary-container text-on-secondary-container">

            Cari

        </button>

        <a href="<?= e(url('admin/akun.php')) ?>"
            class="h-11 px-4 rounded-lg bg-surface-container flex items-center">

            Reset

        </a>

    </form>

    <!-- Export -->

    <div class="flex flex-wrap items-center gap-2">

        <button
            class="h-11 px-4 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface font-label-md text-label-md flex items-center gap-2 transition-colors"
            type="button"
            onclick="window.location.href='<?= e(url('actions/laporan/export.php?type=akun')) ?>'">

            <span class="material-symbols-outlined text-[18px]">
                download
            </span>

            Ekspor Data (.CSV)

        </button>

        <button
            class="h-11 px-5 rounded-lg bg-primary text-on-primary flex items-center gap-2 shadow-sm"
            type="button"
            onclick="openCreateAccount()">

            <span class="material-symbols-outlined">
                person_add
            </span>

            Tambah Akun Baru

        </button>

    </div>

</div>

<!-- User Data Table -->

<div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden">

<div class="overflow-x-auto">

<table class="w-full text-left border-collapse">

<thead>

<tr class="bg-surface-container-low text-on-surface-variant font-label-sm text-label-sm uppercase">

    <th class="py-3.5 px-space-md">
        Pengguna &amp; Kontak
    </th>

    <th class="py-3.5 px-space-md">
        Peran &amp; Otorisasi
    </th>

    <th class="py-3.5 px-space-md">
        Status Akun
    </th>

    <th class="py-3.5 px-space-md">
        Tanggal Terdaftar
    </th>

    <th class="py-3.5 px-space-md">
        Terakhir Diperbarui
    </th>

    <th class="py-3.5 px-space-md text-right">
        Aksi
    </th>

</tr>

</thead>

<tbody class="divide-y divide-surface-container font-body-sm text-body-sm">

<?php foreach ($filteredUsers as $u): ?>

<tr class="hover:bg-surface-container-low/50 transition-colors">

    <!-- User -->

    <td class="py-3.5 px-space-md">

        <div class="flex items-center gap-3">

            <div class="w-10 h-10 rounded-full bg-primary/10 text-primary flex items-center justify-center font-semibold shrink-0">

                <?= e(mb_strtoupper(mb_substr($u['full_name'], 0, 2))) ?>

            </div>

            <div class="flex flex-col min-w-0">

                <span class="font-semibold text-on-surface">

                    <?= e($u['full_name']) ?>

                    <?php if ((int) $u['id'] === $currentId): ?>

                    <span class="text-primary text-xs">
                        (Anda)
                    </span>

                    <?php endif; ?>

                </span>

                <span class="text-on-surface-variant text-xs">
                    <?= e($u['email']) ?>
                </span>

                <span class="text-on-surface-variant text-xs">
                    <?= e($u['phone'] ?? '-') ?>
                </span>

            </div>

        </div>

    </td>

    <!-- Role -->

    <td class="py-3.5 px-space-md whitespace-nowrap">

        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-label-sm text-label-sm
            <?= $u['role'] === 'admin'
                ? 'bg-primary-container text-on-primary-container'
                : 'bg-surface-container text-on-surface' ?>">

            <?= e($roleLabels[$u['role']] ?? $u['role']) ?>

        </span>

    </td>

    <!-- Status -->

    <td class="py-3.5 px-space-md whitespace-nowrap">

        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-label-sm text-label-sm
            <?= (int) $u['is_active'] === 1
                ? 'bg-secondary-container text-on-secondary-container'
                : 'bg-error-container text-on-error-container' ?>">

            <span class="w-1.5 h-1.5 rounded-full bg-current"></span>

            <?= (int) $u['is_active'] === 1
                ? 'Aktif'
                : 'Nonaktif' ?>

        </span>

    </td>

    <!-- Created -->

    <td class="py-3.5 px-space-md whitespace-nowrap">

        <?= e(date('d M Y', strtotime($u['created_at']))) ?>

    </td>

    <!-- Updated -->

    <td class="py-3.5 px-space-md whitespace-nowrap">

        <?= !empty($u['updated_at'])
            ? e(date('d M Y H:i', strtotime($u['updated_at'])))
            : '-' ?>

    </td>

    <!-- Actions -->

    <td class="py-3.5 px-space-md text-right whitespace-nowrap">

        <?php if ((int) $u['id'] !== $currentId): ?>

        <div class="inline-flex items-center gap-2">

            <button
                class="p-2 rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-primary"
                title="Ubah Role dan Status"
                type="button"
                data-user="<?= e(json_encode($u, JSON_INVALID_UTF8_SUBSTITUTE)) ?>"
                onclick="editAccount(JSON.parse(this.dataset.user))">

                <span class="material-symbols-outlined text-[18px]">
                    edit
                </span>

            </button>

            <form
                method="post"
                action="<?= e(url('actions/admin/user.php')) ?>"
                onsubmit="return confirm('Yakin ingin mengubah status akun ini?')">

                <?= csrf_field() ?>

                <input type="hidden"
                    name="id"
                    value="<?= (int) $u['id'] ?>">

                <input type="hidden"
                    name="role"
                    value="<?= e($u['role']) ?>">

                <input type="hidden"
                    name="is_active"
                    value="<?= (int) $u['is_active'] === 1 ? '0' : '1' ?>">

                <button
                    type="submit"
                    class="p-2 rounded-lg <?= (int) $u['is_active'] === 1
                        ? 'text-error hover:bg-error-container'
                        : 'text-primary hover:bg-secondary-container' ?>"
                    title="<?= (int) $u['is_active'] === 1
                        ? 'Nonaktifkan Akun'
                        : 'Aktifkan Akun' ?>">

                    <span class="material-symbols-outlined text-[18px]">

                        <?= (int) $u['is_active'] === 1
                            ? 'block'
                            : 'check_circle' ?>

                    </span>

                </button>

            </form>

        </div>

        <?php else: ?>

        <span class="text-on-surface-variant text-xs">
            Akun sendiri
        </span>

        <?php endif; ?>

    </td>

</tr>

<?php endforeach; ?>

<?php if (!$filteredUsers): ?>

<tr>

    <td colspan="6"
        class="py-8 text-center text-on-surface-variant">

        Tidak ada akun ditemukan.

    </td>

</tr>

<?php endif; ?>

</tbody>

</table>

</div>

<!-- Table Footer -->

<div class="p-space-md bg-surface-container-low text-on-surface-variant">

    Menampilkan <?= count($filteredUsers) ?>
    dari <?= $totalUsers ?> akun.

</div>

</div>

<!-- Create Account Modal -->

<div id="createAccountModal"
    class="hidden fixed inset-0 z-50 bg-inverse-surface/40 backdrop-blur-sm items-center justify-center p-4">

<form method="post"
    action="<?= e(url('actions/admin/create.php')) ?>"
    class="w-full max-w-2xl bg-surface-container-lowest rounded-2xl shadow-xl p-space-lg max-h-[90vh] overflow-y-auto">

    <?= csrf_field() ?>

    <div class="flex items-center justify-between mb-5">

        <h2 class="font-headline-md text-headline-md text-on-surface">

            Tambah Akun Pengguna Baru

        </h2>

        <button type="button"
            onclick="closeAccountModal('createAccountModal')"
            class="p-2 rounded-full bg-surface-container">

            <span class="material-symbols-outlined">
                close
            </span>

        </button>

    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

        <label class="flex flex-col gap-2">

            Nama Lengkap *

            <input
                name="full_name"
                type="text"
                maxlength="100"
                required
                class="h-12 px-4 rounded-xl bg-surface-container-low">

        </label>

        <label class="flex flex-col gap-2">

            Email *

            <input
                name="email"
                type="email"
                required
                class="h-12 px-4 rounded-xl bg-surface-container-low">

        </label>

        <label class="flex flex-col gap-2">

            Nomor Telepon

            <input
                name="phone"
                type="tel"
                maxlength="20"
                class="h-12 px-4 rounded-xl bg-surface-container-low">

        </label>

        <label class="flex flex-col gap-2">

            Role *

            <select
                name="role"
                required
                class="h-12 px-4 rounded-xl bg-surface-container-low">

                <option value="user">Pelanggan</option>
                <option value="staff">Staff Operasional</option>
                <option value="admin">Administrator</option>

            </select>

        </label>

        <label class="flex flex-col gap-2 md:col-span-2">

            Password *

            <div class="flex gap-2">

                <input
                    id="accountPassword"
                    name="password"
                    type="password"
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    required
                    class="flex-1 h-12 px-4 rounded-xl bg-surface-container-low">

                <button
                    type="button"
                    class="px-3 rounded-xl bg-surface-container"
                    onclick="togglePassword()">

                    <span class="material-symbols-outlined">
                        visibility
                    </span>

                </button>

                <button
                    type="button"
                    class="px-3 rounded-xl bg-secondary-container text-on-secondary-container"
                    onclick="generatePassword()">

                    Acak

                </button>

            </div>

            <span class="text-xs text-on-surface-variant">

                Minimal 8 karakter, huruf besar, huruf kecil,
                angka, dan simbol.

            </span>

        </label>

        <label class="flex flex-col gap-2 md:col-span-2">

            Status Awal Akun

            <select
                name="is_active"
                class="h-12 px-4 rounded-xl bg-surface-container-low">

                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>

            </select>

        </label>

    </div>

    <div class="flex items-center justify-end gap-3 mt-6">

        <button type="button"
            onclick="closeAccountModal('createAccountModal')"
            class="px-5 py-3 rounded-xl bg-surface-container">

            Batal

        </button>

        <button type="submit"
            class="px-5 py-3 rounded-xl bg-primary text-on-primary">

            Simpan Akun

        </button>

    </div>

</form>

</div>

<!-- Edit Account Modal -->

<div id="editAccountModal"
    class="hidden fixed inset-0 z-50 bg-inverse-surface/40 backdrop-blur-sm items-center justify-center p-4">

<form method="post"
    action="<?= e(url('actions/admin/user.php')) ?>"
    class="w-full max-w-lg bg-surface-container-lowest rounded-2xl shadow-xl p-space-lg">

    <?= csrf_field() ?>

    <input type="hidden" name="id" id="editUserId">

    <div class="flex items-center justify-between mb-5">

        <h2 class="font-headline-md text-headline-md">

            Ubah Hak Akses Akun

        </h2>

        <button type="button"
            onclick="closeAccountModal('editAccountModal')"
            class="p-2 rounded-full bg-surface-container">

            <span class="material-symbols-outlined">
                close
            </span>

        </button>

    </div>

    <div class="flex flex-col gap-4">

        <label class="flex flex-col gap-2">

            Nama Pengguna

            <input
                id="editUserName"
                type="text"
                readonly
                class="h-12 px-4 rounded-xl bg-surface-container-low">

        </label>

        <label class="flex flex-col gap-2">

            Email

            <input
                id="editUserEmail"
                type="email"
                readonly
                class="h-12 px-4 rounded-xl bg-surface-container-low">

        </label>

        <label class="flex flex-col gap-2">

            Role

            <select
                id="editUserRole"
                name="role"
                class="h-12 px-4 rounded-xl bg-surface-container-low">

                <option value="user">Pelanggan</option>
                <option value="staff">Staff Operasional</option>
                <option value="admin">Administrator</option>

            </select>

        </label>

        <label class="flex flex-col gap-2">

            Status Akun

            <select
                id="editUserStatus"
                name="is_active"
                class="h-12 px-4 rounded-xl bg-surface-container-low">

                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>

            </select>

        </label>

    </div>

    <div class="flex justify-end gap-3 mt-6">

        <button type="button"
            onclick="closeAccountModal('editAccountModal')"
            class="px-5 py-3 rounded-xl bg-surface-container">

            Batal

        </button>

        <button type="submit"
            class="px-5 py-3 rounded-xl bg-primary text-on-primary">

            Simpan Perubahan

        </button>

    </div>

</form>

</div>

<!-- Security Notice -->

<div class="bg-surface-container p-space-md rounded-xl">

    <div class="flex items-center gap-2 font-semibold text-primary">

        <span class="material-symbols-outlined">
            shield
        </span>

        Keamanan Hak Akses CampRent

    </div>

    <p class="text-on-surface-variant mt-2">

        Pengelolaan akun hanya dapat dilakukan oleh Administrator.
        Password disimpan dalam bentuk hash.
        Perubahan role dan status akun dicatat dalam Audit Log.

    </p>

</div>

<script>

function openAccountModal(id) {
    const modal = document.getElementById(id);
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeAccountModal(id) {
    const modal = document.getElementById(id);
    modal.classList.remove('flex');
    modal.classList.add('hidden');
}

function openCreateAccount() {

    document.querySelector('#createAccountModal form').reset();

    document.getElementById('accountPassword').type = 'password';

    openAccountModal('createAccountModal');

}

function editAccount(user) {

    document.getElementById('editUserId').value =
        user.id;

    document.getElementById('editUserName').value =
        user.full_name;

    document.getElementById('editUserEmail').value =
        user.email;

    document.getElementById('editUserRole').value =
        user.role;

    document.getElementById('editUserStatus').value =
        String(user.is_active);

    openAccountModal('editAccountModal');

}

function togglePassword() {

    const field = document.getElementById('accountPassword');

    field.type = field.type === 'password'
        ? 'text'
        : 'password';

}

function generatePassword() {

    const chars =
        'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';

    const random = crypto.getRandomValues(new Uint8Array(16));

    let password = 'Aa1!';

    for (const value of random) {
        password += chars[value % chars.length];
    }

    document.getElementById('accountPassword').value =
        password;

    document.getElementById('accountPassword').type =
        'text';

}

['createAccountModal', 'editAccountModal'].forEach(id => {

    const modal = document.getElementById(id);

    modal.addEventListener('click', function(event) {

        if (event.target === modal) {
            closeAccountModal(id);
        }

    });

});

document.addEventListener('keydown', function(event) {

    if (event.key === 'Escape') {

        closeAccountModal('createAccountModal');
        closeAccountModal('editAccountModal');

    }

});

</script>

</div>

</main>

<?php require __DIR__ . '/../includes/layout_staff_bottom.php'; ?>
