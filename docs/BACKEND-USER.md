# Dokumentasi Backend User CampRent

## 1. Informasi Pengembang

- Pengembang: Difa
- GitHub: dfazhra
- Jobdesk: Backend User dan inti reservasi
- Teknologi: PHP Native, PDO, MySQL
- Branch: backend/user-lanjutan

## 2. Modul Backend

| File | Fungsi |
|---|---|
| includes/db.php | Koneksi database PDO |
| includes/auth.php | Autentikasi dan session |
| includes/catalog.php | Katalog alat dan paket |
| includes/availability.php | Ketersediaan stok |
| includes/booking_history.php | Riwayat reservasi |
| includes/pickup.php | Verifikasi kode booking |
| includes/profile.php | Pengelolaan profil |
| actions/auth/register.php | Registrasi pengguna |
| actions/booking/create.php | Pembuatan reservasi |
| actions/booking/cancel.php | Pengajuan pembatalan |
| actions/profile/update.php | Pembaruan profil |
| tests/backend_user.php | Pengujian backend |

## 3. Integrasi Katalog

Gunakan file includes/catalog.php.

```php
require_once __DIR__ . '/../includes/catalog.php';

$categories = catalog_categories();
$basecamps = catalog_basecamps();
$equipment = catalog_equipment();
$packages = catalog_packages();
```

Pencarian alat:

```php
$equipment = catalog_equipment(null, 'tenda');
```

Filter berdasarkan kategori:

```php
$equipment = catalog_equipment(1);
```

Detail alat:

```php
$item = catalog_equipment_detail('tent-borneo-2p');
```

Detail paket:

```php
$package = catalog_package_detail('bundle-rinjani-duo');
```

Fungsi detail mengembalikan null jika data tidak ditemukan.

## 4. Integrasi Ketersediaan Stok

Gunakan includes/availability.php.

```php
require_once __DIR__ . '/../includes/availability.php';

$stock = availability_equipment(
    'tent-borneo-2p',
    'yogyakarta',
    $startDate,
    $endDate
);
```

Untuk paket:

```php
$stock = availability_package(
    'bundle-rinjani-duo',
    'yogyakarta',
    $startDate,
    $endDate
);
```

Tanggal menggunakan format YYYY-MM-DD.

Perhitungan stok mempertimbangkan:

- Total stok per basecamp.
- Jumlah alat tidak layak digunakan.
- Reservasi aktif pada setiap tanggal.
- Reservasi alat satuan dan paket.
- Durasi penyewaan maksimal 14 hari.
- Komponen pembatas pada paket.

Gunakan available_units untuk menampilkan
jumlah stok yang tersedia.

Tangani DomainException untuk input tidak valid.

Validasi stok final dilakukan kembali pada
action pembuatan reservasi.

## 5. Integrasi Pembuatan Reservasi

Endpoint:

POST actions/booking/create.php

Parameter formulir:

- csrf
- basecamp_id
- start_date
- end_date
- renter_name
- renter_email
- renter_phone
- destination_mountain
- notes
- items

Contoh struktur items:

```php
[
    [
        'type' => 'equipment',
        'id' => 'tent-borneo-2p',
        'quantity' => 1
    ]
]
```

Tipe barang adalah equipment atau package.

Harga dihitung di server berdasarkan database.

Reservasi, detail barang, pembayaran sandbox,
dan audit log disimpan dalam transaksi.

Pengiriman ulang permintaan identik dalam
sesi yang sama dicegah selama 60 detik.

Pesan hasil tersedia melalui:

```php
$_SESSION['booking_flash']
```

## 6. Integrasi Riwayat Reservasi

```php
require_once __DIR__
    . '/../includes/booking_history.php';

$bookings = history_bookings();
$summary = history_summary();
```

Filter status:

```php
$bookings = history_bookings('pending');
```

Detail reservasi:

```php
$detail = history_booking_detail($bookingId);
```

Detail berisi:

- Informasi reservasi.
- Detail alat dan paket.
- Riwayat pembayaran.
- Riwayat pembatalan.
- Informasi deposit.

Field can_cancel dapat digunakan sebagai
indikator tampilan tombol pembatalan.

Validasi pembatalan final tetap dilakukan
oleh actions/booking/cancel.php.

Seluruh data dibatasi berdasarkan akun
pengguna yang sedang login.

## 7. Integrasi Kartu Pengambilan

```php
require_once __DIR__ . '/../includes/pickup.php';

$result = pickup_verify_code($bookingCode);
```

