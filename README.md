# CampRent — Reservasi Persewaan Alat Camping

CampRent merupakan aplikasi web manajemen reservasi persewaan perlengkapan camping yang dikembangkan untuk proyek UAS Pemrograman Web, Kelas A. Sistem dibangun menggunakan **PHP Native, PDO, dan MySQL/MariaDB** tanpa framework backend.

Aplikasi menghubungkan proses pemesanan pelanggan dengan pengelolaan reservasi, inventaris, pengambilan, pengembalian, pembatalan, dan administrasi oleh Staff dan Admin.

## Tim Pengembang

| Anggota | Tanggung jawab |
| --- | --- |
| Akhilla | Frontend User |
| Natasya | Frontend Staff & Admin |
| Difa | Backend User dan inti reservasi |
| Ani | Backend Staff & Admin |

## Teknologi

- PHP Native (lingkungan pengembangan PHP 8.2)
- PDO dan MySQL/MariaDB
- HTML, CSS, dan JavaScript
- Apache (XAMPP)
- Git dan GitHub

## Fitur Aplikasi

### User

- Registrasi, login, dan logout.
- Katalog perlengkapan dan paket camping.
- Pemesanan, pembayaran, dan riwayat reservasi.
- Pengajuan pembatalan reservasi.
- Kartu pengambilan perlengkapan.
- Artikel camping dan halaman profil.

### Staff

- Dashboard operasional dan ringkasan aktivitas reservasi.
- Pencarian, filter, detail, konfirmasi, dan penolakan reservasi.
- Validasi pembayaran dummy setelah reservasi dikonfirmasi (bukan transaksi uang sungguhan).
- Pembuatan kode pickup serta verifikasi kode dan checklist saat serah terima.
- Review pengajuan pembatalan dan pencatatan refund.
- Pengembalian perlengkapan, deposit, kerusakan, dan kehilangan.
- Pengelolaan peralatan, kategori, paket, stok per basecamp, dan checklist.
- Pengelolaan artikel.
- Laporan operasional, ekspor CSV, dan cetak laporan melalui browser (Save as PDF).

### Admin

- Akses pengelolaan operasional sesuai hak akses Admin.
- Manajemen akun, role, dan status aktif pengguna.
- Audit log dan ekspor data akun serta audit.
- Penyelesaian kompensasi, termasuk penghapusan kewajiban kompensasi (waived).

Daftar fitur menggambarkan cakupan aplikasi. Pengujian integrasi seluruh alur User–Staff dan beberapa skenario tambahan masih perlu diselesaikan.

## Cara Menjalankan di Lokal

### 1. Persiapan

Pasang XAMPP dan aktifkan Apache serta MySQL. Pastikan ekstensi PHP PDO MySQL, mbstring, dan fileinfo tersedia.

### 2. Clone repository

Jalankan dari folder `htdocs` atau subfolder proyek di dalamnya:

```bash
git clone https://github.com/natasyalrr/camprent-reservasi.git
cd camprent-reservasi
git switch main
git pull --ff-only origin main
```

### 3. Siapkan database

1. Buka `http://localhost/phpmyadmin/`.
2. Buat database baru, misalnya `camprent_final`, dengan karakter set `utf8mb4`.
3. Pilih database tersebut dan buka menu **Import**.
4. Impor `database/camprent_final.sql` setelah file tersebut tersedia di branch `main`.
5. Pastikan proses import berhasil dan 20 tabel tersedia.

Gunakan database final untuk instalasi baru. Jangan mengimpor `camprent_recovery.sql` dan `camprent_final.sql` ke database yang sama. Jika file final belum tersedia pada branch `main`, gunakan salinan final yang diserahkan oleh tim secara privat.

### 4. Konfigurasi koneksi database

Salin `config/database.example.php` menjadi `config/database.local.php`, kemudian sesuaikan host, nama database, username, dan password mengikuti format konfigurasi yang tersedia.

Contoh perintah PowerShell dari root proyek:

```powershell
Copy-Item config/database.example.php config/database.local.php
```

Jalankan perintah salin hanya jika file konfigurasi lokal belum ada. Jangan menimpa konfigurasi yang sedang digunakan. File `database.local.php` tidak boleh dimasukkan ke commit.

Pastikan folder unggahan yang digunakan aplikasi dapat ditulis oleh PHP dan aturan keamanan `.htaccess` tetap aktif.

### 5. Buka aplikasi

```text
http://localhost/camprent-reservasi/
```

Sesuaikan URL dengan lokasi folder proyek di dalam `htdocs`.

## Akun Demo

