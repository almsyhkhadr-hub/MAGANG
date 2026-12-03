# SI-MBULAN (versi web)

Aplikasi web pengganti spreadsheet **SI-MBULAN** untuk memantau permohonan SMKHP / *Health Certificate*
di BBPPMHKP Surabaya I. Satu permohonan dikerjakan bergantian oleh beberapa petugas (Front, Verifikator,
Scanning Cesium, Input 2/3/5, Cetak, Bendahara PNBP, Arsip). Setiap petugas melihat antrian kerjanya
sendiri, dan status dokumen dihitung otomatis.

- Tidak terhubung ke Google Sheets. Data permohonan dimulai dari kosong.
- Master data (UPI, pegawai, kode blanko, box arsip, lab LHU) diambil sekali dari file Excel lewat perintah import.
- Rancangan lengkap (skema database, peran, aturan, keputusan) ada di [docs/RENCANA.md](docs/RENCANA.md).

## Fitur

| Bagian | Isi |
|---|---|
| Permohonan | Satu tabel untuk semua bulan (filter periode). Form per tahap hanya berisi kolom tahap itu, dan petugas beserta waktunya terisi otomatis. |
| Antrian kerja | Daftar "menunggu saya" untuk tiap peran, dengan jumlahnya tampil di menu. |
| Aturan otomatis | Status dokumen, status cetak/HC/PNBP, cek Cesium, batas submit, dan periode dihitung sendiri seperti rumus Excel. |
| Validasi | Pilihan diambil dari master data, volume dan nilai wajib angka (format `13.940,50`), dan angka tidak wajar harus dikonfirmasi. Nomor aju dan PO tidak boleh dobel. |
| Modul | Register LHU Cesium-137 (kuota PO), Pengembalian Draft, Penomoran Seri UK, Jadwal harian Verifikator & PPHC. |
| Laporan | Dasbor (rentang tanggal), Rekap Bulanan, Rekap PNBP, dan ekspor Excel dari setiap tabel sesuai filter. |
| Riwayat | Siapa mengubah apa dan kapan, per permohonan. |
| Akun | Tidak ada registrasi publik: akun dibuat Admin. Satu akun boleh punya beberapa peran. Ada pembatasan percobaan login dan wajib password kuat. |

## Teknologi

Laravel 13 · Filament 5 (panel admin) · MariaDB (XAMPP) / MySQL (hosting) · spatie/laravel-permission
(peran) · spatie/laravel-activitylog (riwayat) · OpenSpout (baca/tulis Excel).
Tampilan berbahasa Indonesia, zona waktu `Asia/Jakarta`, format angka `1.234,56`.

---

## Kebutuhan

| Perangkat lunak | Versi | Catatan |
|---|---|---|
| Windows | 10 / 11 | |
| PHP | **8.3 atau lebih baru** (disarankan 8.4) | PHP bawaan XAMPP (8.0–8.2) **terlalu lama**, jadi PHP dipasang terpisah. |
| Ekstensi PHP | `intl`, `gd`, `zip`, `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `curl` | `intl` wajib untuk Filament. |
| Composer | 2.x | |
| XAMPP | versi apa saja dengan MariaDB 10.4+ | Dipakai **hanya untuk database** (MySQL/MariaDB + phpMyAdmin). Apache tidak perlu. |
| Node.js | tidak perlu | Aset Filament sudah jadi. |

## Instalasi di Windows + XAMPP

### 1. Pasang PHP 8.4 (terpisah dari XAMPP)

1. Unduh **PHP 8.4 – VS17 x64 Thread Safe (zip)** dari <https://windows.php.net/download/>, lalu ekstrak ke `C:\php84`.
2. Salin `C:\php84\php.ini-development` menjadi `C:\php84\php.ini`, lalu ubah isinya:
   - `extension_dir = "ext"`
   - hapus tanda `;` di depan `extension=curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `zip`, `exif`, `sodium`
   - `date.timezone = Asia/Jakarta`
   - `memory_limit = 512M`, `upload_max_filesize = 64M`, `post_max_size = 64M`
3. Tambahkan `C:\php84` ke **Path** (Pengaturan Windows → *Edit environment variables* → *Path* milik user).
4. Buka PowerShell **baru**, lalu cek:

   ```powershell
   php -v
   ```

   ```powershell
   php -m
   ```

   `php -v` harus menunjukkan 8.4.x, dan daftar `php -m` harus memuat `intl`, `gd`, `zip`, `pdo_mysql`.

PHP milik XAMPP tidak diubah, jadi phpMyAdmin tetap berjalan seperti biasa.

### 2. Pasang Composer

Jalankan **Composer-Setup.exe** dari <https://getcomposer.org/download/>. Saat ditanya lokasi PHP, pilih
`C:\php84\php.exe`. Lalu cek:

