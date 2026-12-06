<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/staff_report_data.php';

// Hanya Staff dan Admin yang dapat mengakses laporan.
remaining_role(['staff', 'admin']);

header('Cache-Control: no-store');

// Mengambil filter laporan.
$from = $_GET['from'] ?? date('Y-m-d', strtotime('-29 days'));
$to = $_GET['to'] ?? date('Y-m-d');
$basecamp = $_GET['basecamp'] ?? '';
$kategori = $_GET['kategori'] ?? '';

try {

    // Validasi parameter.
    if (!is_string($from) ||
        !is_string($to) ||
        !is_string($basecamp) ||
        !is_string($kategori)) {

        throw new DomainException('Filter tidak valid.');
    }

    // Mengambil data laporan dari database.
    $data = staff_report_data($from, $to, $basecamp, $kategori);

    $kategoriLabel = 'Semua Kategori';
    if ($kategori !== '') {
        $stmt = db()->prepare('SELECT name FROM categories WHERE id = ?');
        $stmt->execute([$kategori]);
        $kategoriLabel = (string) $stmt->fetchColumn();
    }

} catch (DomainException $e) {

    http_response_code(400);
    exit($e->getMessage());

} catch (Throwable $e) {

    error_log($e->getMessage());

    http_response_code(500);
    exit('Gagal menampilkan laporan.');

}

// Informasi pengguna.
$user = current_user();

$printedBy = $user['nama']
    ?? $user['full_name']
    ?? '-';

// Statistik laporan.
$totalBooking = array_sum(
    array_column($data['bookings'], 'bookings')
);

$totalRevenue = array_sum(
    array_column($data['bookings'], 'paid_amount')
);

$totalCancel = array_sum(
    array_column($data['cancellations'], 'total')
);

$totalRefund = $data['processedRefund'];

$totalUnits = array_sum(
    array_column($data['stock'], 'total_units')
);

$totalUnavailable = array_sum(
    array_column($data['stock'], 'unavailable_units')
);

$totalServiceable = array_sum(
    array_column($data['stock'], 'serviceable_units')
);

$stockHealth = $totalUnits > 0
    ? round($totalServiceable / $totalUnits * 100, 1)
    : 0;

// Daftar tabel laporan.
$reports = [

    [
        'title' => 'Ringkasan Reservasi',
        'headers' => [
            'Tanggal',
            'Jumlah Booking',
            'Pembayaran Lunas'
        ],
        'rows' => $data['bookings']
    ],

    [
        'title' => 'Ringkasan Pembatalan',
        'headers' => [
            'Status',
            'Jumlah Permohonan',
            'Nominal Refund Tercatat'
        ],
        'rows' => $data['cancellations']
    ],

    [
        'title' => 'Distribusi Status Reservasi',
        'headers' => [
            'Status Reservasi',
            'Jumlah Booking'
        ],
        'rows' => $data['statuses']
    ],

    [
        'title' => 'Laporan Stok Peralatan Saat Ini',
        'headers' => [
            'Nama Alat',
            'ID Basecamp',
            'Total Unit',
            'Tidak Tersedia',
            'Layak Pakai'
        ],
        'rows' => $data['stock']
    ]

];

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Laporan Operasional CampRent</title>