| Role | Email | Password |
| --- | --- | --- |
| Admin | <admin@demo.test> | Admin#2026 |
| Staff | <staff@demo.test> | Staff#2026 |
| User | <user@demo.test> | User#2026 |

Akun ini disediakan untuk demonstrasi dan penilaian UAS pada lingkungan lokal atau lingkungan dengan akses terkendali. Password disimpan dalam bentuk hash. Jangan menggunakan kredensial demo yang dipublikasikan ini untuk akses Admin atau Staff pada situs yang terbuka tanpa pembatasan akses. Verifikasi login setelah import database. Pada XAMPP lokal, tambahkan `'show_demo_accounts' => true,` ke array di `config/database.local.php` untuk mengaktifkan Akun Demo Cepat dan login dengan password demo bawaan (hanya koneksi loopback). Di hosting jangan aktifkan opsi ini; ganti password akun demo dengan password unik sebelum publikasi.

## Alur Reservasi

1. User memilih perlengkapan atau paket, basecamp, dan tanggal sewa.
2. User membuat reservasi dan mengikuti proses pembayaran aplikasi.
3. Staff memeriksa detail reservasi dan ketersediaan stok sebelum mengambil keputusan.
4. Konfirmasi reservasi menghasilkan kode pickup apabila belum tersedia.
5. Serah terima dilakukan untuk reservasi confirmed dan paid yang memenuhi validasi, tidak memiliki pembatalan aktif, serta berada dalam periode pengambilan yang diizinkan. Staff memverifikasi kode dan checklist.
6. Setelah serah terima berhasil, status reservasi menjadi `rented`.
7. Staff memproses pengembalian dan kondisi barang, termasuk deposit atau kompensasi jika diperlukan. Reservasi yang selesai menjadi `completed`.

Pembatalan diproses melalui pengajuan serta keputusan Staff/Admin sesuai aturan status transaksi. Refund dan kompensasi merupakan pencatatan proses; tidak berarti transfer dana otomatis telah dilakukan.

## Struktur Folder

```text
camprent-reservasi/
├── index.php
├── config/
├── includes/
├── assets/
├── auth/
├── user/
├── staff/
├── admin/
├── actions/
├── uploads/
├── database/
│   ├── camprent_recovery.sql
│   └── camprent_final.sql
├── docs/
│   ├── BACKEND-USER.md
│   ├── BACKEND-STAFF-ADMIN.md
│   ├── DOKUMENTASI.md
│   ├── PANDUAN-TIM.md
│   └── PEMBAGIAN-KERJA.md
└── README.md
```

Struktur database di atas mengikuti rencana finalisasi repository.

| Folder | Keterangan |
| --- | --- |
| `config/` | Konfigurasi aplikasi dan database |
| `includes/` | Koneksi, autentikasi, fungsi bantu, layout, dan pengambilan data |
| `assets/` | CSS, JavaScript, dan gambar bawaan |
| `auth/` | Halaman autentikasi |
| `user/` | Halaman pelanggan |
| `staff/` | Halaman operasional Staff |
| `admin/` | Halaman administrasi |
| `actions/` | Endpoint pemrosesan data dan validasi backend |
| `uploads/` | Penyimpanan gambar unggahan dengan aturan keamanan |
| `database/` | File SQL database |
| `docs/` | Dokumentasi proyek |

Halaman bertugas menampilkan data dan form, sedangkan action menangani validasi, operasi database, serta pengalihan halaman. File pendukung digunakan bersama sesuai kebutuhan modul.

## Database

| File | Keterangan |
| --- | --- |
| `database/camprent_recovery.sql` | Arsip database versi sebelumnya |
| `database/camprent_final.sql` | Database hasil cleanup untuk demonstrasi UAS |

Database final mempertahankan contoh reservasi, pickup, pengembalian, pembatalan, deposit, dan klaim kerusakan. Data pengujian yang tidak diperlukan telah dibersihkan, identitas pelanggan disamarkan, dan referensi bukti pembayaran lokal dummy dihapus.

### Hasil Validasi Database Final

| Pemeriksaan | Hasil |
| --- | --- |
| Tabel | 20 |
| Foreign key | 30 |
| Relasi lintas database | 0 |
| Reservasi | 13 |
| Akun pengguna | 7 |
| Jenis peralatan | 6 |
| Stok peralatan per basecamp | 24 record |
| Pembatalan | 4 record |
| Pickup | 4 record |
| Pengembalian | 5 record |
| Minimal tiga record per tabel | Terpenuhi |
| Selisih subtotal reservasi dan item | 0 |
| Stok tidak valid | 0 |
| Mysqlcheck database final | 20/20 OK |
| Uji import ulang | Berhasil |
| Mysqlcheck hasil import | 20/20 OK |