```powershell
composer -V
```

### 3. Ambil kode dan pasang paket

Salin atau *clone* folder proyek, buka PowerShell di folder itu, lalu jalankan:

```powershell
composer install
```

Perintah ini mengunduh paket ke folder `vendor/` dan menyalin aset Filament ke `public/`.

### 4. Siapkan database

1. Buka **XAMPP Control Panel** dan klik **Start** pada **MySQL**.
2. Buka phpMyAdmin (<http://localhost/phpmyadmin>) → tab **SQL**, lalu jalankan perintah di bawah.
   Ganti `GANTI_PASSWORD` dengan password database pilihan Anda.

```sql
CREATE DATABASE IF NOT EXISTS simbulan      CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS simbulan_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'simbulan'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD';
CREATE USER IF NOT EXISTS 'simbulan'@'127.0.0.1' IDENTIFIED BY 'GANTI_PASSWORD';

GRANT ALL PRIVILEGES ON simbulan.*      TO 'simbulan'@'localhost', 'simbulan'@'127.0.0.1';
GRANT ALL PRIVILEGES ON simbulan_test.* TO 'simbulan'@'localhost', 'simbulan'@'127.0.0.1';
FLUSH PRIVILEGES;
```

- `simbulan` adalah database aplikasi.
- `simbulan_test` khusus untuk test otomatis. Isinya **dihapus setiap kali test dijalankan**, jadi jangan pernah disamakan dengan `simbulan`.
- Collation `utf8mb4_unicode_ci` sengaja dipakai supaya backup bisa dipindah bolak-balik antara MariaDB (laptop) dan MySQL (hosting).

### 5. Isi file `.env`

```powershell
Copy-Item .env.example .env
```

```powershell
php artisan key:generate
```

Buka `.env` dengan editor teks, lalu isi:

| Kunci | Isi |
|---|---|
| `DB_PASSWORD` | password database dari langkah 4 |
| `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` | akun Admin pertama. Password minimal 10 karakter dan memuat huruf besar, huruf kecil, dan angka. |

Kunci lain (`APP_LOCALE=id`, `APP_TIMEZONE=Asia/Jakarta`, `SESSION_DRIVER=database`, dst.) sudah
berisi nilai yang benar. File `.env` berisi rahasia dan **tidak ikut di-commit**.

### 6. Buat tabel dan data awal

```powershell
php artisan migrate --seed
```

Perintah ini membuat semua tabel, lalu mengisi:
- peran beserta izinnya;
- daftar negara;
- pengaturan bawaan;
- satu akun Admin dari `.env`.

Aman dijalankan ulang karena tidak membuat data dobel.

### 7. Import master data dari Excel

Letakkan file Excel SI-MBULAN di folder `referensi/`, lalu jalankan:

```powershell
php artisan simbulan:import-master referensi/SI-MBULAN_2026.xlsx
```

- Yang dibaca hanya sheet `Database`: UPI, pegawai, kode blanko, box arsip, dan lab LHU.
- Spasi berlebih dirapikan dan duplikat dibuang. Perintah boleh dijalankan ulang tanpa membuat data dobel, dan suntingan yang sudah dibuat lewat web tidak ditimpa.
- Di akhir tampil ringkasan dan daftar konflik (mis. NIP bentrok) yang perlu dicek manual.
- Folder `referensi/` dan semua file `.xlsx` **tidak pernah di-commit**, karena berisi data pribadi (NIP pegawai, data perusahaan).

### 8. Jalankan aplikasi

```powershell
php artisan serve
```

Buka <http://127.0.0.1:8000>, lalu masuk dengan email dan password Admin dari `.env`.

### 9. Langkah pertama setelah masuk

1. **Pengaturan → Pengguna**: buat akun untuk setiap petugas, pilih perannya (boleh lebih dari satu), lalu tautkan ke data pegawai. Petugas tidak bisa mendaftar sendiri.
2. **Pengaturan → Pengaturan Aplikasi**: cek prefix nomor referensi HC, kode UPT Seri UK, batas submit, dan ambang volume.
3. **Modul → Jadwal Harian**: isi jadwal Verifikator & PPHC, yang dipakai untuk mengurutkan pilihan petugas di form.

---

## Menjalankan test otomatis

Test memakai database `simbulan_test` (diatur di `phpunit.xml`) dengan user dan password yang sama dari `.env`.
Setiap test mulai dari database kosong dan **hanya memakai data palsu**; tidak ada file Excel asli yang dibaca.

```powershell
php artisan test
```

Untuk menjalankan satu file atau satu kelompok saja:

```powershell
php artisan test tests/Feature/Permohonan
```

| Yang diuji | File |
|---|---|
| Status dokumen untuk setiap kombinasi isian | `tests/Unit/StatusDokumenTest.php` |
| Aturan turunan (status cetak/HC/PNBP, cek Cesium, batas submit, periode) | `tests/Feature/Permohonan/AturanOtomatisTest.php` |
| Validasi volume & nilai Rp, konfirmasi angka tidak wajar | `tests/Feature/Permohonan/ValidasiVolumeTest.php`, `tests/Unit/AngkaTest.php` |
| Import master (rapikan, buang duplikat, import ulang) | `tests/Feature/ImportMasterTest.php` |
| Simpan per tahap, hak akses, antrian, riwayat | `tests/Feature/Permohonan/` |
| LHU, Seri UK, Pengembalian Draft, Jadwal Harian | `tests/Feature/Modul/` |
| Dasbor, rekap, ekspor Excel | `tests/Feature/Rekap/`, `tests/Feature/Ekspor/` |
| Login, peran, akun Admin, master data | `tests/Feature/PanelAksesTest.php`, `PeranDanAdminTest.php`, `MasterDataFormTest.php` |

Merapikan gaya penulisan kode (Laravel Pint):

```powershell
php vendor/bin/pint
```

## Perintah yang sering dipakai

| Perintah | Kegunaan |
|---|---|
| `php artisan serve` | menjalankan aplikasi di <http://127.0.0.1:8000> |
| `php artisan migrate` | menerapkan perubahan tabel setelah memperbarui kode |
| `php artisan simbulan:import-master <file.xlsx>` | import / perbarui master data dari Excel |
| `php artisan test` | menjalankan semua test |
| `php artisan optimize:clear` | membersihkan cache konfigurasi/rute/tampilan (mis. setelah mengubah `.env`) |
| `php artisan filament:assets` | menyalin ulang CSS/JS Filament bila tampilan polos tanpa gaya |

## Peta folder (untuk belajar Laravel)

| Folder | Isi |
|---|---|
| `app/Models` | Model Eloquent: satu kelas per tabel, berisi relasi dan aturan otomatis (`Permohonan::hitungTurunan`). |
| `app/Enums` | Pilihan status (pengganti dropdown Excel), peran, dan izin. |
| `app/Services` | Logika yang dipakai di beberapa tempat: simpan per tahap (`SimpanTahap`, `AturanTahap`), penomoran Seri UK, import master. |
| `app/Policies` | Siapa boleh melihat, menambah, atau mengubah apa. |
| `app/Filament` | Tampilan: Resource (tabel + form), halaman antrian, modul, rekap, dan widget dasbor. |
| `app/Support` | Pembantu kecil: angka gaya Indonesia, ekspor Excel, rekap, riwayat. |
| `database/migrations` | Struktur tabel. Setiap perubahan tabel dibuat sebagai file migrasi baru. |
| `database/seeders` | Data awal: peran & izin, negara, akun Admin dari `.env`. |
| `tests` | Test otomatis (`Unit` untuk fungsi murni, `Feature` untuk alur lewat database dan halaman). |

## Masalah yang sering muncul

| Gejala | Penyebab & solusi |
|---|---|
| `could not find driver` | `extension=pdo_mysql` belum aktif di `C:\php84\php.ini`. |
| Error tentang `intl` / `NumberFormatter` | `extension=intl` belum aktif. |
| `Access denied for user 'simbulan'` | Password di `.env` tidak sama dengan langkah 4, atau user untuk `127.0.0.1` belum dibuat. |
| `SQLSTATE[HY000] [2002]` / koneksi ditolak | MySQL di XAMPP belum di-*Start*. |
| Halaman tampil polos tanpa gaya | Jalankan `php artisan filament:assets`. |
| Perubahan `.env` tidak berpengaruh | Jalankan `php artisan optimize:clear`. |
| `php` tidak dikenali / versinya 8.0 | `C:\php84` belum ada di Path, atau posisinya di bawah folder PHP XAMPP. Buka PowerShell baru setelah mengubah Path. |
| Tidak bisa masuk setelah salah password berkali-kali | Login dibatasi 5 percobaan per menit; tunggu satu menit. |

## Keamanan & data pribadi

- Tidak ada halaman registrasi; semua akun dibuat Admin dan bisa dinonaktifkan.
- Percobaan login dibatasi dan password wajib kuat.
- File Excel asli (`referensi/`, `*.xlsx`), `.env`, dan file backup (`*.sql`) ada di `.gitignore` dan **jangan pernah di-commit**.
- Untuk produksi (`APP_DEBUG=false`, HTTPS, backup database, cron), lihat panduan deploy di `docs/DEPLOY.md`, yang disusun pada fase persiapan hosting.