<style>

    @page {
        size: A4;
        margin: 15mm;
    }

    * {
        box-sizing: border-box;
    }

    body {
        font-family: Arial, sans-serif;
        color: #1f2937;
        max-width: 1000px;
        margin: 30px auto;
        padding: 20px;
        font-size: 12px;
        line-height: 1.5;
        background: #ffffff;
    }

    header {
        border-bottom: 3px solid #275334;
        padding-bottom: 15px;
        margin-bottom: 25px;
    }

    h1, h2, h3 {
        color: #275334;
    }

    h1 {
        font-size: 30px;
        margin-bottom: 5px;
        letter-spacing: 2px;
    }

    h2 {
        font-size: 18px;
        margin-top: 25px;
        margin-bottom: 10px;
    }

    h3 {
        font-size: 15px;
        margin-top: 0;
    }

    p {
        margin: 5px 0;
    }

    table {
        border-collapse: collapse;
        width: 100%;
        margin-bottom: 20px;
    }

    th, td {
        border: 1px solid #cccccc;
        padding: 8px;
        text-align: left;
        overflow-wrap: anywhere;
    }

    th {
        background: #e8f2e9;
        color: #275334;
        font-weight: bold;
    }

    tr {
        break-inside: avoid;
        page-break-inside: avoid;
    }

    thead {
        display: table-header-group;
    }

    h2 {
        break-after: avoid;
        page-break-after: avoid;
    }

    .summary {
        padding: 15px;
        border: 1px solid #cccccc;
        border-radius: 8px;
        background: #f7faf7;
        margin-bottom: 25px;
    }

    .summary-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
        margin-top: 12px;
    }

    .summary-item {
        padding: 12px;
        border: 1px solid #d9e4da;
        border-radius: 6px;
        background: #ffffff;
    }

    .summary-label {
        font-size: 11px;
        color: #6b7280;
    }

    .summary-value {
        font-size: 18px;
        font-weight: bold;
        color: #275334;
        margin-top: 5px;
    }

    .note {
        font-size: 11px;
        color: #6b7280;
        margin-bottom: 15px;
    }

    .empty {
        text-align: center;
        color: #6b7280;
        padding: 15px;
    }

    button {
        padding: 12px 20px;
        border: 0;
        border-radius: 6px;
        color: white;
        background: #275334;
        cursor: pointer;
        font-weight: bold;
    }

    button:hover {
        background: #1f3d2b;
    }

    .no-print {
        display: flex;
        justify-content: flex-end;
        margin-bottom: 20px;
    }

    footer {
        margin-top: 30px;
        border-top: 1px solid #cccccc;
        padding-top: 10px;
        color: #6b7280;
        font-size: 11px;
        text-align: center;
    }

    @media print {

        .no-print {
            display: none;
        }

        body {
            margin: 0;
            padding: 0;
            max-width: none;
        }

        .summary-item {
            break-inside: avoid;
        }

        * {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

    }

</style>

</head>

<body>

<!-- Tombol Cetak -->

<div class="no-print">

    <button type="button" onclick="window.print()">
        Cetak / Simpan PDF
    </button>

</div>

<!-- Kop Laporan -->

<header>

    <h1>CAMPRENT</h1>

    <h2 style="margin-top: 5px;">
        Laporan Operasional Penyewaan
    </h2>

    <p>
        Periode:
        <?= e(date('d/m/Y', strtotime($from))) ?>
        sampai
        <?= e(date('d/m/Y', strtotime($to))) ?>
    </p>

    <p>
        Basecamp:
        <?= e($basecamp !== ''
            ? ucfirst($basecamp)
            : 'Semua Basecamp') ?>
        | Kategori: <?= e($kategoriLabel) ?>
    </p>

    <p>
        Dicetak oleh: <?= e($printedBy) ?>
    </p>

    <p>
        Waktu cetak: <?= e(date('d/m/Y H:i:s')) ?>
    </p>

</header>

<!-- Ringkasan Operasional -->

<div class="summary">

    <h3>Ringkasan Operasional</h3>

    <div class="summary-grid">

        <div class="summary-item">

            <div class="summary-label">
                Total Reservasi
            </div>

            <div class="summary-value">
                <?= (int) $totalBooking ?> Booking
            </div>

        </div>

        <div class="summary-item">

            <div class="summary-label">
                Total Nilai Booking Lunas
            </div>

            <div class="summary-value">
                Rp <?= number_format($totalRevenue, 0, ',', '.') ?>
            </div>

        </div>

        <div class="summary-item">

            <div class="summary-label">
                Total Permohonan Pembatalan
            </div>

            <div class="summary-value">
                <?= (int) $totalCancel ?> Permohonan
            </div>

        </div>

        <div class="summary-item">

            <div class="summary-label">
                Total Refund Diproses
            </div>

            <div class="summary-value">
                Rp <?= number_format($totalRefund, 0, ',', '.') ?>
            </div>

        </div>

        <div class="summary-item">

            <div class="summary-label">
                Total Stok Peralatan
            </div>

            <div class="summary-value">
                <?= (int) $totalUnits ?> Unit
            </div>

        </div>

        <div class="summary-item">

            <div class="summary-label">
                Unit Layak Pakai
            </div>

            <div class="summary-value">
                <?= (int) $totalServiceable ?> Unit
            </div>

        </div>

        <div class="summary-item">

            <div class="summary-label">
                Unit Tidak Tersedia
            </div>

            <div class="summary-value">
                <?= (int) $totalUnavailable ?> Unit
            </div>

        </div>

        <div class="summary-item">

            <div class="summary-label">
                Rasio Stok Layak Pakai
            </div>

            <div class="summary-value">
                <?= $totalUnits > 0
                    ? number_format($stockHealth, 1, ',', '.') . '%'
                    : '-' ?>
            </div>

        </div>

    </div>

</div>

<!-- Catatan Laporan -->

<div class="note">

    <strong>Catatan:</strong>

    <p>
        Nilai booking lunas tidak termasuk reservasi yang
        dibatalkan atau ditolak dan bukan merupakan laba bersih.
    </p>

    <p>
        Nominal refund tercatat berbeda dengan refund yang
        sudah diproses.
    </p>

    <p>
        Data stok menunjukkan kondisi inventaris saat laporan
        dibuat, bukan histori stok berdasarkan periode tanggal.
    </p>

</div>

<!-- Tabel Laporan -->

<?php foreach ($reports as $report): ?>

    <h2><?= e($report['title']) ?></h2>

    <table>

        <thead>

            <tr>

                <?php foreach ($report['headers'] as $column): ?>

                    <th>
                        <?= e($column) ?>
                    </th>

                <?php endforeach; ?>

            </tr>

        </thead>

        <tbody>

            <?php foreach ($report['rows'] as $row): ?>

                <tr>

                    <?php foreach ($row as $key => $value): ?>

                        <?php if (is_string($key)): ?>

                            <td>

                                <?php if (in_array(
                                    $key,
                                    ['paid_amount', 'refund_amount'],
                                    true
                                )): ?>

                                    Rp <?= number_format(
                                        (float) $value,
                                        0,
                                        ',',
                                        '.'
                                    ) ?>

                                <?php else: ?>

                                    <?= e((string) ($value ?? '-')) ?>

                                <?php endif; ?>

                            </td>

                        <?php endif; ?>

                    <?php endforeach; ?>

                </tr>

            <?php endforeach; ?>

            <?php if (!$report['rows']): ?>

                <tr>

                    <td
                        colspan="<?= count($report['headers']) ?>"
                        class="empty">

                        Tidak ada data untuk filter yang dipilih.

                    </td>

                </tr>

            <?php endif; ?>

        </tbody>

    </table>

<?php endforeach; ?>

<!-- Footer Laporan -->

<footer>

    <strong>
        CampRent - Sistem Informasi Penyewaan Alat Outdoor
    </strong>

    <p>
        Laporan dihasilkan berdasarkan data yang tersimpan
        dalam sistem CampRent.
    </p>

    <p>
        Dicetak pada <?= e(date('d-m-Y H:i:s')) ?>
    </p>

</footer>

</body>

</html>