Hasil tersebut berasal dari pemeriksaan lokal tanggal 7 Desember 2026. Pemeriksaan struktur dan import database tidak menggantikan pengujian fungsi aplikasi.

## Keamanan dan Validasi

- Pemeriksaan sesi dan hak akses berdasarkan role pada backend yang dilindungi.
- PDO prepared statements untuk parameter input.
- Password hashing dan verifikasi password melalui PHP.
- Token CSRF pada aksi perubahan data yang ditinjau.
- Validasi input dan escaping output pada halaman terkait.
- Transaksi dan penguncian data pada proses kritis reservasi, pembatalan, dan serah terima.
- Validasi ukuran dan jenis file unggahan serta pembatasan eksekusi skrip.
- Pembatasan akses bukti pembayaran dan ekspor data sensitif.
- Audit log untuk aktivitas penting.

Kontrol tersebut bukan jaminan keamanan menyeluruh. Konfigurasi lokal, backup privat, bukti pembayaran, dan data pribadi tidak boleh dipublikasikan. File SQL yang dibagikan melalui repository harus bebas dari informasi sensitif, termasuk detail audit log.

## Status Pengujian dan Catatan

- Pengujian lokal backend Staff–Admin mencakup reservasi, pembatalan, inventaris, artikel, pengembalian, akun, audit log, laporan, dan ekspor.
- Pengujian pickup dan serah terima mencakup validasi kode, checklist, perubahan status reservasi, audit log, dan pengembalian setelah pickup.
- Database final telah diuji import pada database terpisah.
- Beberapa reservasi lama berstatus paid atau pending belum memiliki record di tabel `payments`. Konsistensi data historis tersebut perlu diperhatikan pada laporan dan pengujian pembayaran.
- Tanggal pickup pada reservasi lama sudah lewat. Untuk demonstrasi alur lengkap, lakukan transaksi baru melalui aplikasi pada lingkungan pengujian.
- Pengujian end-to-end User–Staff, login pada database hasil import, dan pengujian setelah hosting masih perlu dikonfirmasi.

## Aturan Kerja Tim

- Gunakan branch pekerjaan untuk perubahan fitur, database, atau dokumentasi.
- Ambil versi terbaru dari `main` sebelum memulai pekerjaan.
- Gunakan pesan commit yang jelas, misalnya `feat:`, `fix:`, `docs:`, atau `chore:`.
- Koordinasikan perubahan skema, status transaksi, autentikasi, dan file bersama.
- Periksa perubahan sebelum commit, kemudian ajukan pull request ke `main`.
- Jangan commit konfigurasi database lokal, backup privat, atau file testing yang tidak diperlukan.

## Dokumentasi

- [Backend User](docs/BACKEND-USER.md)
- [Backend Staff & Admin](docs/BACKEND-STAFF-ADMIN.md)
- [Dokumentasi Proyek](docs/DOKUMENTASI.md)
- [Panduan Tim](docs/PANDUAN-TIM.md)
- [Pembagian Kerja](docs/PEMBAGIAN-KERJA.md)

CampRent dikembangkan untuk kebutuhan pembelajaran dan demonstrasi proyek UAS Pemrograman Web.

### Pemeriksaan sebelum hosting

- Gunakan database hasil cleanup yang tidak berisi akun atau transaksi pengujian pribadi. Import melalui panel database, bukan melalui URL publik.
- Atur password unik untuk akun Admin, Staff, dan User demo; jangan aktifkan `show_demo_accounts` di hosting. Kredensial bawaan yang tercantum di dokumentasi bukan kredensial produksi.
- Jangan unggah direktori `database`, `docs`, `tests`, skrip `test_*.php`, arsip, atau cadangan ke document root. Aturan `.htaccess` tambahan hanya perlindungan lapis kedua pada Apache; pastikan tidak diabaikan oleh konfigurasi server. Simpan konfigurasi lokal dan bukti pembayaran di lokasi terlindung.
- Aktifkan HTTPS, `display_errors=Off`, dan logging server. Uji akses URL ke file SQL, konfigurasi, skrip pengujian, dan penyimpanan bukti harus ditolak (403/404). Uji gambar dan halaman aplikasi tetap dapat diakses. Jika hosting menggunakan Nginx, atur penolakan akses di konfigurasi server, karena `.htaccess` tidak berlaku.
- Uji alur baru User → Staff → User menggunakan salinan database. Jalankan `php tests/backend_user.php` dan `php tests/payment_validation.php` dari terminal. Validasi nominal, status, pembatalan, dan penolakan validasi ganda sebelum demo pickup. Pembayaran adalah simulasi.
