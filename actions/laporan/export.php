
<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/staff_report_data.php';
require_once __DIR__ . '/../../includes/admin_account_data.php';

remaining_role(['staff', 'admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

$type = $_GET['type'] ?? 'reservasi';
$from = $_GET['from'] ?? date('Y-m-d', strtotime('-29 days'));
$to = $_GET['to'] ?? date('Y-m-d');
$basecamp = $_GET['basecamp'] ?? '';

if (!is_string($basecamp)) {
    http_response_code(400);
    exit('Basecamp tidak valid.');
}

$allowed = [
    'harian',
    'reservasi',
    'pembatalan',
    'stok',
    'pengembalian',
    'raw',
    'akun',
    'audit'
];

if (!is_string($type) || !in_array($type, $allowed, true)) {
    http_response_code(400);
    exit('Jenis laporan tidak valid.');
}

// Ekspor akun dan audit log khusus Admin.
if (in_array($type, ['akun', 'audit'], true)) {
    remaining_role(['admin']);
}

try {
    foreach ([$from, $to] as $date) {
        if (!is_string($date)) {
            throw new DomainException('Tanggal tidak valid.');
        }

        $valid = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if (!$valid || $valid->format('Y-m-d') !== $date) {
            throw new DomainException('Tanggal tidak valid.');
        }
    }

    if ($from > $to) {
        throw new DomainException('Periode tidak valid.');
    }

    $pdo = db();

    switch ($type) {

        case 'harian':
            $from = $to = date('Y-m-d');

        case 'reservasi':
            $data = staff_report_data($from, $to, $basecamp);

            $columns = [
                'Tanggal',
                'Jumlah Booking',
                'Total Pembayaran Lunas'
            ];

            $rows = $data['bookings'];
            break;

        case 'pembatalan':
            $data = staff_report_data($from, $to, $basecamp);

            $columns = [
                'Status',
                'Jumlah Pembatalan',
                'Total Refund'
            ];

            $rows = $data['cancellations'];
            break;

        case 'stok':
            $data = staff_report_data($from, $to, $basecamp);

            $columns = [
                'Nama Alat',
                'ID Basecamp',
                'Total Unit',
                'Unit Tidak Tersedia',
                'Unit Layak Pakai'
            ];

            $rows = $data['stock'];
            break;

        case 'pengembalian':
            $columns = [
                'Kode Booking',
                'Tanggal Pengembalian',
                'Petugas',
                'Status Pengembalian',
                'Nama Alat',
                'Jumlah Kembali',
                'Jumlah Rusak',
                'Jumlah Hilang',
                'Kondisi Alat'
            ];

            $stmt = $pdo->prepare("
                SELECT
                    b.booking_code,
                    r.returned_at,
                    u.full_name AS staff_name,
                    r.return_status,
                    e.name AS equipment_name,
                    ri.quantity_returned,
                    ri.quantity_damaged,
                    ri.quantity_missing,
                    ri.condition_status
                FROM returns r
                JOIN bookings b ON b.id = r.booking_id
                LEFT JOIN users u ON u.id = r.received_by
                LEFT JOIN return_items ri ON ri.return_id = r.id
                LEFT JOIN equipment e ON e.id = ri.equipment_id
                WHERE r.returned_at >= ?
                  AND r.returned_at < DATE_ADD(?, INTERVAL 1 DAY)
                ORDER BY r.returned_at DESC, ri.id
            ");

            $stmt->execute([$from, $to]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            break;

        case 'raw':
            $columns = [
                'Kode Booking',
                'Nama Penyewa',
                'Basecamp',
                'Destinasi',
                'Tanggal Mulai',
                'Tanggal Selesai',
                'Durasi',
                'Total Biaya',
                'Status Pembayaran',
                'Status Booking',
                'Tanggal Dibuat'
            ];

            $stmt = $pdo->prepare("
                SELECT
                    b.booking_code,
                    b.renter_name,
                    bc.city,
                    b.destination_mountain,
                    b.start_date,
                    b.end_date,
                    b.total_days,
                    b.total_amount,
                    b.payment_status,
                    b.booking_status,
                    b.created_at
                FROM bookings b
                JOIN basecamps bc ON bc.id = b.basecamp_id
                WHERE b.created_at >= ?
                  AND b.created_at < DATE_ADD(?, INTERVAL 1 DAY)
                ORDER BY b.created_at DESC
            ");

            $stmt->execute([$from, $to]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            break;

        case 'akun':
            $columns = [
                'ID',
                'Nama Lengkap',
                'Email',
                'Telepon',
                'Role',
                'Status Aktif',
                'Tanggal Dibuat',
                'Tanggal Diperbarui'
            ];

            $rows = admin_account_data();
            break;

        case 'raw':

    $columns = [
        'Kode Booking',
        'Nama Penyewa',
        'Basecamp',
        'Destinasi',
        'Tanggal Mulai',
        'Tanggal Selesai',
        'Durasi',
        'Total Biaya',
        'Status Pembayaran',
        'Status Booking',
        'Tanggal Dibuat'
    ];

    $stmt = $pdo->prepare("
        SELECT
            b.booking_code,
            b.renter_name,
            bc.city,
            b.destination_mountain,
            b.start_date,
            b.end_date,
            b.total_days,
            b.total_amount,
            b.payment_status,
            b.booking_status,
            b.created_at
        FROM bookings b
        JOIN basecamps bc ON bc.id = b.basecamp_id
        WHERE b.created_at >= ?
          AND b.created_at < DATE_ADD(?, INTERVAL 1 DAY)
          AND (? = '' OR b.basecamp_id = ?)
        ORDER BY b.created_at DESC
    ");

    $stmt->execute([
        $from,
        $to,
        $basecamp,
        $basecamp
    ]);

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    break;
    }

} catch (DomainException $e) {
    http_response_code(400);
    exit($e->getMessage());

} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Gagal menghasilkan laporan.');
}

$filename = 'camprent-' . $type . '-' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$output = fopen('php://output', 'w');

fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, $columns, ',', '"', '');

foreach ($rows as $row) {
    // Ambil hanya kolom dengan nama, bukan indeks numerik PDO.
    $row = array_filter($row, 'is_string', ARRAY_FILTER_USE_KEY);

    $values = array_map(static function ($value) {
        if (is_string($value) &&
            preg_match('/^\s*[=+\-@]|^[\t\r\n]/', $value)) {
            return "'" . $value;
        }

        return $value ?? '';
    }, array_values($row));

    fputcsv($output, $values, ',', '"', '');
}

fclose($output);
exit;
