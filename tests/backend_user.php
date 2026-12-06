<?php

declare(strict_types=1);

/**
 * CampRent - Backend User Smoke Test
 *
 * Pengujian koneksi database, katalog, stok,
 * riwayat reservasi, kode booking, dan profil.
 *
 * Jalankan hanya pada database pengembangan.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/../includes/availability.php';
require_once __DIR__ . '/../includes/booking_history.php';
require_once __DIR__ . '/../includes/pickup.php';
require_once __DIR__ . '/../includes/profile.php';

$passed = 0;
$failed = 0;
$skipped = 0;

/**
 * Menjalankan satu skenario pengujian.
 */
function run_test(string $name, callable $test): void
{
    global $passed, $failed;

    try {

        if ($test() !== true) {
            throw new RuntimeException(
                'Hasil pengujian tidak sesuai.'
            );
        }

        $passed++;

        echo "[PASS] $name\n";

    } catch (Throwable $e) {

        $failed++;

        echo "[FAIL] $name\n";
        echo "       " . $e->getMessage() . "\n";
    }
}

/**
 * Memastikan input tidak valid ditolak.
 */
function expect_rejection(callable $test): bool
{
    try {
        $test();
        return false;
    } catch (DomainException $e) {
        return true;
    }
}

echo "========================================\n";
echo "     CAMPRENT BACKEND USER TEST\n";
echo "========================================\n\n";

echo "Tanggal pengujian: "
    . date('Y-m-d H:i:s') . "\n\n";

// ========================================
// 1. DATABASE
// ========================================

echo "=== DATABASE ===\n";

run_test(
    'Koneksi database PDO',
    function (): bool {
        return (int) db()
            ->query('SELECT 1')
            ->fetchColumn() === 1;
    }
);

// ========================================
// 2. KATALOG
// ========================================

echo "\n=== KATALOG ===\n";

run_test(
    'Mengambil kategori aktif',
    function (): bool {
        return count(catalog_categories()) > 0;
    }
);

run_test(
    'Mengambil basecamp aktif',
    function (): bool {
        return count(catalog_basecamps()) > 0;
    }
);

run_test(
    'Mengambil katalog alat',
    function (): bool {
        return count(catalog_equipment()) > 0;
    }
);

run_test(
    'Mengambil katalog paket',
    function (): bool {
        return count(catalog_packages()) > 0;
    }
);

run_test(
    'Pencarian alat camping',
    function (): bool {
        return count(
            catalog_equipment(null, 'tenda')
        ) > 0;
    }
);

run_test(
    'Detail alat dan checklist',
    function (): bool {

        $item = catalog_equipment_detail(
            'tent-borneo-2p'
        );

        return $item !== null
            && count($item['checklists']) > 0;
    }
);

run_test(
    'Detail paket dan komponen',
    function (): bool {

        $package = catalog_package_detail(
            'bundle-rinjani-duo'
        );

        return $package !== null
            && count($package['items']) > 0;
    }
);

run_test(
    'ID alat tidak ditemukan',
    function (): bool {
        return catalog_equipment_detail(
            'id-pengujian-tidak-valid'
        ) === null;
    }
);

// ========================================
// 3. KETERSEDIAAN STOK
// ========================================

echo "\n=== KETERSEDIAAN STOK ===\n";

$today = new DateTimeImmutable(
    'today',
    new DateTimeZone('Asia/Jakarta')
);

$start = $today->modify('+1 day')->format('Y-m-d');
$end = $today->modify('+3 days')->format('Y-m-d');

run_test(
    'Stok alat berdasarkan tanggal',
    function () use ($start, $end): bool {

        $stock = availability_equipment(
            'tent-borneo-2p',
            'yogyakarta',
            $start,
            $end
        );

        return $stock['total_days'] === 3
            && count($stock['daily_stocks']) === 3
            && $stock['available_units'] >= 0
            && $stock['available_units'] === min(
                array_column(
                    $stock['daily_stocks'],
                    'available_units'
                )
            );
    }
);

run_test(
    'Stok paket berdasarkan komponennya',
    function () use ($start, $end): bool {

        $package = availability_package(
            'bundle-rinjani-duo',
            'yogyakarta',
            $start,
            $end
        );

        return $package['available_units'] >= 0
            && $package['available_units'] === min(
                array_column(
                    $package['components'],
                    'possible_packages'
                )
            );
    }
);

