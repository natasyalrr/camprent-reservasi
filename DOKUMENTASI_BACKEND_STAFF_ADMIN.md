# Dokumentasi Backend Staff & Admin — CampRent

Dokumentasi implementasi, integrasi database, pengujian, dan catatan pemeliharaan backend sistem reservasi perlengkapan camping CampRent.

| Informasi | Keterangan |
| --- | --- |
| Repository | [camprent-reservasi](https://github.com/natasyalrr/camprent-reservasi) |
| Branch pekerjaan | `backend/reservasi` |
| Lingkup | Backend Staff dan Admin |
| Teknologi | PHP 8.2, PDO, MariaDB/MySQL, Apache (XAMPP) |
| Database | `camprent_db` |
| Tanggal pengujian | 5 Desember 2026 |
| Status | Implementasi utama tersedia; verifikasi tambahan dan final commit belum selesai |

## 1. Tujuan dan lingkup pekerjaan

Backend Staff dan Admin menghubungkan halaman pengelolaan operasional dengan database melalui PDO, menggantikan data dummy pada fitur yang telah diintegrasikan, memvalidasi transaksi, serta mencatat aktivitas penting dalam audit log. Lingkup pekerjaan mencakup dashboard, reservasi, pembatalan, pengembalian, inventaris, artikel, laporan, manajemen akun, dan audit log. Integrasi dengan keranjang, checkout, serta katalog publik bagian User memerlukan koordinasi dengan anggota tim terkait.

## 2. Persiapan lingkungan lokal

1. Siapkan XAMPP dengan Apache dan MariaDB/MySQL serta PHP 8.2.
2. Clone repository jika belum tersedia. Untuk pengembangan branch ini, gunakan:

   ```bash
   git clone https://github.com/natasyalrr/camprent-reservasi.git
   cd camprent-reservasi
   git switch backend/reservasi
   ```

3. Letakkan proyek pada document root Apache (misalnya `D:\xampp\htdocs\pemweb\uascamp\camprent-reservasi`).
4. Siapkan database `camprent_db` menggunakan skema dan data awal resmi yang disepakati tim. Jangan mengimpor data pengujian lokal ke database produksi.
5. Salin `config/database.example.php` menjadi `config/database.local.php`, lalu sesuaikan koneksi dengan lingkungan lokal. Jangan commit kredensial lokal.
6. Pastikan ekstensi PDO MySQL, mbstring, dan fileinfo tersedia, serta folder `uploads/images/` dapat ditulis oleh PHP. Pertahankan aturan keamanan `uploads/.htaccess`.
7. Jalankan Apache dan MySQL, kemudian akses `http://localhost/pemweb/uascamp/camprent-reservasi/` atau URL yang sesuai dengan lokasi instalasi.
8. Login menggunakan akun Staff atau Admin yang tersedia pada database lokal. Kredensial tidak dicantumkan dalam dokumen ini.

## 3. Pembagian hak akses

| Fitur | Staff | Admin | User |
| --- | --- | --- | --- |
| Dashboard operasional | Ya | Ya | Tidak |
| Reservasi, pembatalan, pengembalian | Ya | Ya | Tidak melalui endpoint Staff |
| Inventaris dan kategori | Ya | Ya | Tidak |
| Pengelolaan artikel | Ya | Ya | Tidak |
| Laporan operasional | Ya | Ya | Tidak |
| Penyelesaian kompensasi berbayar | Ya | Ya | Tidak |
| Penghapusan kewajiban kompensasi (waived) | Tidak | Ya | Tidak |
| Manajemen akun | Tidak | Ya | Tidak |
| Audit log dan ekspor akun/audit | Tidak | Ya | Tidak |

Hak akses di atas menggambarkan rancangan backend yang diimplementasikan. Pengujian seluruh kombinasi role dan endpoint belum dilakukan secara menyeluruh.

## 4. Fitur dan alur kerja

### 4.1 Dashboard

- Menampilkan statistik reservasi, transaksi, antrean, dan kondisi stok berdasarkan database.
- Menampilkan grafik aktivitas 14 hari dan ringkasan operasional.
- Perbaikan query agregasi dan tata letak grafik telah dilakukan; hasil visual akhir perlu dikonfirmasi ulang.

### 4.2 Reservasi

- Menampilkan daftar reservasi, pencarian, filter, detail, dan pagination.
- Konfirmasi reservasi memeriksa kebutuhan stok, termasuk komponen paket, serta menggunakan transaksi dan penguncian data untuk mengurangi risiko konflik stok.
- Penolakan reservasi memerlukan alasan sesuai aturan backend.
- Keputusan dicatat dalam audit log. Skenario stok tidak cukup, penolakan, dan pengulangan aksi belum seluruhnya diuji.

### 4.3 Pembatalan dan refund

- Menampilkan pengajuan pembatalan dan mendukung keputusan persetujuan atau penolakan.
- Penolakan memerlukan alasan. Nilai refund divalidasi terhadap pembayaran yang tercatat.
- Status refund dibedakan dari status keputusan pembatalan. `pending` tidak berarti uang telah ditransfer.
- Tidak ada integrasi transfer otomatis; kebijakan penalti dan penyelesaian refund pending perlu disepakati lebih lanjut.

### 4.4 Pengembalian dan klaim kerusakan

- Memproses pengembalian barang, kondisi barang, kerusakan, serta perubahan status reservasi.
- Menghitung potongan deposit dan pengembalian deposit sesuai skenario pengembalian.
- Mencatat konfirmasi pengembalian dana secara manual ketika diperlukan.
- Memperbarui stok tidak layak sewa dan mencatat klaim kerusakan.
- Kompensasi dapat diselesaikan sebagai `paid` atau, khusus Admin, `waived`. Nilai `replacement_amount` pada implementasi pengembalian digunakan untuk kewajiban kompensasi tambahan setelah alokasi deposit; semantik ini perlu diselaraskan dengan bagian lain.

### 4.5 Inventaris alat dan kategori

- Tambah, ubah, penghapusan/penonaktifan alat, pengelolaan kategori, pencarian, filter, serta stok per basecamp.
- Stok layak sewa dihitung dari total unit dikurangi unit tidak layak. Nilai stok tidak layak tidak boleh melebihi total stok.
- Mendukung checklist serah terima serta upload foto JPEG, PNG, dan WEBP maksimal 2 MiB (2.097.152 byte).
- Foto disimpan dalam `uploads/images/` menggunakan nama unik; path disimpan pada `equipment.image_path`.
- Placeholder digunakan jika foto kosong atau gagal dimuat.
- Edit alat mempertahankan spesifikasi lama ketika field berat, kapasitas, ketahanan cuaca, dimensi, dan material tidak dikirim oleh form.
- Pengujian CRUD kategori, tampilan foto bawaan, dan regresi spesifikasi lama masih perlu konfirmasi akhir.

### 4.6 Artikel

- Tambah, ubah, hapus, simpan draft, publikasi, pencarian, dan filter status artikel.
- Aktivitas pembuatan, perubahan, dan penghapusan tercatat pada audit log.
- Integrasi kategori artikel, cover, editor rich text, pin, jumlah pembaca, dan tampilan publik belum dipastikan lengkap.

### 4.7 Manajemen akun

- Admin dapat melihat, mencari, memfilter, membuat akun, mengubah role, serta mengaktifkan atau menonaktifkan akun pengguna.
- Email divalidasi dan dicek duplikasinya melalui backend serta UNIQUE index database.
- Password akun baru disimpan menggunakan `password_hash()`; validasi panjang dan kompleksitas diterapkan.
- Admin tidak boleh mengubah role atau menonaktifkan akun sendiri. Perlindungan admin aktif diterapkan pada proses pengelolaan akun.
- Akun nonaktif ditolak pada pengujian login. Fitur reset password melalui email, OTP, dan autentikasi dua faktor belum menjadi cakupan implementasi ini.

### 4.8 Audit log

- Menampilkan pelaku, waktu, jenis aktivitas, entitas, nilai lama/baru, dan alamat IP yang tercatat.
- Menyediakan pencarian, filter aktivitas, pengguna, tanggal, detail perubahan, dan ekspor CSV.
- Akses dibatasi untuk Admin. Tidak menyediakan fungsi edit/hapus log pada halaman ini.
- Password tidak dimasukkan dalam log pembuatan akun. Audit log merupakan riwayat aktivitas aplikasi, bukan jaminan log yang kebal perubahan di tingkat database.

### 4.9 Laporan dan ekspor

- Ringkasan, grafik, laporan reservasi, pembatalan, stok, dan filter periode/basecamp.
- Ekspor CSV harian, reservasi, pembatalan, stok, pengembalian, data mentah, akun, dan audit.
- Ekspor akun serta audit khusus Admin.
- Cetak laporan melalui halaman print dan dialog cetak browser (Save as PDF), bukan generator PDF server-side.
- CSV data mentah dapat diakses melalui endpoint `type=raw`; keberadaan tombol khusus di UI belum dikonfirmasi.

## 5. Struktur file dan endpoint

| Halaman / modul | File |
| --- | --- |
| Dashboard | `staff/dashboard.php` |
| Reservasi | `staff/reservasi.php` |
| Pembatalan | `staff/pembatalan.php` |
| Pengembalian | `staff/pengembalian.php` |
| Alat dan kategori | `staff/alat.php` |
| Artikel | `staff/artikel.php` |
| Laporan | `staff/laporan.php` |
| Manajemen akun | `admin/akun.php` |
| Audit log | `admin/audit-log.php` |

| Endpoint | Metode | Fungsi |
| --- | --- | --- |
| `actions/reservasi/confirm.php` | POST | Keputusan reservasi |
| `actions/pembatalan/review.php` | POST | Review pembatalan dan refund |
| `actions/pengembalian/process.php` | POST | Proses pengembalian, deposit, dan kondisi barang |
| `actions/pengembalian/compensation.php` | POST | Penyelesaian kompensasi |
| `actions/alat/save.php` | POST multipart | Tambah/ubah alat, stok, checklist, foto |
| `actions/alat/delete.php` | POST | Hapus/nonaktifkan alat |
| `actions/alat/kategori.php` | POST | Pengelolaan kategori |
| `actions/artikel/save.php` | POST | Tambah/ubah artikel |
| `actions/artikel/delete.php` | POST | Hapus artikel |
| `actions/admin/create.php` | POST | Tambah akun |
| `actions/admin/user.php` | POST | Perubahan role dan status akun |
| `actions/laporan/export.php` | GET | Ekspor CSV berdasarkan parameter `type` |
| `actions/laporan/print.php` | GET | Tampilan laporan untuk dicetak |

File pendukung utama:

- `includes/bootstrap.php`, `includes/db.php`: konfigurasi dan koneksi database.
- `includes/staff_helpers.php`, `includes/staff_remaining.php`: fungsi bantu transaksi, akses, validasi, flash message, upload, serta audit.
- `includes/staff_article_data.php`, `includes/staff_report_data.php`: pengambilan data artikel dan laporan.
- `includes/admin_account_data.php`, `includes/admin_audit_data.php`: pengambilan data akun dan audit.
- `uploads/.htaccess`: membatasi eksekusi skrip dan directory listing pada folder upload.

Contoh ekspor data mentah: `actions/laporan/export.php?type=raw`. Parameter tipe yang tersedia: `harian`, `reservasi`, `pembatalan`, `stok`, `pengembalian`, `raw`, `akun`, `audit`. Akses tetap memerlukan sesi dan role yang sesuai.

## 6. Integrasi database

| Modul | Tabel terkait |
| --- | --- |
| Akun | `users` |
| Reservasi | `bookings`, `booking_items`, `payments`, `packages`, `package_items` |
| Pembatalan | `cancellations`, `bookings`, `payments` |
| Pengembalian | `returns`, `return_items`, `deposit_records`, `damage_reports`, `equipment_stocks`, `bookings` |
| Inventaris | `equipment`, `categories`, `equipment_stocks`, `equipment_checklists`, `basecamps` |
| Artikel | `articles` |
| Audit | `audit_logs` |
| Laporan | Agregasi data dari tabel operasional terkait |

Alur perubahan data: permintaan form → pemeriksaan sesi/role dan CSRF → validasi input → operasi PDO → transaksi dan audit bila diterapkan → commit atau rollback → flash message dan redirect.

## 7. Keamanan dan validasi

- Pemeriksaan sesi dan role Staff/Admin, termasuk pemeriksaan status aktif pada endpoint yang menggunakan `remaining_role()`.
- Validasi metode POST dan token CSRF pada aksi perubahan data yang ditinjau.
- Prepared statement PDO untuk parameter input; escaping output HTML menggunakan helper `e()` pada tampilan terkait.
- Transaksi database dan penguncian baris pada proses kritis yang memerlukannya.
- Validasi upload berdasarkan error PHP, ukuran, MIME, pemeriksaan gambar, dan nama file acak; pembatasan eksekusi skrip di folder upload.
- Password hashing, UNIQUE email, perlindungan akun Admin sendiri.
- Ekspor CSV menggunakan pembatasan akses dan mitigasi formula injection pada implementasi yang dikerjakan.
- Konfigurasi lokal dan file upload hasil pengujian tidak boleh dimasukkan ke commit.

Catatan: daftar ini mendokumentasikan kontrol yang diterapkan, bukan hasil penetration test atau jaminan keamanan menyeluruh.

## 8. Hasil final testing

Pengujian dilakukan pada lingkungan lokal dengan data simulasi. Hasil berikut berasal dari laporan penguji, output terminal, dan query phpMyAdmin yang telah diperiksa selama pengembangan.

| ID | Modul | Hasil |
| --- | --- | --- |
| FT-01 | Syntax PHP | 41/41 file lulus, 0 error (folder actions, admin, staff, includes) |
| FT-02 | Git | Pemeriksaan dasar lulus; branch benar dan `git diff --check` tanpa error |
| FT-03 | Keamanan akses | Sebagian teruji; pengujian akses Audit Log dan ekspor sensitif lulus |
| FT-04 | Dashboard | Sebagian teruji; retest grafik setelah revisi diperlukan |
| FT-05 | Reservasi | 16/21 lulus; skenario lain belum selesai diuji |
| FT-06 | Pembatalan/refund | Transaksi utama lulus; transfer refund bukan bagian yang terverifikasi |
| FT-07 | Pengembalian/klaim | Transaksi utama lulus; beberapa skenario negatif belum diuji |
| FT-08 | Alat/kategori | Tambah dan edit alat, penyimpanan stok dan file foto terverifikasi; pengujian akhir belum lengkap |
| FT-09 | Artikel | 15/15 lulus |
| FT-10 | Manajemen akun | 18/18 lulus setelah uji ulang email duplikat |
| FT-11 | Audit log | 16/16 lulus |
| FT-12 | Laporan dan ekspor | 19/19 lulus |
| FT-13 | Pemeriksaan database | 6/6 pemeriksaan lulus |
| FT-14 | Dokumentasi | Dokumen ini disusun; menunggu review |
| FT-15 | Commit dan push akhir | Belum dilakukan pada saat dokumentasi disusun |

**Rekap FT-09 sampai FT-13: 74/74 pengujian lulus.** Angka tersebut tidak mewakili semua pengujian proyek; skenario yang belum diuji tidak dihitung sebagai lulus.

### 8.1 Bukti pemeriksaan database (snapshot pengujian lokal)

- Reservasi: 11 baris — 1 pending, 2 confirmed, 1 rented, 2 cancelled, 5 completed.
- Konsistensi stok: 0 baris dengan stok negatif atau unit tidak layak melebihi total.
- Deposit: Rp800.000 tercatat; Rp350.000 dikembalikan, Rp250.000 dipotong, Rp200.000 masih berstatus received.
- Pembatalan: 2 approved, 1 rejected; salah satu refund Rp100.000 masih pending.
- Klaim: 2 paid dan 1 waived; tidak ada klaim pending dalam hasil query tersebut.
- Alat testing: total 8 unit, 0 tidak layak, masing-masing 2 unit di Bandung, Lombok, Malang, dan Yogyakarta.
- Email pengguna: UNIQUE index tersedia, tidak ditemukan duplikasi, notifikasi "Email sudah terdaftar." berhasil muncul pada uji ulang.
- Audit log: 17 jenis aktivitas dan 36 catatan pada snapshot pemeriksaan.

Angka nominal tersebut merupakan data simulasi dan status pencatatan aplikasi, bukan bukti transfer dana nyata.

### 8.2 Query verifikasi yang dapat digunakan ulang

```sql
SELECT booking_status, COUNT(*) AS jumlah
FROM bookings GROUP BY booking_status;

SELECT * FROM equipment_stocks
WHERE total_units < 0 OR unavailable_units < 0
   OR unavailable_units > total_units;

SELECT * FROM deposit_records;
SELECT * FROM cancellations;
SELECT * FROM damage_reports;

SELECT * FROM equipment_stocks
WHERE equipment_id = 'tenda-testing-camprent';

SELECT email, COUNT(*) AS jumlah
FROM users GROUP BY email HAVING COUNT(*) > 1;

SELECT action, COUNT(*) AS jumlah
FROM audit_logs GROUP BY action ORDER BY action;
```

Query bersifat read-only. Query khusus alat testing dapat menghasilkan 0 baris setelah data simulasi dibersihkan.

## 9. Perbaikan bug yang dilakukan

| Masalah | Perbaikan / hasil |
| --- | --- |
| Grafik dashboard tersusun vertikal | Grid 14 kolom dibuat eksplisit; retest tampilan diperlukan |
| Form pengembalian belum mengirim konfirmasi refund | Menambahkan input `refund_confirmed` sesuai validasi backend; transaksi utama berhasil diuji |
| Label stok tidak jelas | Memisahkan label total stok dan tidak layak sewa |
| Foto kosong menggunakan gambar tenda default | Menggunakan placeholder netral dan fallback untuk gambar gagal dimuat |
| Upload PNG melebihi 2 MiB | Validasi berhasil menolak; uji JPG kecil berhasil menyimpan file dan path |
| File gambar upload gagal diakses | Menghapus sintaks PowerShell yang keliru di `.htaccess` tanpa menghapus aturan keamanan |
| Edit alat berisiko mengosongkan spesifikasi | Mempertahankan nilai lama ketika field tidak dikirim; retest regresi diperlukan |
| Email duplikat sempat dilaporkan gagal | Verifikasi UNIQUE index dan validasi backend; uji ulang notifikasi berhasil |
| Debug upload sementara | Dihapus; pemeriksaan terakhir tidak menemukan marker debug |

## 10. Keterbatasan dan tindak lanjut

- [ ] Verifikasi end-to-end User → keranjang → checkout → reservasi Staff. Saat pengujian, bagian User masih terkendala keranjang/checkout dan file layout yang belum tersedia. Placeholder lokal tidak dimasukkan ke Git.
- [ ] Uji sisa skenario reservasi: stok tidak cukup, penolakan, dan aksi berulang.
- [ ] Uji skenario pengembalian barang hilang, penolakan waiver oleh Staff, serta aksi berulang.
- [ ] Konfirmasi grafik dashboard, CRUD kategori, hasil visual foto upload, path foto bawaan, dan preservasi spesifikasi alat lama.
- [ ] Koordinasikan kebijakan refund pending, penalti, serta semantik kompensasi dengan tim.
- [ ] Lengkapi pengujian keamanan akses lintas role dan integrasi katalog publik.
- [ ] Review perubahan terakhir sebelum staging, commit, push, dan PR.

Tidak semua keterbatasan di atas merupakan bug yang telah terbukti; sebagian merupakan skenario yang belum terverifikasi atau fitur di luar lingkup backend Staff/Admin.

## 11. Prosedur pemeriksaan sebelum commit

Contoh pemeriksaan syntax pada PowerShell dari root proyek:

```powershell
$files = Get-ChildItem -Path actions,admin,staff,includes -Recurse -Filter *.php
$errors = @()
foreach ($file in $files) {
    $result = & D:\xampp\php\php.exe -l $file.FullName 2>&1
    if ($LASTEXITCODE -ne 0) { $errors += $result }
}
Write-Host "Total file PHP: $($files.Count)"
Write-Host "Total error: $($errors.Count)"
$errors
```

Pemeriksaan Git:

```bash
 git status
 git diff --check
 git diff --stat
 git ls-files uploads/ config/
 git diff --cached --name-only
```

Pastikan `config/database.local.php`, gambar testing, dump database lokal, file layout sementara User, dan kode debugging tidak ikut di-stage. Gunakan staging berdasarkan nama file yang sudah direview, bukan `git add .` tanpa pemeriksaan. Push hanya ke branch pekerjaan setelah commit disetujui; PR ke `main` dilakukan sesuai koordinasi tim, bukan push langsung ke main.

## 12. Kesimpulan

Backend Staff dan Admin CampRent telah mengintegrasikan fungsi operasional utama dengan database dan menyediakan kontrol akses, validasi transaksi, serta pencatatan audit. Pengujian syntax terakhir menunjukkan 41 file PHP tanpa error. Modul artikel, manajemen akun, audit log, laporan/ekspor, dan pemeriksaan database memperoleh 74/74 hasil lulus berdasarkan skenario yang dilaporkan. Penyelesaian seluruh integrasi sistem tetap bergantung pada verifikasi tambahan dan koordinasi dengan bagian User. Dokumentasi ini menjadi acuan handover dan review sebelum final commit.
