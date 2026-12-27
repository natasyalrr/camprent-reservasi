<?php
require_once __DIR__ . '/../includes/user_flow.php';
require_once __DIR__ . '/../includes/profile.php';
$basecamps = catalog_basecamps();
// Keranjang dapat dipilih sebelum login; checkout hanya untuk user.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !csrf_verify()) { http_response_code(400); exit('Sesi formulir tidak valid.'); }
    $cart = uf_cart(); $action = uf_input($_POST,'cart_action');
    try {
        if ($action === 'add') {
            $type = uf_input($_POST,'type'); $id = uf_input($_POST,'id');
            $item = uf_product($type,$id);
            $qty = filter_var($_POST['quantity'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100]]);
            if (!$item || !$qty) throw new DomainException('Pilihan alat atau jumlah tidak valid.');
            $s = uf_schedule($_POST,$basecamps); $ctx = uf_context($s);
            $key = $type.':'.$id;
            $newQty = ($cart[$key]['quantity'] ?? 0) + $qty;
            if ($newQty > min(100,uf_stock($type,$item,$ctx))) throw new DomainException('Jumlah melebihi stok yang tersedia.');
            if (!isset($cart[$key]) && count($cart)>=100) throw new DomainException('Keranjang penuh.');
            $cart[$key] = ['type'=>$type,'id'=>$id,'quantity'=>$newQty];
            $_SESSION['user_schedule'] = $s;
        } elseif ($action === 'update') {
            if (isset($_POST['remove']) && is_string($_POST['remove'])) {
                unset($cart[$_POST['remove']]);
            } else {
                $s = uf_schedule($_POST,$basecamps); uf_context($s);
                $updated = $cart;
                foreach ($cart as $key=>$entry) {
                    $qty = filter_var($_POST['qty'][$key] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100]]);
                    if (!$qty) throw new DomainException('Jumlah harus 1–100.');
                    $updated[$key]['quantity'] = $qty;
                }
                $cart = $updated; $_SESSION['user_schedule'] = $s;
            }
        } else { throw new DomainException('Aksi keranjang tidak valid.'); }
        $_SESSION['user_cart'] = $cart;
        $_SESSION['cart_notice'] = ['success'=>true,'message'=>'Keranjang diperbarui.'];
    } catch (DomainException $ex) { $_SESSION['cart_notice'] = ['success'=>false,'message'=>$ex->getMessage()]; }
    redirect('user/booking.php');
}
require_role(['user']);
$profile = profile_get();
$cart = uf_cart(); $s = uf_schedule([], $basecamps); $context = null; $error = '';
try { $context = uf_context($s); } catch (DomainException $ex) { $error = $ex->getMessage(); }
$notices = [$_SESSION['cart_notice'] ?? null,$_SESSION['booking_flash'] ?? null];
unset($_SESSION['cart_notice'],$_SESSION['booking_flash']);
$rows = []; $total = 0.0; $demand = []; $valid = $context !== null && !empty($cart); $shortages = [];
foreach ($cart as $key=>$entry) {
    $p = uf_product($entry['type'],$entry['id']);
    $qty = (int)$entry['quantity'];
    $row = $entry + ['name'=>$p['name'] ?? 'Alat/paket tidak tersedia','image'=>$p['image_path'] ?? null,'rate'=>(float)($p['daily_rate'] ?? 0),'stock'=>null,'subtotal'=>0];
    if (!$p) { $valid = false; }
    elseif ($context) {
        $row['stock'] = uf_stock($entry['type'],$p,$context);
        $row['subtotal'] = round($row['rate']*$qty*$context['total_days'],2); $total += $row['subtotal'];
        if ($qty > $row['stock']) $valid = false;
        if ($entry['type']==='equipment') $demand[$entry['id']] = ($demand[$entry['id']] ?? 0)+$qty;
        else foreach ($p['items'] as $c) $demand[$c['equipment_id']] = ($demand[$c['equipment_id']] ?? 0)+$qty*(int)$c['quantity'];
    }
    $rows[$key] = $row;
}
if ($context) foreach ($demand as $id=>$needed) {
    if ($needed > availability_calculate_equipment($id,$context)['available_units']) {
        $valid = false; $shortages[] = (catalog_equipment_detail($id)['name'] ?? $id);
    }
}
$pageTitle='Keranjang & Reservasi'; $activeNav='katalog'; $bodyClass='bg-surface font-body-md text-on-surface min-h-screen';
require __DIR__ . '/../includes/layout_user_top.php'; uf_header($pageTitle); ?>
<main class="pt-20 pb-24 px-margin max-w-5xl mx-auto space-y-4"><h1 class="font-headline-lg-mobile text-headline-lg-mobile text-primary font-bold">Keranjang &amp; Reservasi</h1>
<?php foreach ($notices as $n) if ($n) uf_notice($n['message'],(bool)$n['success']); ?>
<?php if ($error) uf_notice($error); if ($shortages) uf_notice('Stok gabungan tidak cukup: '.implode(', ',$shortages)); ?>
<?php if (!$cart): ?><section class="p-6 rounded-xl bg-surface-container-lowest space-y-3"><p>Keranjang masih kosong. Pilih alat atau paket dari katalog.</p><a class="text-primary font-bold" href="<?= e(url('user/katalog.php')) ?>">Buka katalog →</a></section><?php else: ?>
<form method="post" class="bg-surface-container-lowest rounded-xl shadow-sm p-4 space-y-4"><?= csrf_field() ?><input type="hidden" name="cart_action" value="update"><h2 class="font-headline-sm text-primary font-bold">Peralatan Dipilih</h2>
<?php foreach ($rows as $key=>$r): ?><article class="flex gap-3 p-3 bg-surface-container-low rounded-xl"><img class="w-20 h-20 object-cover rounded-lg" src="<?= e(uf_image($r['image'])) ?>" alt=""><div class="flex-1 space-y-1"><p class="font-bold"><?= e($r['name']) ?></p><p class="text-sm"><?= rupiah($r['rate']) ?>/hari · <?= $r['stock'] === null ? 'Stok belum dicek' : 'Tersedia '.(int)$r['stock'] ?></p><label class="text-sm">Jumlah <input type="number" min="1" max="100" required name="qty[<?= e($key) ?>]" value="<?= $r['quantity'] ?>" class="w-20 rounded-lg p-2 bg-surface-container-lowest"></label><p class="text-sm font-semibold">Subtotal: <?= rupiah($r['subtotal']) ?></p></div><button type="submit" name="remove" value="<?= e($key) ?>" formnovalidate class="text-error self-start p-2" aria-label="Hapus <?= e($r['name']) ?>"><span class="material-symbols-outlined">delete</span></button></article><?php endforeach; ?>
<h2 class="font-headline-sm text-primary font-bold">Jadwal &amp; Pengambilan</h2><?php uf_schedule_fields($s,$basecamps); ?><p class="text-xs">Simpan perubahan jumlah atau jadwal sebelum membuat reservasi.</p><button class="rounded-lg bg-secondary-container text-on-secondary-container px-4 py-3 font-semibold">Perbarui keranjang &amp; cek stok</button> <a href="<?= e(url('user/katalog.php')) ?>" class="text-primary font-semibold">Tambah alat lain</a></form>
<form method="post" action="<?= e(url('actions/booking/create.php')) ?>" class="bg-surface-container-lowest rounded-xl shadow-sm p-4 space-y-4"><?= csrf_field() ?>
<?php foreach ($s as $k=>$v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
<?php foreach (array_values($rows) as $i=>$r): foreach (['type','id','quantity'] as $k): ?><input type="hidden" name="items[<?= $i ?>][<?= e($k) ?>]" value="<?= e((string)$r[$k]) ?>"><?php endforeach; endforeach; ?>
<h2 class="font-headline-sm text-primary font-bold">Data Pemesan</h2><div class="grid md:grid-cols-2 gap-3"><?php foreach (['renter_name'=>['Nama lengkap','text',$profile['full_name'],120],'renter_email'=>['Email akun (tidak dapat diubah)','email',$profile['email'],190],'renter_phone'=>['Nomor WhatsApp','tel',$profile['phone'] ?? '',30],'destination_mountain'=>['Tujuan pendakian (opsional)','text','',180]] as $k=>[$label,$type,$value,$max]): ?><label class="text-sm font-semibold"><?= e($label) ?><input type="<?= e($type) ?>" name="<?= e($k) ?>" value="<?= e($value) ?>" maxlength="<?= $max ?>" <?= $k==='destination_mountain'?'':'required' ?> <?= $k==='renter_email'?'readonly':'' ?> class="block w-full mt-1 p-3 rounded-lg bg-surface-container-low"></label><?php endforeach; ?></div><label class="block text-sm font-semibold">Catatan (opsional)<textarea name="notes" maxlength="1000" rows="2" class="block w-full mt-1 p-3 rounded-lg bg-surface-container-low"></textarea></label>
<h2 class="font-headline-sm text-primary font-bold">Rincian Pembayaran</h2><div class="bg-surface-container-low p-3 rounded-xl space-y-2"><div class="flex justify-between"><span>Durasi sewa (inklusif)</span><strong><?= (int)($context['total_days'] ?? 0) ?> hari</strong></div><div class="flex justify-between text-primary text-lg"><span>Total sewa</span><strong><?= rupiah($total) ?></strong></div></div><p class="text-sm">Jika stok tersedia, reservasi langsung dikonfirmasi. Lanjutkan pembayaran simulasi; Staff memverifikasi pembayaran sebelum alat dapat diambil.</p><button type="submit" <?= $valid?'':'disabled' ?> class="w-full rounded-xl bg-primary text-on-primary py-3 font-bold disabled:opacity-40">Reservasi &amp; Lanjut Bayar</button><?php if (!$valid): ?><p class="text-error text-sm">Perbaiki jadwal atau jumlah alat sebelum melanjutkan.</p><?php endif; ?></form><?php endif; ?></main><?php require __DIR__ . '/../includes/layout_user_bottom.php'; ?>