run_test(
    'Tanggal sewa terbalik ditolak',
    function () use ($start, $end): bool {

        return expect_rejection(
            function () use ($start, $end) {
                availability_context(
                    'yogyakarta',
                    $end,
                    $start
                );
            }
        );
    }
);

run_test(
    'Durasi melebihi 14 hari ditolak',
    function () use ($start, $today): bool {

        return expect_rejection(
            function () use ($start, $today) {
                availability_context(
                    'yogyakarta',
                    $start,
                    $today->modify('+20 days')
                        ->format('Y-m-d')
                );
            }
        );
    }
);

run_test(
    'Basecamp tidak valid ditolak',
    function () use ($start, $end): bool {

        return expect_rejection(
            function () use ($start, $end) {
                availability_context(
                    'lokasi-tidak-valid',
                    $start,
                    $end
                );
            }
        );
    }
);

// ========================================
// 4. VALIDASI PROFIL
// ========================================

echo "\n=== VALIDASI PROFIL ===\n";

run_test(
    'Validasi nama dan nomor telepon',
    function (): bool {

        $data = profile_validate(
            'Pengguna Uji',
            '0812-3456-7890'
        );

        return $data['full_name'] === 'Pengguna Uji'
            && $data['phone'] === '081234567890';
    }
);

run_test(
    'Nama terlalu pendek ditolak',
    function (): bool {

        return expect_rejection(
            function () {
                profile_validate(
                    'A',
                    '081234567890'
                );
            }
        );
    }
);

run_test(
    'Nomor telepon tidak valid ditolak',
    function (): bool {

        return expect_rejection(
            function () {
                profile_validate(
                    'Pengguna Uji',
                    '123'
                );
            }
        );
    }
);

// ========================================
// 5. ATURAN KARTU PENGAMBILAN
// ========================================

echo "\n=== KARTU PENGAMBILAN ===\n";

$eligibleBooking = [
    'booking_status' => 'confirmed',
    'payment_status' => 'paid',
    'pickup_status' => 'pending',
    'has_cancellation' => false
];

run_test(
    'Reservasi confirmed dan lunas diterima',
    function () use ($eligibleBooking): bool {

        return pickup_check_eligibility(
            $eligibleBooking
        )['eligible'] === true;
    }
);

run_test(
    'Pembayaran belum lunas ditolak',
    function () use ($eligibleBooking): bool {

        $booking = $eligibleBooking;
        $booking['payment_status'] = 'pending';

        return pickup_check_eligibility(
            $booking
        )['eligible'] === false;
    }
);

run_test(
    'Pengambilan berulang ditolak',
    function () use ($eligibleBooking): bool {

        $booking = $eligibleBooking;
        $booking['pickup_status'] = 'handed_over';

        return pickup_check_eligibility(
            $booking
        )['eligible'] === false;
    }
);

run_test(
    'Pembatalan aktif ditolak',
    function () use ($eligibleBooking): bool {

        $booking = $eligibleBooking;
        $booking['has_cancellation'] = true;

        return pickup_check_eligibility(
            $booking
        )['eligible'] === false;
    }
);

// ========================================
// 6. PROTEKSI AKSES TANPA LOGIN
// ========================================

echo "\n=== KEAMANAN AKSES ===\n";

unset($_SESSION['user']);

run_test(
    'Riwayat tanpa login ditolak',
    function (): bool {

        return expect_rejection(
            function () {
                history_bookings();
            }
        );
    }
);

run_test(
    'Profil tanpa login ditolak',
    function (): bool {

        return expect_rejection(
            function () {
                profile_get();
            }
        );
    }
);

run_test(
    'Verifikasi booking tanpa login ditolak',
    function (): bool {

        return expect_rejection(
            function () {
                pickup_verify_code('CR-TEST');
            }
        );
    }
);

// ========================================
// HASIL AKHIR
// ========================================

echo "\n========================================\n";
echo "          HASIL PENGUJIAN\n";
echo "========================================\n";

$total = $passed + $failed;

echo "Total test : $total\n";
echo "Berhasil   : $passed\n";
echo "Gagal      : $failed\n";

if ($failed === 0) {
    echo "STATUS     : ALL TESTS PASSED\n";
} else {
    echo "STATUS     : SOME TESTS FAILED\n";
}

echo "========================================\n";

exit($failed === 0 ? 0 : 1);
