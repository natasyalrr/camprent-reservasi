<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/staff_report_data.php';
require_once __DIR__ . '/../../includes/admin_account_data.php';

// Hak akses Staff dan Admin.
remaining_role(['staff', 'admin']);

// Hanya menerima request GET.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit('Metode tidak diizinkan.');
}

// Parameter laporan.
$type = $_GET['type'] ?? 'reservasi';
$from = $_GET['from'] ?? date('Y-m-d', strtotime('-29 days'));
$to = $_GET['to'] ?? date('Y-m-d');
$basecamp = $_GET['basecamp'] ?? '';

// Jenis ekspor yang diizinkan.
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

// Validasi jenis laporan.
if (!is_string($type) ||
    !in_array($type, $allowed, true)) {

    http_response_code(400);
    exit('Jenis laporan tidak valid.');
}

// Validasi parameter.
if (!is_string($from) ||
    !is_string($to) ||
    !is_string($basecamp)) {

    http_response_code(400);
    exit('Filter laporan tidak valid.');
}

// Ekspor akun dan audit log khusus Admin.
if (in_array($type, ['akun', 'audit'], true)) {
    remaining_role(['admin']);
}

try {

    // Validasi format tanggal.
    foreach ([$from, $to] as $date) {

        $valid = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $date
        );

        if (!$valid ||
            $valid->format('Y-m-d') !== $date) {

            throw new DomainException(
                'Tanggal tidak valid.'
            );
        }
    }

    // Validasi rentang tanggal.
    if ($from > $to) {
        throw new DomainException(
            'Tanggal awal tidak boleh melebihi tanggal akhir.'
        );
    }

    $pdo = db();

    // Validasi basecamp.
    if ($basecamp !== '') {

        $stmt = $pdo->prepare(
            'SELECT id FROM basecamps WHERE id = ?'
        );

        $stmt->execute([$basecamp]);

        if ($stmt->fetchColumn() === false) {
            throw new DomainException(
                'Basecamp tidak ditemukan.'
            );
        }
    }

    $columns = [];
    $rows = [];

    switch ($type) {

        // =====================================
        // 1. LAPORAN HARIAN
        // =====================================

        case 'harian':

            $from = date('Y-m-d');
            $to = $from;

            $data = staff_report_data(
                $from,
                $to,
                $basecamp
            );

            $columns = [
                'Tanggal',
                'Jumlah Booking',
                'Total Pembayaran Lunas'
            ];

            $rows = $data['bookings'];

            break;

        // =====================================
        // 2. LAPORAN RESERVASI
        // =====================================

        case 'reservasi':

            $data = staff_report_data(
                $from,
                $to,
                $basecamp
            );

            $columns = [
                'Tanggal',
                'Jumlah Booking',
                'Total Pembayaran Lunas'
            ];

            $rows = $data['bookings'];

            break;

        // =====================================
        // 3. LAPORAN PEMBATALAN
        // =====================================

        case 'pembatalan':

            $data = staff_report_data(
                $from,
                $to,
                $basecamp
            );

            $columns = [
                'Status',
                'Jumlah Pembatalan',
                'Nominal Refund Tercatat'
            ];

            $rows = $data['cancellations'];

            break;

        // =====================================
        // 4. LAPORAN STOK
        // =====================================

        case 'stok':

            $data = staff_report_data(
                $from,
                $to,
                $basecamp
            );

            $columns = [
                'Nama Alat',
                'ID Basecamp',
                'Total Unit',
                'Unit Tidak Tersedia',
                'Unit Layak Pakai'
            ];

            $rows = $data['stock'];

            break;

        // =====================================
        // 5. LAPORAN PENGEMBALIAN
        // =====================================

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

                JOIN bookings b
                    ON b.id = r.booking_id

                LEFT JOIN users u
                    ON u.id = r.received_by

                LEFT JOIN return_items ri
                    ON ri.return_id = r.id

                LEFT JOIN equipment e
                    ON e.id = ri.equipment_id

                WHERE r.returned_at >= ?
                  AND r.returned_at < DATE_ADD(
                      ?, INTERVAL 1 DAY
                  )
                  AND (
                      ? = '' OR b.basecamp_id = ?
                  )

                ORDER BY
                    r.returned_at DESC,
                    ri.id
            ");

            $stmt->execute([
                $from,
                $to,
                $basecamp,
                $basecamp
            ]);

            $rows = $stmt->fetchAll(
                PDO::FETCH_ASSOC
            );

            break;

        // =====================================
        // 6. LAPORAN RAW DATA
        // =====================================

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

                JOIN basecamps bc
                    ON bc.id = b.basecamp_id

                WHERE b.created_at >= ?
                  AND b.created_at < DATE_ADD(
                      ?, INTERVAL 1 DAY
                  )
                  AND (
                      ? = '' OR b.basecamp_id = ?
                  )

                ORDER BY
                    b.created_at DESC,
                    b.id DESC
            ");

            $stmt->execute([
                $from,
                $to,
                $basecamp,
                $basecamp
            ]);

            $rows = $stmt->fetchAll(
                PDO::FETCH_ASSOC
            );

            break;

        // =====================================
        // 7. LAPORAN MANAJEMEN AKUN
        // =====================================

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

            // Tidak menyertakan password_hash.
            $rows = admin_account_data();

            break;

        // =====================================
        // 8. LAPORAN AUDIT LOG
        // =====================================

        case 'audit':

            $columns = [
                'ID Log',
                'ID Pengguna',
                'Nama Pelaksana',
                'Tindakan',
                'Jenis Objek',
                'ID Objek',
                'Data Sebelum',
                'Data Sesudah',
                'Alamat IP',
                'Waktu'
            ];

            $stmt = $pdo->prepare("
                SELECT
                    l.id,
                    l.user_id,
                    u.full_name,
                    l.action,
                    l.entity_type,
                    l.entity_id,
                    l.old_values,
                    l.new_values,
                    l.ip_address,
                    l.created_at

                FROM audit_logs l

                LEFT JOIN users u
                    ON u.id = l.user_id

                WHERE l.created_at >= ?
                  AND l.created_at < DATE_ADD(
                      ?, INTERVAL 1 DAY
                  )

                ORDER BY l.id DESC
            ");

            $stmt->execute([
                $from,
                $to
            ]);

            $rows = $stmt->fetchAll(
                PDO::FETCH_ASSOC
            );

            break;

        // =====================================
        // JENIS LAPORAN TIDAK VALID
        // =====================================

        default:

            throw new DomainException(
                'Jenis laporan tidak tersedia.'
            );
    }

} catch (DomainException $e) {

    http_response_code(400);
    exit($e->getMessage());

} catch (Throwable $e) {

    // Simpan detail error pada log server.
    error_log(
        '[CampRent Export] ' .
        $e->getMessage()
    );

    http_response_code(500);

    exit('Gagal menghasilkan laporan.');
}

