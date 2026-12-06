<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/staff_remaining.php';

// Hanya Staff dan Admin yang dapat mencetak surat jalan.
remaining_role(['staff', 'admin']);

header('Cache-Control: no-store');

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    http_response_code(400);
    exit('ID reservasi tidak valid.');
}

$pdo = db();

try {
    $stmt = $pdo->prepare(
        'SELECT b.*, bc.city AS basecamp
         FROM bookings b
         JOIN basecamps bc ON bc.id = b.basecamp_id
         WHERE b.id = ?'
    );
    $stmt->execute([$id]);
    $booking = $stmt->fetch();

    if (!$booking) {
        http_response_code(404);
        exit('Reservasi tidak ditemukan.');
    }

    // Surat jalan hanya untuk reservasi yang sudah dikonfirmasi atau sedang berjalan.
    if (!in_array($booking['booking_status'], ['confirmed', 'rented', 'completed'], true)) {
        http_response_code(409);
        exit('Surat jalan hanya tersedia untuk reservasi yang sudah dikonfirmasi.');
    }

    $stmt = $pdo->prepare(
        'SELECT equipment_id, package_id, item_name, quantity
         FROM booking_items WHERE booking_id = ? ORDER BY id'
    );
    $stmt->execute([$id]);
    $bookingItems = $stmt->fetchAll();

    $compStmt = $pdo->prepare(
        'SELECT e.id AS equipment_id, e.name, pi.quantity
         FROM package_items pi
         JOIN equipment e ON e.id = pi.equipment_id
         WHERE pi.package_id = ?
         ORDER BY pi.id'
    );
    $checkStmt = $pdo->prepare(
        'SELECT item_text FROM equipment_checklists
         WHERE equipment_id = ? ORDER BY sort_order, id'
    );

    // Susun baris surat jalan: tiap alat (termasuk isi paket) beserta checklist-nya.
    $lines = [];
    foreach ($bookingItems as $bi) {
        $qty = (int) $bi['quantity'];

        if ($bi['package_id'] !== null) {
            $compStmt->execute([$bi['package_id']]);
            $components = $compStmt->fetchAll();
            $lines[] = ['name' => $bi['item_name'], 'qty' => $qty, 'package' => true, 'checks' => []];
            foreach ($components as $c) {
                $checkStmt->execute([$c['equipment_id']]);
                $lines[] = [
                    'name' => $c['name'],
                    'qty' => $qty * (int) $c['quantity'],
                    'package' => false,
                    'indent' => true,
                    'checks' => array_column($checkStmt->fetchAll(), 'item_text'),
                ];
            }
        } else {
            $checkStmt->execute([$bi['equipment_id']]);
            $lines[] = [
                'name' => $bi['item_name'],
                'qty' => $qty,
                'package' => false,
                'checks' => array_column($checkStmt->fetchAll(), 'item_text'),
            ];
        }
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Gagal menampilkan surat jalan.');
}

$user = current_user();
$printedBy = $user['nama'] ?? $user['full_name'] ?? '-';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Surat Jalan <?= e($booking['booking_code']) ?> - CampRent</title>
<style>
    body { font-family: Arial, Helvetica, sans-serif; color: #111827; margin: 24px auto; max-width: 860px; padding: 0 16px; font-size: 13px; }
    header { text-align: center; border-bottom: 2px solid #111827; padding-bottom: 12px; margin-bottom: 16px; }
    header h1 { margin: 0; font-size: 22px; }
    header h2 { margin: 4px 0 0; font-size: 16px; font-weight: 600; }
    .no-print { margin-bottom: 16px; }
    .no-print button { padding: 6px 12px; font-size: 13px; }
    .info { width: 100%; margin-bottom: 16px; border-collapse: collapse; }
    .info td { padding: 3px 6px; vertical-align: top; }
    .info td:first-child { width: 150px; color: #4b5563; }
    table.items { width: 100%; border-collapse: collapse; }
    table.items th, table.items td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; vertical-align: top; }
    table.items th { background: #f3f4f6; font-size: 12px; }
    td.num { text-align: center; width: 48px; }
    td.cek { width: 70px; text-align: center; }
    tr.paket td { background: #f9fafb; font-weight: 700; }
    td.indent { padding-left: 24px; }
    ul.check { margin: 4px 0 0; padding-left: 18px; color: #4b5563; font-size: 12px; }
    .ttd { display: flex; justify-content: space-between; margin-top: 32px; text-align: center; break-inside: avoid; }
    .ttd div { width: 30%; }
    .ttd .garis { height: 64px; border-bottom: 1px solid #111827; margin-bottom: 4px; }
    footer { margin-top: 24px; border-top: 1px solid #ccc; padding-top: 8px; color: #6b7280; font-size: 11px; text-align: center; }
    @media print {
        .no-print { display: none; }
        body { margin: 0; max-width: none; }
        tr { break-inside: avoid; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
</head>
<body>
<div class="no-print">
    <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
</div>

<header>
    <h1>CAMPRENT</h1>
    <h2>Surat Jalan Serah Terima Perlengkapan</h2>
</header>

<table class="info">
    <tr><td>Kode Booking</td><td><strong><?= e($booking['booking_code']) ?></strong></td></tr>
    <tr><td>Nama Penyewa</td><td><?= e($booking['renter_name']) ?></td></tr>
    <tr><td>Telepon</td><td><?= e($booking['renter_phone']) ?></td></tr>
    <tr><td>Basecamp</td><td><?= e($booking['basecamp']) ?></td></tr>
    <tr><td>Tujuan</td><td><?= e($booking['destination_mountain'] ?? '-') ?></td></tr>
    <tr><td>Periode Sewa</td><td><?= e(rentang_tanggal($booking['start_date'], $booking['end_date'])) ?> (<?= (int) $booking['total_days'] ?> hari)</td></tr>
    <tr><td>Catatan</td><td><?= e($booking['notes'] ?? '-') ?></td></tr>
</table>

<table class="items">
    <thead>
        <tr>
            <th>No</th>
            <th>Perlengkapan &amp; Checklist</th>
            <th>Jumlah</th>
            <th>Serah</th>
            <th>Kembali</th>
        </tr>
    </thead>
    <tbody>
    <?php if (!$lines): ?>
        <tr><td colspan="5" style="text-align:center;color:#6b7280;padding:20px;">Tidak ada item pada reservasi ini.</td></tr>
    <?php endif; ?>
    <?php $no = 0; foreach ($lines as $ln): ?>
        <?php if ($ln['package']): ?>
        <tr class="paket">
            <td class="num"><?= ++$no ?></td>
            <td colspan="4"><?= e($ln['name']) ?> (paket × <?= (int) $ln['qty'] ?>)</td>
        </tr>
        <?php else: ?>
        <tr>
            <td class="num"><?= empty($ln['indent']) ? ++$no : '' ?></td>
            <td class="<?= !empty($ln['indent']) ? 'indent' : '' ?>">
                <?= e($ln['name']) ?>
                <?php if ($ln['checks']): ?>
                <ul class="check">
                    <?php foreach ($ln['checks'] as $c): ?><li><?= e($c) ?></li><?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </td>
            <td class="num"><?= (int) $ln['qty'] ?></td>
            <td class="cek">☐</td>
            <td class="cek">☐</td>
        </tr>
        <?php endif; ?>
    <?php endforeach; ?>
    </tbody>
</table>

<div class="ttd">
    <div><div class="garis"></div>Penyewa<br><small><?= e($booking['renter_name']) ?></small></div>
    <div><div class="garis"></div>Staff Basecamp<br><small>&nbsp;</small></div>
    <div><div class="garis"></div>Pengembalian (Staff)<br><small>&nbsp;</small></div>
</div>

<footer>Dicetak oleh <?= e($printedBy) ?> pada <?= e(date('d/m/Y H:i')) ?> | Dokumen internal CampRent</footer>
</body>
</html>