Hasil fungsi:

- valid: kode booking ditemukan.
- eligible: memenuhi aturan kelayakan.
- message: keterangan hasil verifikasi.
- booking: detail reservasi.

Aturan kelayakan:

- Reservasi berstatus confirmed.
- Pembayaran berstatus paid.
- Tidak memiliki pembatalan aktif.
- Alat belum diserahkan.

Verifikasi ini tidak mengubah status reservasi
atau melakukan serah terima alat.

Penerbitan kode pickup dan verifikasi fisik
perlu diselaraskan dengan backend Staff.

## 8. Integrasi Profil Pengguna

```php
require_once __DIR__ . '/../includes/profile.php';

$profile = profile_get();
```

Endpoint pembaruan:

POST actions/profile/update.php

Parameter formulir:

- csrf
- nama_lengkap
- no_wa

Gunakan csrf_token() untuk mengisi token CSRF.

Nama lengkap dan nomor telepon divalidasi
sebelum disimpan ke database.

Email, password, dan role tidak dapat diubah
melalui endpoint ini.

Pesan hasil pembaruan:

```php
$flash = profile_flash_get();
```

## 9. Keamanan Backend

- PDO prepared statements.
- Password hashing pada autentikasi.
- Proteksi session dan role.
- Verifikasi CSRF pada action.
- Validasi kepemilikan reservasi.
- Validasi tanggal dan durasi penyewaan.
- Validasi stok dan harga di server.
- Transaksi database dan rollback.
- Audit log pembuatan dan pembatalan reservasi.
- Pencegahan submit berulang dalam satu sesi.

## 10. Pengujian Backend

Jalankan Apache dan MySQL melalui XAMPP.
Pastikan database CampRent telah dikonfigurasi.

Perintah pengujian:

```powershell
C:\xampp\php\php.exe tests/backend_user.php
```

Hasil pengujian tanggal 5 Desember 2026:

| Modul | Berhasil | Gagal |
|---|---:|---:|
| Database | 1 | 0 |
| Katalog | 8 | 0 |
| Ketersediaan stok | 5 | 0 |
| Validasi profil | 3 | 0 |
| Kartu pengambilan | 4 | 0 |
| Keamanan akses | 3 | 0 |
| Total | 24 | 0 |

Status: ALL TESTS PASSED

Pengujian tambahan yang dilakukan secara terpisah:

- Registrasi dan autentikasi.
- Pembuatan reservasi alat satuan.
- Pembuatan reservasi paket.
- Pengajuan pembatalan.
- Audit log reservasi.
- Pengurangan stok paket.
- Pembaruan profil dengan rollback.
- Penolakan akses reservasi pengguna lain.
- Pencegahan pengiriman reservasi berulang.

## 11. Catatan Integrasi

Pengujian backend dasar telah berhasil
dijalankan pada database lokal XAMPP.

Pekerjaan yang masih diperlukan:

- Integrasi fungsi backend dengan frontend User.
- Pengujian formulir melalui browser.
- Pengujian kartu pengambilan dengan Staff.
- Pengujian alur reservasi lintas role.
- Deployment dan pengujian URL live.

File konfigurasi database lokal dan file
pengujian sementara tidak boleh dipublikasikan.

## Integrasi frontend dan validasi akhir

Halaman katalog, detail alat/paket, keranjang, riwayat, kartu pengambilan dan profil menggunakan fungsi backend yang telah tersedia. Beranda mengambil alat, paket, artikel terbit, dan basecamp dari database. Keranjang disimpan pada sesi dan dikosongkan setelah transaksi berhasil. Durasi sewa dihitung inklusif.

Alur pengujian: User membuat reservasi dummy (`pending/pending`), Staff mengonfirmasi (`confirmed/pending`), Staff membuka Detail dan memvalidasi pembayaran dummy (`confirmed/paid`), User membuka kartu pengambilan, Staff melakukan serah terima (`rented`) dan pengembalian (`completed`). Validasi pembayaran mengunci booking dan record pembayaran, memeriksa pembatalan aktif dan nominal, lalu mengubah kedua status pembayaran serta audit log dalam satu transaksi. Tidak ada payment gateway atau transaksi uang asli.

Tes aturan pembayaran tanpa database: `php tests/payment_validation.php`. Pengujian transaksi MariaDB dan alur browser User–Staff tetap diperlukan. Alamat, kontak darurat, dan perubahan kata sandi User belum tersedia. Jangan gunakan database berisi akun pribadi untuk hosting.
