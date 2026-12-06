<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/staff_remaining.php';

// Hanya Staff dan Admin yang dapat mencetak jadwal serah.
remaining_role(['staff', 'admin']);

header('Cache-Control: no-store');

$pdo = db();

// Filter: tanggal serah (default hari ini) dan basecamp (opsional).
$date = is_string($_GET['date'] ?? null) ? trim($_GET['date']) : date('Y-m-d');
$d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
if (!$d || $d->format('Y-m-d') !== $date) {
    $date = date('Y-m-d');
}

$basecamps = $pdo->query('SELECT id, city FROM basecamps ORDER BY city')->fetchAll();
$basecamp = is_string($_GET['basecamp'] ?? null) ? trim($_GET['basecamp']) : '';
if (!in_array($basecamp, array_column($basecamps, 'id'), true)) {
    $basecamp = '';
}

try {
    // Jadwal serah = reservasi terkonfirmasi yang mulai sewa pada tanggal terpilih.
    $sql = "SELECT b.id, b.booking_code, b.renter_name, b.renter_phone,
                   b.start_date, b.end_date, b.total_days, b.notes, bc.city AS basecamp
            FROM bookings b
            JOIN basecamps bc ON bc.id = b.basecamp_id
            WHERE b.booking_status = 'confirmed' AND b.start_date = ?";
    $params = [$date];
    if ($basecamp !== '') {
        $sql .= ' AND b.basecamp_id = ?';
        $params[] = $basecamp;
    }
    $sql .= ' ORDER BY bc.city, b.booking_code';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $items = [];
    if ($rows) {
        $ids = array_column($rows, 'id');
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $s = $pdo->prepare("SELECT booking_id, item_name, quantity FROM booking_items WHERE booking_id IN ($ph) ORDER BY id");
        $s->execute($ids);
        foreach ($s->fetchAll() as $it) {
            $items[$it['booking_id']][] = (int) $it['quantity'] . '× ' . $it['item_name'];
        }
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Gagal menampilkan jadwal serah.');
}

$user = current_user();
$printedBy = $user['nama'] ?? $user['full_name'] ?? '-';
$basecampLabel = 'Semua Basecamp';
foreach ($basecamps as $b) {
    if ($b['id'] === $basecamp) {
        $basecampLabel = $b['city'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Jadwal Serah <?= e($date) ?> - CampRent</title>
<style>
    body { font-family: Arial, Helvetica, sans-serif; color: #111827; margin: 24px auto; max-width: 960px; padding: 0 16px; font-size: 13px; }
    header { text-align: center; border-bottom: 2px solid #111827; padding-bottom: 12px; margin-bottom: 16px; }
    header h1 { margin: 0; font-size: 22px; }
    header h2 { margin: 4px 0 8px; font-size: 16px; font-weight: 600; }
    header p { margin: 2px 0; color: #4b5563; }
    .no-print { margin-bottom: 16px; display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
    .no-print label { font-size: 12px; color: #4b5563; }
    .no-print input, .no-print select, .no-print button { padding: 6px 10px; font-size: 13px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; vertical-align: top; }
    th { background: #f3f4f6; font-size: 12px; }
    td.ttd { width: 110px; height: 44px; }
    .kosong { text-align: center; color: #6b7280; padding: 24px; }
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
<form class="no-print" method="get">
    <label for="date">Tanggal serah</label>
    <input type="date" id="date" name="date" value="<?= e($date) ?>">
    <label for="basecamp">Basecamp</label>
    <select id="basecamp" name="basecamp">
        <option value="">Semua Basecamp</option>
        <?php foreach ($basecamps as $b): ?>
        <option value="<?= e($b['id']) ?>" <?= $b['id'] === $basecamp ? 'selected' : '' ?>><?= e($b['city']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Tampilkan</button>
    <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
</form>

<header>
    <h1>CAMPRENT</h1>
    <h2>Jadwal Serah Terima Perlengkapan</h2>
    <p>Tanggal serah: <?= e(date('d/m/Y', strtotime($date))) ?> | Basecamp: <?= e($basecampLabel) ?></p>
    <p>Dicetak oleh: <?= e($printedBy) ?> | Waktu cetak: <?= e(date('d/m/Y H:i')) ?></p>
</header>

<table>
    <thead>
        <tr>
            <th>No</th>
            <th>Kode Booking</th>
            <th>Penyewa</th>
            <th>Basecamp</th>
            <th>Durasi</th>
            <th>Perlengkapan</th>
            <th>Paraf Staff</th>
        </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?>
        <tr><td colspan="7" class="kosong">Tidak ada serah terima terjadwal pada tanggal ini.</td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $i => $r): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><strong><?= e($r['booking_code']) ?></strong></td>
            <td><?= e($r['renter_name']) ?><br><small><?= e($r['renter_phone']) ?></small></td>
            <td><?= e($r['basecamp']) ?></td>
            <td><?= e(rentang_tanggal($r['start_date'], $r['end_date'])) ?><br><small><?= (int) $r['total_days'] ?> hari</small></td>
            <td><?= e(implode(', ', $items[$r['id']] ?? ['-'])) ?></td>
            <td class="ttd"></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<footer>Total serah terima: <?= count($rows) ?> reservasi | Dokumen internal CampRent</footer>
</body>
</html>
