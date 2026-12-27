<?php
/** Helpers tampilan dan keranjang User, tanpa perubahan skema database. */
declare(strict_types=1);
require_once __DIR__ . '/availability.php';

function uf_input(array $source, string $key, string $default = ''): string {
    return is_string($source[$key] ?? null) ? trim($source[$key]) : $default;
}
function uf_url(string $path, array $params = []): string {
    return url($path) . ($params ? '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986) : '');
}
function uf_image(?string $path): string {
    // Hanya path lokal aset atau upload; tidak menerima URL eksternal.
    $path = ltrim((string)$path, '/');
    if (!preg_match('#^(?:assets/images|uploads)/[a-zA-Z0-9_./ -]+$#D', $path) || str_contains($path, '..')) {
        return asset('images/hero-camping.jpg');
    }
    return url($path);
}
function uf_cart(): array { return $_SESSION['user_cart'] ?? []; }
function uf_schedule(array $source, array $basecamps): array {
    $saved = $_SESSION['user_schedule'] ?? [];
    if (($saved['start_date'] ?? '') < date('Y-m-d')) {
        unset($saved['start_date'], $saved['end_date']);
    }
    return [
        'basecamp_id' => uf_input($source, 'basecamp_id', $saved['basecamp_id'] ?? ($basecamps[0]['id'] ?? '')),
        'start_date' => uf_input($source, 'start_date', $saved['start_date'] ?? date('Y-m-d')),
        'end_date' => uf_input($source, 'end_date', $saved['end_date'] ?? date('Y-m-d', strtotime('+1 day'))),
    ];
}
function uf_context(array $s): array { return availability_context($s['basecamp_id'], $s['start_date'], $s['end_date']); }
function uf_product(string $type, string $id): ?array {
    return match($type) { 'equipment' => catalog_equipment_detail($id), 'package' => catalog_package_detail($id), default => null };
}
function uf_stock(string $type, array $item, array $context): int {
    if ($type === 'equipment') return availability_calculate_equipment($item['id'], $context)['available_units'];
    if (empty($item['items'])) return 0;
    $min = PHP_INT_MAX;
    foreach ($item['items'] as $component) {
        $qty = (int)$component['quantity'];
        if ($qty <= 0) return 0;
        $min = min($min, intdiv(availability_calculate_equipment($component['equipment_id'], $context)['available_units'], $qty));
    }
    return $min;
}
function uf_header(string $title): void { ?>
<header class="fixed top-0 w-full z-50 pt-safe bg-surface/90 backdrop-blur-xl shadow-sm"><div class="h-16 px-margin flex items-center justify-between gap-2"><a href="<?= e(url('index.php')) ?>" class="flex items-center gap-2"><img src="<?= e(asset('images/logo.svg')) ?>" alt="CampRent" class="h-8 w-auto"><span class="font-headline-sm text-headline-sm text-primary font-bold">CampRent</span></a><span class="hidden sm:block text-primary font-semibold"><?= e($title) ?></span><div class="flex items-center gap-3"><?php $uf_me = current_user(); if ($uf_me && $uf_me['role'] !== 'user'): ?><a aria-label="Kembali ke Dashboard" href="<?= e(url(role_home($uf_me['role']))) ?>" class="rounded-full bg-primary text-on-primary px-4 py-2 flex items-center gap-2 text-sm font-bold"><span class="material-symbols-outlined">space_dashboard</span>Dashboard</a><?php else: ?><a aria-label="Keranjang" class="relative flex items-center p-2" href="<?= e(url('user/booking.php')) ?>"><span class="material-symbols-outlined">shopping_bag</span><?php if (uf_cart()): ?><span class="text-xs rounded-full bg-primary text-on-primary px-1.5"><?= count(uf_cart()) ?></span><?php endif; ?></a><a aria-label="Profil" href="<?= e(url('user/profil.php')) ?>" class="rounded-full bg-primary text-on-primary p-2 flex"><span class="material-symbols-outlined">person</span></a><?php endif; ?></div></div></header>
<?php }
function uf_schedule_fields(array $s, array $basecamps): void { ?>
<div class="grid grid-cols-1 sm:grid-cols-3 gap-3"><label class="block text-sm font-semibold">Basecamp<select name="basecamp_id" required class="block w-full mt-1 rounded-lg p-2.5 bg-surface-container-low text-on-surface"><?php foreach ($basecamps as $b): ?><option value="<?= e($b['id']) ?>" <?= $s['basecamp_id'] === $b['id'] ? 'selected' : '' ?>><?= e($b['city'].' — '.$b['branch_name']) ?></option><?php endforeach; ?></select></label>
<?php foreach (['start_date'=>'Mulai sewa','end_date'=>'Selesai sewa'] as $key=>$label): ?><label class="block text-sm font-semibold"><?= e($label) ?><input type="date" name="<?= e($key) ?>" value="<?= e($s[$key]) ?>" min="<?= date('Y-m-d') ?>" required class="block w-full mt-1 rounded-lg p-2.5 bg-surface-container-low text-on-surface"></label><?php endforeach; ?></div>
<?php }
function uf_notice(string $message, bool $ok = false): void { ?>
<div role="status" class="rounded-xl p-3 <?= $ok ? 'bg-secondary-container text-on-secondary-container' : 'bg-error-container text-on-error-container' ?>"><?= e($message) ?></div>
<?php }