// =========================================
// PEMBUATAN FILE CSV
// =========================================

// Nama file.
$filename = 'camprent-' .
    $type .
    '-' .
    date('Y-m-d') .
    '.csv';

// Periksa apakah header sudah dikirim.
if (headers_sent($file, $line)) {

    error_log(
        "[CampRent Export] Header sudah dikirim " .
        "dari {$file}:{$line}"
    );

    exit('Gagal mengunduh laporan.');
}

// HTTP Header untuk unduhan CSV.
header('Content-Type: text/csv; charset=UTF-8');

header(
    'Content-Disposition: attachment; filename="' .
    $filename .
    '"'
);

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

// Membuka output CSV.
$output = fopen('php://output', 'w');

if ($output === false) {
    http_response_code(500);
    exit('Gagal membuka file laporan.');
}

// UTF-8 BOM agar karakter terbaca di Excel.
fwrite($output, "\xEF\xBB\xBF");

// Menulis header kolom.
fputcsv(
    $output,
    $columns,
    ',',
    '"',
    ''
);

// Menulis isi laporan.
foreach ($rows as $row) {

    // Hanya mengambil kolom associative PDO.
    $row = array_filter(
        $row,
        'is_string',
        ARRAY_FILTER_USE_KEY
    );

    // Pencegahan CSV Formula Injection.
    $values = array_map(

        static function ($value) {

            if (is_string($value) &&
                preg_match(
                    '/^\s*[=+\-@]|^[\t\r\n]/',
                    $value
                )) {

                return "'" . $value;
            }

            return $value ?? '';

        },

        array_values($row)
    );

    fputcsv(
        $output,
        $values,
        ',',
        '"',
        ''
    );
}

fclose($output);

exit;
