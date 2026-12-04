
<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/staff_report_data.php';

require_role(['staff', 'admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

$type = (string) ($_GET['type'] ?? 'reservasi');
$from = (string) ($_GET['from'] ?? date('Y-m-01'));
$to = (string) ($_GET['to'] ?? date('Y-m-d'));

$allowed = ['harian', 'reservasi', 'pembatalan', 'stok'];

if (!in_array($type, $allowed, true)) {
    http_response_code(400);
    exit('Jenis laporan tidak valid.');
}

try {
    if ($type === 'harian') {
        $from = $to = date('Y-m-d');
    }

    $data = staff_report_data($from, $to);

    switch ($type) {
        case 'harian':
        case 'reservasi':
            $columns = [
                'Tanggal',
                'Jumlah Booking',
                'Total Pembayaran Lunas'
            ];
            $rows = $data['bookings'];
            break;

        case 'pembatalan':
            $columns = [
                'Status',
                'Jumlah Pembatalan',
                'Total Refund'
            ];
            $rows = $data['cancellations'];
            break;

        case 'stok':
            $columns = [
                'Nama Alat',
                'ID Basecamp',
                'Total Unit',
                'Unit Tidak Tersedia',
                'Unit Layak Pakai'
            ];
            $rows = $data['stock'];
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
