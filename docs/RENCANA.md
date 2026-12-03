# Rencana Aplikasi SI-MBULAN (Web)

Aplikasi web pengganti spreadsheet **SI-MBULAN** (Sistem Informasi Monitoring Bulanan) untuk monitoring
permohonan SMKHP / Health Certificate (HC) di BBPPMHKP Surabaya I.

> Status dokumen: **disetujui 3 Desember 2026** (lihat keputusan di [§12](#12-pertanyaan-terbuka)).
> Bagian bertanda ❓ yang belum dijawab dicatat di §12 dan ditanyakan sebelum fase terkait.
>
> Dokumen ini sengaja **tidak memuat data pribadi** (nama pegawai, NIP, nama UPI). Angka di bawah
> hanya hitungan hasil analisis.

---

## 1. Stack yang dipakai

| Komponen | Pilihan | Catatan |
|---|---|---|
| Framework | Laravel 13 (stabil terbaru) | butuh PHP ≥ 8.3 |
| Panel admin | Filament 5 | butuh PHP ≥ 8.2 + ekstensi `intl`; aset CSS/JS sudah ter-compile, jadi **Node tidak wajib** kecuali membuat tema kustom |
| Database | MariaDB 10.4 (lokal, XAMPP) / MySQL (hosting) | Laravel 13 mendukung MariaDB 10.3+ dan MySQL 5.7+ |
| Peran | spatie/laravel-permission | butuh PHP ≥ 8.3 |
| Riwayat | spatie/laravel-activitylog | rilis terbaru di branch utama butuh PHP 8.4 + Laravel ≥ 13.32; seri 4.x mendukung PHP 8.1+ dan Laravel 13 |
| Ekspor Excel | OpenSpout (sudah ikut terpasang bersama Filament), di-*stream* langsung ke browser | tidak butuh queue worker, hemat memori |
| Session / cache / queue | `database` / `database` / `sync` | aman untuk shared hosting tanpa Redis |
| Bahasa & format | `APP_LOCALE=id`, `Asia/Jakarta`, angka `1.234,56` | |

**Kompatibilitas MariaDB ↔ MySQL** (dijaga sejak awal):
- Charset `utf8mb4`, collation **`utf8mb4_unicode_ci`** (bukan `utf8mb4_0900_ai_ci` milik MySQL 8, yang
  tidak dikenal MariaDB — kalau terpakai, backup dari hosting tidak bisa di-restore di laptop).
- Tidak memakai kolom `ENUM` database: status disimpan sebagai `VARCHAR` + *PHP backed enum*,
  supaya menambah nilai status cukup lewat kode, bukan `ALTER TABLE`.
- Query lewat Eloquent/Query Builder (tanpa fungsi SQL khusus satu vendor).
- Unique index pada kolom yang boleh `NULL` berperilaku sama di MariaDB dan MySQL (banyak `NULL` diizinkan).

**Versi PHP & Composer.** Saya sarankan PHP 8.4 di laptop. Di `composer.json` akan dipasang
`config.platform.php` = versi PHP hosting (sementara **8.3** sampai versi hosting diketahui), supaya
paket yang terpasang pasti juga jalan di hosting. Jika hosting hanya 8.3, activitylog memakai seri 4.x.

---

## 2. Hasil cek lingkungan (laptop)

| Komponen | Ditemukan | Dibutuhkan | Status |
|---|---|---|---|
| PHP bawaan XAMPP | **8.0.30** | ≥ 8.3 (Laravel 13) | ❌ perlu diperbaiki |
| Ekstensi `intl`, `gd` | ada file DLL-nya, tapi **nonaktif** di `php.ini` | `intl` wajib untuk Filament, `gd` untuk gambar/ekspor | ❌ |
| Composer | **tidak terpasang** | 2.x | ❌ |
| MariaDB (XAMPP) | 10.4.32 | 10.3+ | ✔ (catatan: 10.4 sudah *end of life*, tapi masih didukung Laravel) |
| Node / npm | 24.21 / 11.19 | ≥ 20 (hanya jika membuat tema) | ✔ |
| Git | 2.56 | – | ✔ |
| Visual C++ Redistributable | 14.51 | dibutuhkan PHP 8.4 (build VS17) | ✔ |
| Layanan MySQL XAMPP | tidak sedang berjalan | dijalankan saat pengembangan | – |

XAMPP versi terbaru dari Apache Friends pun hanya membawa PHP 8.2, jadi **mengganti XAMPP tidak
menyelesaikan masalah**. Cara yang disarankan: pasang PHP 8.4 terpisah untuk CLI, dan pakai XAMPP
hanya untuk MariaDB + phpMyAdmin. Aplikasi dijalankan dengan `php artisan serve` (tidak perlu Apache).

### Langkah perbaikan (dikerjakan pemilik laptop)

1. Unduh **PHP 8.4 — VS17 x64 Thread Safe (zip)** dari <https://windows.php.net/download/>,
   ekstrak ke `C:\php84`.
2. Salin `C:\php84\php.ini-development` menjadi `C:\php84\php.ini`, lalu ubah:
   - `extension_dir = "ext"`
   - hapus tanda `;` di depan: `extension=curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`,
     `pdo_mysql`, `zip`, `exif`, `sodium`
   - `date.timezone = Asia/Jakarta`
   - `memory_limit = 512M`, `upload_max_filesize = 64M`, `post_max_size = 64M`
3. Tambahkan `C:\php84` ke **PATH** (Pengaturan Windows → *Environment Variables* → *Path* milik user).
4. Pasang Composer dengan **Composer-Setup.exe** dari <https://getcomposer.org/download/>; saat ditanya
   lokasi PHP, pilih `C:\php84\php.exe`.
5. Buka PowerShell **baru**, cek: `php -v` (harus 8.4.x), `php -m` (harus ada `intl`, `gd`, `zip`,
   `pdo_mysql`), `composer -V`.
6. Nyalakan **MySQL** dari XAMPP Control Panel.

PHP 8.0 milik XAMPP tidak diubah, jadi phpMyAdmin tetap jalan seperti biasa.

---

## 3. Verifikasi pemahaman spreadsheet

File: `referensi/SI-MBULAN_2026.xlsx` (24 sheet, ±25 MB). Hasil pemeriksaan:

### 3.1 Yang sudah sesuai dengan brief
- Sheet bulanan `Januari26` … `Nop26`: header baris 4–6, baris 7 berisi nomor kolom, data mulai baris 8.
  Baris 4 menunjukkan kelompok petugas. Total **15.801 permohonan** (Jan–Nop), ±850–2.400 per bulan
  (Nop26 belum penuh), jadi ±20.000 baris per tahun — kecil untuk MySQL.
- Alur 12 tahap dan rumus *Status Dokumen* (kolom A) sesuai brief.
- Rumus otomatis yang terkonfirmasi:
  - Cek Cesium (Q) = `"Belum Dicek"` jika status **OK** *dan* nomor LHU terisi.
  - Batas submit (S) = tgl verifikasi + 7 hari jika nomor LHU terisi dan status OK (sheet Februari
    masih menulis "9 hari" → memang perlu jadi pengaturan).
  - Status HC dicetak (AN) = `"Belum"` jika status cetak `Siap Cetak`.
  - PNBP (AP) = `"Belum Terbayar"` jika HC `Sudah Tercetak`.
- Kode blanko (14 kode), nomor box arsip (`2026.1`–`2026.20`), dan 4 lab LHU (BRIN, BAPETEN,
  ALYPZ, BUSPM) ada di sheet `Database` sesuai brief.
- Rumus pemakaian LHU memang rusak: kolom SEPTEMBER membaca `Okt26`, kolom OKTOBER membaca `Nop26`,
  NOVEMBER dan DESEMBER kosong, rentang Juli berhenti di baris 1514 padahal Juli26 berisi ±1.786
  permohonan. Januari–Juli menghitung kolom L, Agustus ke atas kolom M (karena tata letak berubah).

### 3.2 Temuan tambahan (memengaruhi desain)
1. **Tata letak berubah 4 kali** (Jan; Feb–Jul; Agustus; Sep–Nop). Layout `Nop26` dipakai sebagai acuan.
2. **"Nama Verifikator" ada di blok Input 1** (baris 4: Input 1 = kolom B–I). Artinya petugas Front
   yang *menunjuk* verifikator; verifikator lalu mengisi tanggal & status. Web mengikuti pola ini.
3. **Status cetak juga punya nilai turunan**: kolom Y otomatis `"Belum"` begitu status verifikasi OK.
4. **Rekap "BELUM VERIFIKASI" di Excel selalu 0**: rumusnya menghitung teks `"BELUM VERIFIKASI"`,
   padahal permohonan yang belum diverifikasi kolom statusnya kosong. Web menghitung status kosong.
5. **Rekap "tanggal cetak SMKHP"** (baris 1, kolom L–O) ternyata memakai kolom *Tanggal Terbit*
   (AK), bukan *Tanggal Cetak* (AL). ❓ lihat §12.
6. **Nomor aju di-reset tiap tahun**: nomor yang sama muncul untuk permohonan Desember 2025 dan
   Oktober 2026. Ditulis 5 digit dengan nol di depan (mis. `09801`). → unik **per tahun**. ❓
7. **Nomor PO dobel**: 68 nomor PO muncul lebih dari sekali (Agustus–November), termasuk teks
   `"SAMPEL"` 9 kali. ❓
8. **Nomor referensi HC** tercampur: kadang 5 angka, kadang lengkap `04.0-S-12431-2026` (dengan spasi
   nyasar). Web menyimpan 5 angka dan menyusun format lengkapnya otomatis.
9. **Nomor seri HC** 9 digit (2 digit tahun + 7 digit urut); 13 baris dobel di Agustus–November.
10. **Volume**: 221 nilai berupa teks (`"25000 KGS"`, `"2624,,00"`, `"4.838.40"`), 12 berupa tanggal,
    9 nilai > 500.000 kg (terbesar ±696 juta), 7 baris volume = nilai Rp.
11. **Negara tujuan**: 242 variasi tulisan (Malaysia ≥ 7 cara, United States ≥ 9 cara, termasuk spasi
    dan baris baru tersembunyi). Kolom ini tidak punya validasi dropdown di Excel.
12. **Pelabuhan**: 235 variasi (Agustus–November), format `KODE UN/LOCODE-NAMA` (mis. `USSAV-SAVANNAH,US`).
    Dua huruf pertama kode = kode negara ISO → dropdown pelabuhan bisa difilter otomatis per negara.
13. **Periode laporan**: tiap bulan ada 10–41 permohonan bertanggal di luar bulan sheet-nya →
    kolom *periode* memang diperlukan.
14. **Sheet LHU**: 660 baris bernomor LHU. Satu nomor LHU bisa punya beberapa kode sampel (baris
    berbeda, nomor sama), dan ada baris kode sampel yang **belum punya nomor LHU** (sampel sudah
    dikirim, LHU belum terbit). 12 slot pemakaian (no aju, no kontainer, no PO) diketik manual.
    Kolom H/I berisi nilai seperti `BWI`, `TRK`, angka, atau catatan — artinya belum jelas. ❓
15. **Nomor kontainer** hanya ada di sheet LHU, tidak ada di sheet bulanan. ❓
16. **Master data (sheet Database)**: 156 UPI (1 duplikat persis), 44 petugas, 34 verifikator, 10 PPHC
    (semuanya juga ada di daftar verifikator), ±54 orang berbeda, 10 verifikator tidak ada di daftar
    petugas, 1 orang kemungkinan ditulis dengan 2 nama berbeda.
17. **NIP/golongan/jabatan tidak konsisten**: 7 NIP dipakai untuk 2 nama berbeda, 6 nama punya NIP
    berbeda antara tabel Verifikator dan tabel PPHC. Kolom NIP–jabatan di tabel verifikator tampak
    bergeser terhadap kolom nama (kemungkinan diurutkan sebagian). ❓
18. **Pengembalian Draft**: ±1.200 baris, nama UPI diketik bebas (sering tanpa "PT."), no aju sebagai teks.
19. **Penomoran Seri UK** (sheet tersembunyi): 8 nomor `UK26040001`–`UK26040008`, noref
    `04.0-S-XXXXX-2026`, status `final`. 5 digit di tengah noref = nomor referensi HC (kolom Z).
20. **Jadwal harian** (sheet tersembunyi): slot Verifikator 1–10 dan PPHC 1–5 untuk satu tanggal.
21. Sheet `Data Default`, `1`, `2`, `DATA DEFAULT1`, `BRIN`, `ALYPZ`, `LAB LAIN` diabaikan sesuai brief.

---

## 4. Skema database

Konvensi: nama tabel & kolom Bahasa Indonesia, *snake_case*; model menyebut nama tabelnya secara
eksplisit (`protected $table = 'permohonan';`) karena aturan jamak otomatis Laravel berbahasa Inggris.
Kolom status = `VARCHAR` + PHP enum. Semua tabel punya `created_at`/`updated_at`.

### 4.1 Diagram relasi (ringkas)

```mermaid
erDiagram
    users }o--o| pegawai : "ditautkan ke"
    permohonan }o--|| upi : ""
    permohonan }o--|| negara : ""
    permohonan }o--o| pelabuhan : ""
    pelabuhan }o--o| negara : ""
    permohonan }o--o| pegawai : "verifikator / PPHC / penandatangan COA"
    permohonan }o--o| lhu : "pakai LHU"
    permohonan ||--o{ permohonan_petugas_scanning : ""
    permohonan_petugas_scanning }o--|| pegawai : ""
    permohonan }o--o| kode_blanko : "blanko / kode arsip"
    permohonan }o--o| box_arsip : ""
    permohonan ||--o{ cetak_ulang : ""
    permohonan ||--o{ pengembalian_draft : ""
    permohonan ||--o| seri_uk : ""
    lhu }o--|| lab_lhu : ""
    lhu }o--|| upi : ""
    lhu ||--o{ lhu_sampel : ""
    jadwal_harian }o--|| pegawai : ""
```

Setiap tahap juga menyimpan `*_oleh` → `users.id` (siapa yang mengisi), tidak digambar agar ringkas.

### 4.2 Master data

| Tabel | Kolom penting | Keterangan |
|---|---|---|
| `users` | name, email (unik), password, `pegawai_id` (unik, nullable), aktif, last_login_at | akun dibuat admin; peran lewat tabel spatie |
| `pegawai` | nama, nip (unik, nullable), golongan, pangkat, jabatan, `is_verifikator`, `is_pphc`, `is_petugas`, aktif | satu tabel untuk verifikator, PPHC, dan petugas (satu orang bisa beberapa fungsi) |
| `upi` | nama (unik), aktif | |
| `negara` | `kode_iso2` (unik), nama (unik), aktif | diisi dari daftar negara standar gaya SMKHP (`United States`, `Korea (South)`, `United Kingdom (GB)`) — data publik, boleh ada di seeder |
| `pelabuhan` | `kode` (5 huruf UN/LOCODE, unik), nama, `label` (`USSAV-SAVANNAH,US`), `negara_id` | negara ditebak otomatis dari 2 huruf pertama kode; boleh ditambah petugas |
| `kode_blanko` | kode (`A`, `B`, …, `Traces`, `XA`, `XF`, `UK`), keterangan (`Korsel`, `Canada`…), label (unik), urutan, aktif | dipakai untuk blanko HC, cetak ulang, dan kode arsip |
| `box_arsip` | label (`2026.1`, unik), tahun, nomor, aktif | |
| `lab_lhu` | nama (unik) | BRIN, BAPETEN, ALYPZ, BUSPM |
| `pengaturan` | kunci (unik), nilai, keterangan | `batas_submit_hari` = 7, `ambang_volume_kg` = 500000, `prefix_noref` = `04.0-S`, `kode_seri_uk` = `04` |

### 4.3 Tabel `permohonan` (1 baris = 1 permohonan, semua bulan dalam 1 tabel)

| Tahap | Kolom |
|---|---|
| Umum | `periode` (DATE, tanggal 1 bulan laporan; default bulan tanggal permohonan, bisa diubah), `status_dokumen` (disimpan, dihitung otomatis), soft delete |
| 1. Input 1 / Front | `tanggal_permohonan`, `nomor_aju` (CHAR 5, nol di depan), `tahun_aju` (dari tanggal permohonan) — **unik (`tahun_aju`, `nomor_aju`)**, `upi_id`, `negara_id`, `tanggal_keberangkatan`, `verifikator_id` (pegawai yang ditunjuk), `input1_oleh`, `input1_pada` |
| 2. Verifikator | `tanggal_verifikasi`, `status_verifikasi` (`OK`/`TOLAK`/`BATAL`/`JANGAN_PROSES`; kosong = belum verifikasi), `verifikasi_oleh`, `verifikasi_pada` |
| 3. Udang ke USA | `terkait_udang_usa` (bool), `lhu_id` (lembaga penerbit ikut dari LHU), `nomor_po` (unik ❓), `nomor_kontainer` ❓, `catatan_draft`, `batas_submit` (DATE, dihitung saat disimpan) |
| 4. Scanning Cesium | `status_cek_cesium` (`BELUM_DICEK`/`OK`/`TOLAK`), `keterangan_scanning`, petugas scanning → tabel pivot `permohonan_petugas_scanning` (bisa > 1 orang), `scanning_oleh`, `scanning_pada` |
| 6. Input 2 | `pelabuhan_id`, `produk` (nama dagang), `volume_netto_kg` DECIMAL(15,2), `nilai_rp` DECIMAL(18,2), `input2_oleh`, `input2_pada` |
| 7. Input 3 / Verifikator final | `status_cetak` (`BELUM`/`SIAP_CETAK`), `nomor_referensi_hc` (CHAR 5), `tahun_referensi` — unik (`tahun_referensi`, `nomor_referensi_hc`), `input3_oleh`, `input3_pada` |
| 8. Input 5 / Blanko | `kode_blanko_id`, `nomor_seri_hc` (9 digit, unik), `tanggal_ambil_blanko`, `input5_oleh`, `input5_pada` |
| 9. Petugas cetak | `tanggal_terbit_smkhp`, `tanggal_cetak_smkhp`, `pphc_id`, `status_hc_dicetak` (`BELUM`/`SUDAH_TERCETAK`), `cetak_oleh`, `cetak_pada` |
| 10. Bendahara PNBP | `status_pnbp` (`BELUM_TERBAYAR`/`SUDAH_TERBAYAR`), `pnbp_oleh`, `pnbp_pada` |
| 11. Front (penyerahan) | `tanggal_coa`, `penandatangan_coa_id` (pegawai PPHC), `tanggal_ambil_hc`, `penyerahan_oleh`, `penyerahan_pada` |
| 12. Arsip | `tanggal_arsip`, `kode_arsip_id` (→ `kode_blanko`), `box_arsip_id`, `keterangan_arsip`, `arsip_oleh`, `arsip_pada` |

Index: `periode`, `status_dokumen`, `upi_id`, `negara_id`, `lhu_id`, `tanggal_verifikasi`,
`tanggal_cetak_smkhp`, `nomor_po`.

Kenapa kolom `*_oleh` / `*_pada` per tahap, bukan tabel terpisah? Karena Excel memang punya kolom
"PETUGAS" per tahap, dan tabel/ekspor jadi sederhana. Riwayat lengkap (siapa mengubah apa) tetap
dicatat di `activity_log`.

### 4.4 Tabel transaksi lain

| Tabel | Kolom penting | Keterangan |
|---|---|---|
| `permohonan_petugas_scanning` | `permohonan_id`, `pegawai_id` | pivot (banyak-ke-banyak) |
| `cetak_ulang` | `permohonan_id`, `kode_blanko_id`, `nomor_seri_hc` (unik, juga tidak boleh sama dengan seri utama), `tanggal_ambil_blanko`, keterangan, `dibuat_oleh` | bisa berkali-kali per permohonan |
| `lhu` | `nomor_lhu` (unik, **nullable** — sampel bisa dicatat sebelum LHU terbit), `lab_lhu_id`, `upi_id`, `asal_bahan_baku` (kolom H), `jumlah_po` (kolom I, kuota), `tanggal_pengantar`, `tanggal_terbit`, keterangan, `dibuat_oleh` | hanya Pengelola LHU & Admin yang boleh menambah |
| `lhu_sampel` | `lhu_id`, `kode_sampel` | 1 LHU bisa beberapa kode sampel |
| `pengembalian_draft` | `permohonan_id`, `tanggal_pengembalian`, `nomor_seri_blanko` (default dari permohonan; boleh "Traces"), `perubahan_data`, `keterangan` (kolom G/H Excel), `dibuat_oleh` | UPI & no aju diambil dari permohonan, tidak diketik ulang |
| `seri_uk` | `permohonan_id` (boleh lebih dari satu baris karena nomor batal tetap disimpan; maksimal satu yang draft/final), `tahun`, `nomor_urut` — unik (`tahun`, `nomor_urut`), `nomor_seri` (`UK26040001`, unik), status (`draft`/`final`/`batal`), `keterangan` (alasan batal), `dibuat_oleh` | nomor dibuat otomatis dalam transaksi + *row lock* agar tidak dobel; hanya untuk negara United Kingdom (GB) |
| `jadwal_harian` | `tanggal`, `jenis` (`verifikator`/`pphc`), `urutan` (1–10 / 1–5), `pegawai_id` | unik (`tanggal`, `jenis`, `urutan`) dan (`tanggal`, `jenis`, `pegawai_id`) |
| `activity_log` | (spatie) | riwayat perubahan |
| `sessions`, `cache`, `jobs`, `failed_jobs` | (bawaan Laravel) | driver database |

Pemakaian LHU per bulan **tidak disimpan**: dihitung dari `permohonan` yang `lhu_id`-nya sama,
dikelompokkan per `periode` — tidak ada lagi rumus per bulan yang bisa salah sheet.

---

## 5. Status dokumen & aturan turunan

Status dihitung di model (event `saving`) lalu disimpan di `status_dokumen` agar cepat difilter.

| Kondisi (dicek berurutan) | Status dokumen | Warna |
|---|---|---|
| status verifikasi `TOLAK` | Ditolak | abu-abu |
| status verifikasi `BATAL` | Batal | abu-abu |
| status verifikasi `JANGAN_PROSES` | Jangan Proses | abu-abu |
| status verifikasi kosong | Proses Verifikasi | kuning |
| OK, status cetak ≠ Siap Cetak | Lanjut Input 2 dan 3 | biru |
| Siap Cetak, HC belum tercetak | Lanjut Proses Cetak | ungu |
| Sudah Tercetak, PNBP belum terbayar | Lanjut Proses Bayar | oranye |
| PNBP Sudah Terbayar | Selesai | hijau |

Aturan turunan otomatis (meniru rumus Excel):

| Saat… | maka… |
|---|---|
| status verifikasi menjadi OK | status cetak = `BELUM` (jika masih kosong) |
| OK **dan** LHU terisi | cek Cesium = `BELUM_DICEK` (jika kosong); `batas_submit` = tgl verifikasi + `batas_submit_hari` |
| status cetak = Siap Cetak | status HC dicetak = `BELUM` (jika kosong) |
| HC = Sudah Tercetak | PNBP = `BELUM_TERBAYAR` (jika kosong) |
| tanggal permohonan diisi | periode = tanggal 1 bulan itu (jika periode belum diubah manual) |

`batas_submit` disimpan saat verifikasi, sehingga mengubah pengaturan "7 hari" hanya berlaku untuk
verifikasi berikutnya (data lama tidak ikut berubah). Baris yang melewati batas submit dan belum
Siap Cetak diberi warna merah.

---

## 6. Peran & hak akses

Peran (satu user boleh punya beberapa): **Admin**, **Front** (Input 1 + penyerahan HC), **Verifikator**,
**Scanning Cesium**, **Input 2**, **Input 3** (Verifikator Final), **Input 5** (Blanko), **Petugas Cetak**,
**Bendahara PNBP**, **Petugas Arsip**, **Pimpinan** (hanya melihat), dan usulan tambahan
**Pengelola LHU** ❓.

Legenda: **U** = boleh mengisi/mengubah, **L** = hanya melihat, – = tidak tampil.

| Fitur | Adm | Front | Verif | Scan | In2 | In3 | In5 | Cetak | Bend | Arsip | Pimp | Peng. LHU |
|---|---|---|---|---|---|---|---|---|---|---|---|---|
| Dashboard, daftar & detail permohonan, riwayat | L | L | L | L | L | L | L | L | L | L | L | L |
| Buat permohonan (Input 1), ubah periode | U | U | – | – | – | – | – | – | – | – | – | – |
| Tahap verifikasi + data udang USA | U | – | U | – | – | – | – | – | – | – | – | – |
| Tahap scanning Cesium | U | – | – | U | – | – | – | – | – | – | – | – |
| Tahap Input 2 | U | – | – | – | U | – | – | – | – | – | – | – |
| Tahap Input 3 (status cetak, noref) | U | – | – | – | – | U | – | – | – | – | – | – |
| Tahap Input 5 + cetak ulang | U | – | – | – | – | – | U | – | – | – | – | – |
| Tahap cetak (Input 4) | U | – | – | – | – | – | – | U | – | – | – | – |
| Tahap PNBP | U | – | – | – | – | – | – | – | U | – | – | – |
| Tahap penyerahan (COA, ambil HC) | U | U | – | – | – | – | – | – | – | – | – | – |
| Tahap arsip | U | – | – | – | – | – | – | – | – | U | – | – |
| Hapus permohonan (soft delete) | U | – | – | – | – | – | – | – | – | – | – | – |
| LHU Cesium-137 | U | L | L | L | L | L | L | L | L | L | L | U |
| Pengembalian Draft ❓ | U | U | L | L | L | U | L | L | L | L | L | L |
| Penomoran Seri UK ❓ | U | L | L | L | L | U | L | L | L | L | L | L |
| Jadwal harian ❓ | U | L | L | L | L | L | L | L | L | L | L | L |
| Master data | U | L | L | L | +pelabuhan | L | L | L | L | L | L | L |
| Ekspor Excel | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ |
| User, peran, pengaturan, log aktivitas global | U | – | – | – | – | – | – | – | – | – | – | – |

Catatan:
- Kolom "petugas" tiap tahap **tidak bisa diketik**: diisi otomatis dari user yang login (lewat
  `pegawai` yang ditautkan) beserta waktunya.
- Setelah status **Selesai**, data inti (Input 1 s.d. PNBP) hanya bisa diubah Admin; penyerahan HC dan
  arsip tetap bisa diisi perannya (keputusan 12). Sebelum itu, peran tahap boleh memperbaiki isian
  tahapnya sendiri (semua perubahan tercatat di riwayat).
- Implementasi: *permission* spatie per tahap (mis. `tahap.verifikasi`) diberikan ke peran; Filament
  *Policy* mengecek permission tersebut.

---

## 7. Antrian kerja per peran

| Peran | Antrian "menunggu saya" |
|---|---|
| Front | (1) permohonan yang ia input hari ini; (2) **penyerahan**: HC sudah tercetak, tanggal ambil HC kosong |
| Verifikator | status verifikasi kosong dan **ditunjuk ke dia**; tab kedua "semua belum verifikasi" ❓ |
| Scanning Cesium | terkait udang USA, cek Cesium = Belum Dicek |
| Input 2 | status OK, data Input 2 belum lengkap |
| Input 3 | status OK, status cetak ≠ Siap Cetak |
| Input 5 | Siap Cetak, nomor seri HC kosong |
| Petugas Cetak | Siap Cetak, HC belum tercetak |
| Bendahara PNBP | Sudah Tercetak, PNBP belum terbayar |
| Petugas Arsip | HC sudah tercetak, tanggal arsip kosong |
| Pimpinan | dashboard |

Setiap antrian tampil di menu dengan *badge* jumlah. Form tiap tahap hanya menampilkan kolom tahap
itu, ditambah ringkasan baca-saja (no aju, UPI, negara) supaya petugas tidak salah baris.

---

## 8. Validasi (pengganti dropdown & aturan Excel)

- Semua pilihan (UPI, negara, pelabuhan, pegawai, kode blanko, box, lab) = dropdown dengan pencarian dari master.
- Tanggal = komponen tanggal (format tampilan `dd/mm/yyyy`), tidak bisa diketik bebas.
- Nomor aju: 1–5 angka, disimpan 5 digit; unik per tahun ❓.
- Nomor PO: unik ❓; nomor referensi HC: tepat 5 angka; nomor seri HC: tepat 9 angka.
- Volume & nilai: wajib angka > 0; input boleh gaya Indonesia (`13.940,00`) dan diubah otomatis.
- **Peringatan** (bisa dilanjutkan dengan centang konfirmasi): volume > `ambang_volume_kg` (500.000),
  atau volume = nilai Rp.
- Pelabuhan baru: format `KODE5-NAMA`, kode 5 huruf unik.
- ~~Siap Cetak hanya bisa dipilih jika data Input 2 lengkap~~ → tidak diblokir (keputusan 11, §12). Untuk udang USA, Siap Cetak wajib Cesium OK (keputusan 9a).
- HC *Sudah Tercetak* hanya bisa dipilih jika status cetak *Siap Cetak* (keputusan 10).
- Seri UK hanya untuk permohonan ber-negara United Kingdom (GB).

---

## 9. Daftar halaman

Panel Filament di `/` (login di `/login`, **tanpa halaman registrasi**).

| Grup menu | Halaman |
|---|---|
| – | **Dashboard** |
| Permohonan | Semua Permohonan (filter bulan/periode, status, UPI, negara, verifikator, rentang tanggal; ekspor) · Buat Permohonan · Detail Permohonan (semua tahap, cetak ulang, pengembalian draft, seri UK, riwayat) |
| Antrian Kerja | Verifikasi · Scanning Cesium · Input 2 · Input 3 · Blanko (Input 5) · Cetak · PNBP · Penyerahan HC · Arsip (yang tampil sesuai peran) |
| Modul | LHU Cesium-137 (daftar + pemakaian Jan–Des per tahun, detail pemakaian) · Pengembalian Draft · Penomoran Seri UK · Jadwal Harian |
| Rekap | Rekap Bulanan (pengganti "hitung SMKHP") · Rekap PNBP · ekspor masing-masing |
| Master Data | UPI · Pegawai · Negara · Pelabuhan · Kode Blanko · Box Arsip · Lab LHU |
| Pengaturan | Pengguna (buat akun, peran, tautkan pegawai, reset password, nonaktifkan) · Pengaturan Aplikasi · Log Aktivitas |
| Akun | Profil & ganti password |

### Dashboard
- Rekap status verifikasi per rentang tanggal verifikasi (OK/TOLAK/BATAL/JANGAN PROSES) + jumlah
  **belum verifikasi** (semua, tidak dibatasi tanggal).
- Verifikator & PPHC hari ini (dari Jadwal Harian).
- SMKHP tercetak: belum bayar vs sudah bayar per rentang **tanggal terbit** (keputusan 17).
- Jumlah per status dokumen (sekaligus ukuran antrian).
- Grafik permohonan per bulan (berdasarkan periode), 10 negara tujuan teratas, 10 UPI teratas.

### Ekspor Excel
Tombol ekspor di setiap tabel mengikuti filter yang sedang aktif; file `.xlsx` di-*stream* langsung
(tanpa queue). Rekap bulanan diekspor dalam format tabel seperti sheet "hitung SMKHP".

---

## 10. Perintah import master

`php artisan simbulan:import-master referensi/SI-MBULAN_2026.xlsx`

- Hanya membaca sheet `Database` (dibaca *streaming* dengan OpenSpout, jadi file 25 MB tetap ringan).
- Mengisi: UPI, pegawai (verifikator/PPHC/petugas + NIP/golongan/pangkat/jabatan), kode blanko,
  box arsip, lab LHU. Negara diisi dari seeder daftar negara standar.
- Membersihkan spasi berlebih, spasi tak terlihat (`\xa0`), dan baris baru; membuang duplikat.
- **Idempoten**: dicocokkan berdasarkan nama/kode yang sudah dinormalisasi (`updateOrCreate`), jadi
  aman dijalankan ulang.
- Di akhir menampilkan ringkasan: jumlah baru/diperbarui/dilewati + daftar konflik (mis. NIP bentrok)
  yang perlu dicek manual. Data tidak pernah ditulis ke kode/seeder yang di-commit.

---

## 11. Keamanan & kesiapan hosting

- Tidak ada registrasi publik; akun dibuat Admin. Seeder hanya membuat 1 admin dari `.env`
  (`ADMIN_EMAIL`, `ADMIN_PASSWORD`).
- Batas percobaan login (bawaan Filament: 5 percobaan per menit per IP), akun bisa dinonaktifkan.
- Password kuat: minimal 10 karakter, huruf besar-kecil, angka; dicek juga di form ganti password.
- Produksi: `APP_DEBUG=false`, `APP_ENV=production`, paksa HTTPS (`URL::forceScheme('https')` +
  `SESSION_SECURE_COOKIE=true` + header HSTS), cookie `HttpOnly`/`SameSite=Lax`.
- Tanpa Redis/queue worker: `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=sync`.
  Cron hanya untuk `php artisan schedule:run` (backup & pembersihan).
- Backup database: perintah `simbulan:backup-db` (dump SQL + gzip, simpan N hari) yang bisa dipanggil
  cron dan diunduh Admin. Cara dump (mysqldump vs PHP murni) ditentukan di Fase 6 setelah tahu
  apakah hosting mengizinkan `exec`.
- Document root diarahkan ke folder `public`; aset di-build di laptop (jika ada tema kustom).

---

## 12. Pertanyaan terbuka

### Keputusan (disetujui 3 Desember 2026: "setuju semua usulan")

| No | Keputusan |
|---|---|
| 1 | Peran ditambah **Pengelola LHU**. Pengembalian Draft diisi **Front & Input 3**; Seri UK diisi **Input 3**; Jadwal Harian diisi **Admin**. Verifikator melihat antrian yang **ditunjuk ke dia** + tab "semua belum verifikasi". |
| 3 | "04" pada Seri UK = **kode UPT**, disimpan sebagai pengaturan `kode_seri_uk`. |
| 4 | Nomor aju **unik per tahun** (tahun dari tanggal permohonan). |
| 5 | Nomor PO **ditolak jika dobel**, kecuali permohonan lama berstatus BATAL/TOLAK/JANGAN PROSES. |
| 6 | Import master: NIP/golongan/pangkat/jabatan **hanya diisi jika tidak bentrok**; yang bentrok dikosongkan dan dilaporkan, dilengkapi Admin di web. |
| 8 | LHU **wajib dipilih dari register**; ada kolom **nomor kontainer**; pemakaian LHU **tidak menghitung** permohonan BATAL/TOLAK/JANGAN PROSES. |
| 2 | **Tidak ada dokumen cetak khusus** — semua laporan lewat ekspor Excel. |
| 7 | Master pelabuhan **diimpor dari sheet bulanan** oleh `simbulan:import-master` (satu entri per kode UN/LOCODE). |
| 9(a) | Udang USA: **Siap Cetak diblokir** sampai cek Cesium-137 berstatus OK. |

### Keputusan Fase 2 (3 Desember 2026, berdasarkan data Sep–Nop: 5.186 permohonan)

| No | Temuan di Excel | Keputusan |
|---|---|---|
| 10 | Tahap sering diisi tidak berurutan (noref sebelum Siap Cetak 1.616×, arsip sebelum HC tercetak 240×, ambil HC sebelum tercetak 146×, seri HC sebelum Siap Cetak 159×) | **Longgar**: setelah verifikasi OK, tahap Input 2/3/5, cetak, PNBP, penyerahan, arsip boleh diisi dalam urutan apa pun. Penjaga hanya: HC *Sudah Tercetak* wajib *Siap Cetak* dulu, dan udang USA wajib Cesium OK sebelum *Siap Cetak*. Antrian tetap mengikuti urutan normal. |
| 11 | Sejak Oktober 649 permohonan *Siap Cetak* (554 sudah tercetak) dengan Input 2 masih kosong (September hanya 7) | Siap Cetak **tidak diblokir** oleh Input 2; permohonan tetap ada di antrian Input 2 sampai lengkap. (Menggantikan aturan di §8.) |
| 12 | Penyerahan HC & arsip dikerjakan terlepas dari PNBP; PNBP tidak pernah diubah menjadi *Sudah Terbayar* | Setelah *Selesai*, hanya **data inti (Input 1 s.d. PNBP)** yang dikunci untuk Admin. Penyerahan HC dan Arsip tetap bisa diisi/diperbaiki perannya. |

### Keputusan Fase 3 (3 Desember 2026)

| No | Temuan di Excel | Keputusan |
|---|---|---|
| 13 | Sheet LHU kolom H (tanpa judul) berisi BWI 30×, TRK 19×, Tarakan, NWI — sejak September 2026 | Kolom **asal bahan baku** (teks bebas, boleh kosong) di register LHU. |
| 14 | Kolom I "Jumlah PO" berisi angka 1–9, umumnya sama dengan jumlah slot pemakaian yang terisi | Disimpan sebagai **kuota**; daftar LHU menandai merah bila pemakaian melebihi, form verifikasi memberi peringatan, **tetap bisa disimpan**. |
| 15 | Nomor seri UK `UK26040001` memuat 2 digit tahun | Nomor urut **mulai 0001 tiap tahun** (tahun = tanggal nomor diambil). |
| 16 | Seri UK berstatus draft/final | Nomor draft yang dibatalkan **hangus**: tetap tercatat berstatus *batal* (dengan alasan), tidak dipakai ulang; permohonan boleh mengambil nomor baru. |

Keputusan kecil yang diambil saat implementasi (bisa diubah bila tidak sesuai):
- Seri UK hanya bisa diambil bila tujuan United Kingdom **dan** status verifikasi OK; nomor *final* tidak bisa dibatalkan.
- LHU: tanggal pengantar wajib; nomor LHU wajib bila tanggal terbit diisi; tanggal terbit ≥ tanggal pengantar.
- Pilihan LHU di form verifikasi bisa dicari dari nomor LHU, nama UPI, atau kode sampel; LHU milik UPI yang sama tampil paling atas.
- Jadwal harian dipakai untuk mengurutkan pilihan: verifikator (Input 1) dan PPHC (Cetak) yang terjadwal hari ini tampil paling atas, bertanda "jadwal hari ini". Tidak membatasi pilihan.
- Kolom G/H sheet Pengembalian Draft (mis. "Jangan disubmit USFDA dulu", "Bisa submit, telah dikonfirmasi …") masuk ke kolom **keterangan**.

### Keputusan Fase 4 (3 Desember 2026)

| No | Temuan / pertanyaan | Keputusan |
|---|---|---|
| 17 | 9(b): blok "SMKHP tercetak belum/sudah bayar" di sheet bulanan menghitung kolom AK | Rekap tercetak memakai **tanggal terbit**. |
| 18 | Sheet "hitung SMKHP" memakai COUNTIFS kolom J (tgl verifikasi) di sheet bulan itu; "BELUM VERIFIKASI" selalu 0 | Rekap bulanan dihitung menurut **bulan tanggal verifikasi**; belum verifikasi = status kosong (per bulan tanggal permohonan di rekap bulanan; semua yang masih menunggu di dasbor). |
| 19 | Format ekspor permohonan | Mengikuti **susunan kolom sheet bulanan (Nop26)** A–AY + kolom tambahan, dan mengikuti filter/pencarian yang aktif. |
| 20 | Siapa yang boleh mengekspor | **Semua yang bisa melihat** tabel itu. |

Keputusan kecil Fase 4:
- Rekap PNBP hanya berisi SMKHP *Sudah Tercetak*; status PNBP otomatis *Belum Terbayar* begitu tercetak, jadi tidak ada yang kosong.
- Dasbor: rentang bawaan awal bulan ini s.d. hari ini (diingat per sesi); grafik per bulan menampilkan 12 bulan s.d. bulan "sampai"; widget tidak memuat ulang otomatis (hemat server hosting).
- Kartu "Selamat datang" bawaan Filament diganti sapaan di bawah judul dasbor (menu akun tetap di kanan atas).
- File ekspor ditulis ke folder sementara lalu langsung dikirim dan dihapus — tanpa queue/cron.

### Daftar pertanyaan awal

**Diminta di brief**
1. **Peran** — sudah sesuai? Usulan saya: tambah peran **Pengelola LHU** (hanya peran ini + Admin yang
   boleh menambah/mengubah LHU). Siapa yang mengisi **Pengembalian Draft** (usul: Front & Input 3),
   **Seri UK** (usul: Input 3), dan **Jadwal Harian** (usul: Admin)? Apakah verifikator cukup melihat
   antrian yang **ditunjuk ke dia** oleh Front (+ tab "semua belum verifikasi")?
2. **Dokumen yang dicetak dari web** — perlu? (mis. rekap bulanan PDF, tanda terima HC, label box
   arsip) atau cukup ekspor Excel?
3. **Seri UK** — arti "04" (dugaan: kode UPT, sama dengan `04.0` pada noref)? Nomor urut di-reset tiap
   1 Januari? Jika nomor berstatus *draft* dibatalkan, boleh dipakai ulang atau hangus?

**Keputusan dari temuan data**
4. **Nomor aju unik per tahun** (tahun dari tanggal permohonan) — setuju?
5. **Nomor PO** — 68 PO dobel di data lama. Usul: tolak PO yang sama **kecuali** permohonan lamanya
   berstatus BATAL/TOLAK/JANGAN PROSES (agar pengajuan ulang tetap bisa). Atau cukup peringatan?
6. **NIP tidak konsisten** — usul: import nama & fungsi semuanya, tetapi NIP/golongan/pangkat/jabatan
   hanya jika tidak bentrok; yang bentrok dikosongkan dan dilaporkan, lalu Admin melengkapi di web.
   Atau Excel dirapikan dulu?
7. **Pelabuhan awal** — import juga daftar pelabuhan unik dari sheet bulanan (dirapikan per kode
   UN/LOCODE), atau mulai kosong?
8. **LHU** — (a) permohonan wajib memilih LHU yang sudah terdaftar di modul LHU? (b) tambah kolom
   **nomor kontainer** di bagian udang USA? (c) pemakaian LHU hanya menghitung permohonan yang tidak
   BATAL/TOLAK/JANGAN PROSES? (d) kolom H dan I di sheet LHU (`BWI`, `TRK`, angka) itu apa?
9. **Aturan tambahan** — (a) untuk udang USA, apakah **Siap Cetak** harus diblokir sebelum cek Cesium
   OK? (b) rekap "tercetak belum/sudah bayar" memakai **tanggal cetak** (sesuai judul) atau **tanggal
   terbit** (sesuai rumus Excel sekarang)?

Jika versi PHP hosting sudah diketahui, mohon disebutkan juga (memengaruhi pengaturan Composer).

---

## 13. Rencana fase

| Fase | Isi | Hasil yang bisa dicoba |
|---|---|---|
| 0 | Cek lingkungan, analisis Excel, dokumen ini | – |
| 1 | Laravel + Filament + MariaDB, login, peran, master data, `simbulan:import-master` | login admin, kelola master & user |
| 2 | Permohonan: tabel, form per tahap, status otomatis, antrian, riwayat | alur penuh satu permohonan |
| 3 | LHU, Pengembalian Draft, Seri UK, Jadwal Harian | modul pendukung |
| 4 | Dashboard, rekap, ekspor Excel | laporan |
| 5 | Test otomatis + README (install di Windows + XAMPP) | `php artisan test` hijau |
| 6 | Konfigurasi produksi + `docs/DEPLOY.md` (setelah tanya detail hosting) | panduan deploy |
