<?php

namespace App\Services\ImportMaster;

use App\Models\BoxArsip;
use App\Models\KodeBlanko;
use App\Models\LabLhu;
use App\Models\Pegawai;
use App\Models\Pelabuhan;
use App\Models\Upi;
use App\Support\Teks;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Mengisi master data dari file SI-MBULAN:
 * - sheet "Database": UPI, pegawai (verifikator/PPHC/petugas), kode blanko, box arsip, lab LHU
 * - sheet bulanan (Januari26, …): daftar pelabuhan tujuan unik
 *
 * Idempoten: data yang sudah ada tidak dibuat ulang, dan isian yang sudah diubah Admin
 * tidak ditimpa (hanya kolom yang masih kosong yang dilengkapi).
 */
class ImportMaster
{
    /** Pola nama sheet bulanan, mis. "Januari26", "Okt26", "Nop26". */
    public const POLA_SHEET_BULANAN = '/^(januari|februari|maret|april|mei|juni|juli|agustus|september|okt|oktober|nop|nov|november|des|desember)\s*\d{2}$/i';

    private Laporan $laporan;

    public function __construct()
    {
        $this->laporan = new Laporan;
    }

    public function jalankan(string $path, bool $denganPelabuhan = true): Laporan
    {
        $data = ['database' => null, 'pelabuhan' => []];

        BacaExcel::tiapSheet($path, function (string $nama, \Generator $baris) use (&$data, $denganPelabuhan): void {
            if (strcasecmp(trim($nama), 'Database') === 0) {
                $data['database'] = $this->bacaSheetDatabase($baris);
            } elseif ($denganPelabuhan && preg_match(self::POLA_SHEET_BULANAN, trim($nama))) {
                $this->bacaPelabuhan($nama, $baris, $data['pelabuhan']);
            }
        });

        if ($data['database'] === null) {
            throw new RuntimeException('Sheet "Database" tidak ditemukan di file ini.');
        }

        DB::transaction(function () use ($data): void {
            $this->simpanUpi($data['database']['upi']);
            $this->simpanPegawai($data['database']);
            $this->simpanKodeBlanko($data['database']['kode_blanko']);
            $this->simpanBox($data['database']['box']);
            $this->simpanLab($data['database']['lab']);
            $this->simpanPelabuhan($data['pelabuhan']);
        });

        return $this->laporan;
    }

    // ------------------------------------------------------------------ membaca

    /**
     * Kolom sheet "Database" (huruf kolom Excel). Baris 1 berisi judul, data mulai baris 2;
     * kolom O & P (kode blanko, box) punya judul di baris 2, data mulai baris 3.
     */
    private const KOLOM = [
        'upi' => 'B',
        'ver_nama' => 'G', 'ver_gol' => 'H', 'ver_pangkat' => 'I', 'ver_jabatan' => 'J', 'ver_nip' => 'K',
        'kode_blanko' => 'O', 'box' => 'P',
        'pphc_nama' => 'Q', 'pphc_gol' => 'R', 'pphc_pangkat' => 'S', 'pphc_jabatan' => 'T', 'pphc_nip' => 'U',
        'petugas' => 'AA', 'lab' => 'AC',
    ];

    /** Judul yang wajib ada, untuk memastikan susunan kolom tidak berubah. */
    private const JUDUL = [
        [1, 'upi', 'UPI'], [1, 'ver_nama', 'Verifikator'], [1, 'pphc_nama', 'PPHC'],
        [1, 'petugas', 'Petugas'], [2, 'kode_blanko', 'Kode'], [2, 'box', 'Box'],
    ];

    private function bacaSheetDatabase(\Generator $baris): array
    {
        $idx = array_map(BacaExcel::kolom(...), self::KOLOM);
        $sel = fn (array $nilai, string $kunci) => isset($nilai[$idx[$kunci]]) ? $nilai[$idx[$kunci]] : null;
        $teks = fn ($v) => is_scalar($v) ? Teks::rapikan((string) $v) : null;

        $hasil = ['upi' => [], 'verifikator' => [], 'pphc' => [], 'petugas' => [], 'kode_blanko' => [], 'box' => [], 'lab' => []];
        $judul = [];

        foreach ($baris as [$nomor, $nilai]) {
            if ($nomor <= 2) {
                $judul[$nomor] = $nilai;
            }
            if ($nomor === 2) {
                $this->cekJudul($judul, $sel);
            }
            if ($nomor < 2) {
                continue;
            }

            $hasil['upi'][] = $teks($sel($nilai, 'upi'));
            $hasil['petugas'][] = $teks($sel($nilai, 'petugas'));
            $hasil['lab'][] = $teks($sel($nilai, 'lab'));

            foreach (['ver' => 'verifikator', 'pphc' => 'pphc'] as $awalan => $jenis) {
                $nama = $teks($sel($nilai, "{$awalan}_nama"));
                if ($nama !== null) {
                    $hasil[$jenis][] = [
                        'nama' => $nama,
                        'golongan' => $teks($sel($nilai, "{$awalan}_gol")),
                        'pangkat' => $teks($sel($nilai, "{$awalan}_pangkat")),
                        'jabatan' => $teks($sel($nilai, "{$awalan}_jabatan")),
                        'nip' => $teks($sel($nilai, "{$awalan}_nip")),
                    ];
                }
            }

            if ($nomor >= 3) {
                $hasil['kode_blanko'][] = $teks($sel($nilai, 'kode_blanko'));
                $box = $sel($nilai, 'box');
                $hasil['box'][] = is_float($box) ? ['angka' => $box] : $teks($box);
            }
        }

        foreach (['upi', 'petugas', 'lab', 'kode_blanko'] as $k) {
            $hasil[$k] = array_values(array_filter($hasil[$k], fn ($v) => $v !== null));
        }
        $hasil['box'] = array_values(array_filter($hasil['box'], fn ($v) => $v !== null));

        return $hasil;
    }

    private function cekJudul(array $judul, callable $sel): void
    {
        foreach (self::JUDUL as [$baris, $kunci, $harus]) {
            $isi = (string) ($sel($judul[$baris] ?? [], $kunci) ?? '');
            if (stripos($isi, $harus) === false) {
                $kolom = self::KOLOM[$kunci];
                throw new RuntimeException(
                    "Susunan sheet Database berubah: sel {$kolom}{$baris} seharusnya berisi \"{$harus}\", ternyata \"{$isi}\". Import dibatalkan."
                );
            }
        }
    }

    /** Cari kolom "PELABUHAN TUJUAN" di baris judul 4–6, lalu ambil isinya mulai baris 8. */
    private function bacaPelabuhan(string $sheet, \Generator $baris, array &$kumpulan): void
    {
        $kolom = null;
        foreach ($baris as [$nomor, $nilai]) {
            if ($nomor >= 4 && $nomor <= 6 && $kolom === null) {
                foreach ($nilai as $i => $v) {
                    if (is_string($v) && stripos($v, 'PELABUHAN') !== false) {
                        $kolom = $i;
                        break;
                    }
                }
            }
            if ($nomor < 8 || $kolom === null) {
                continue;
            }

            $v = $nilai[$kolom] ?? null;
            if (! is_scalar($v) || Teks::rapikan((string) $v) === null) {
                continue;
            }

            $urai = Pelabuhan::uraiLabel((string) $v);
            if ($urai === null) {
                $this->laporan->tidakSah('pelabuhan', Teks::rapikan((string) $v)." ({$sheet})");

                continue;
            }
            $kumpulan[$urai['kode']][$urai['nama']] = ($kumpulan[$urai['kode']][$urai['nama']] ?? 0) + 1;
        }

        if ($kolom === null) {
            $this->laporan->catatan("Sheet {$sheet}: kolom PELABUHAN TUJUAN tidak ditemukan, dilewati.");
        }
    }

    // ------------------------------------------------------------------ menyimpan

    private function simpanUpi(array $daftar): void
    {
        $sudah = [];
        foreach ($daftar as $nama) {
            $kunci = Teks::kunci($nama);
            if (isset($sudah[$kunci])) {
                $this->laporan->duplikat('upi');

                continue;
            }
            $sudah[$kunci] = true;

            $upi = Upi::query()->firstOrCreate(['nama_kunci' => $kunci], ['nama' => $nama]);
            $this->laporan->hitung('upi', $upi->wasRecentlyCreated);
        }
    }

    /**
     * Gabungkan verifikator, PPHC, dan petugas menjadi satu daftar orang (berdasarkan nama),
     * lalu tentukan NIP/golongan/pangkat/jabatan hanya jika datanya tidak saling bentrok.
     */
    private function simpanPegawai(array $db): void
    {
        $orang = [];
        $tambah = function (string $nama, string $flag, ?array $detail = null, ?string $sumber = null) use (&$orang): void {
            $kunci = Teks::kunci($nama);
            $orang[$kunci] ??= ['nama' => $nama, 'flag' => [], 'detail' => []];
            $orang[$kunci]['flag'][$flag] = true;
            if ($detail !== null && array_filter($detail) !== []) {
                $orang[$kunci]['detail'][$sumber] = $detail;
            }
        };

        foreach (['verifikator' => 'is_verifikator', 'pphc' => 'is_pphc'] as $jenis => $flag) {
            foreach ($db[$jenis] as $baris) {
                $detail = array_intersect_key($baris, array_flip(['nip', 'golongan', 'pangkat', 'jabatan']));
                $tambah($baris['nama'], $flag, $detail, $jenis);
            }
        }
        foreach ($db['petugas'] as $nama) {
            $tambah($nama, 'is_petugas');
        }

        // NIP yang dipakai lebih dari satu orang → bentrok untuk semua orang itu.
        $pemilikNip = [];
        foreach ($orang as $kunci => $o) {
            foreach ($o['detail'] as $d) {
                if ($d['nip']) {
                    $pemilikNip[$d['nip']][$kunci] = true;
                }
            }
        }

        foreach ($orang as $kunci => $o) {
            $detail = null;
            $versi = array_values(array_unique(array_map('serialize', $o['detail'])));

            if (count($versi) > 1) {
                $this->laporan->konflik("{$o['nama']}: NIP/golongan/jabatan berbeda antara tabel Verifikator dan PPHC");
            } elseif (count($versi) === 1) {
                $detail = unserialize($versi[0]);
                if ($detail['nip'] && count($pemilikNip[$detail['nip']]) > 1) {
                    $this->laporan->konflik("{$o['nama']}: NIP yang sama juga tercatat untuk orang lain");
                    $detail = null;
                }
            }

            $this->simpanSatuPegawai($kunci, $o['nama'], $o['flag'], $detail);
        }

        $this->laporan->mungkinSama($this->cariNamaMirip(array_column($orang, 'nama')));
    }

    private function simpanSatuPegawai(string $kunci, string $nama, array $flag, ?array $detail): void
    {
        $pegawai = Pegawai::query()->firstOrNew(['nama_kunci' => $kunci]);
        $baru = ! $pegawai->exists;

        if ($baru) {
            $pegawai->nama = $nama;
            $pegawai->aktif = true;
        }
        foreach ($flag as $kolom => $nilai) {
            $pegawai->{$kolom} = $pegawai->{$kolom} || $nilai; // flag tidak pernah dicabut oleh import
        }

        if ($detail !== null) {
            foreach (['golongan', 'pangkat', 'jabatan'] as $kolom) {
                if (blank($pegawai->{$kolom}) && filled($detail[$kolom])) {
                    $pegawai->{$kolom} = $detail[$kolom];
                }
            }
            if (blank($pegawai->nip) && filled($detail['nip'])) {
                $dipakai = Pegawai::query()->where('nip', $detail['nip'])->where('nama_kunci', '!=', $kunci)->exists();
                if ($dipakai) {
                    $this->laporan->konflik("{$nama}: NIP sudah dipakai pegawai lain di database, tidak diisi");
                } else {
                    $pegawai->nip = $detail['nip'];
                }
            }
        }

        $berubah = $pegawai->isDirty();
        $pegawai->save();
        $this->laporan->hitung('pegawai', $baru, $berubah);
    }

    /**
     * Nama yang 2 kata pertamanya sama (tanpa gelar), mis. "Budi Santoso, S.Pi" dan
     * "Budi Santoso Wibowo" — kemungkinan orang yang sama. Hanya dilaporkan, tidak digabung.
     *
     * @param  list<string>  $nama
     * @return list<string>
     */
    private function cariNamaMirip(array $nama): array
    {
        $grup = [];
        foreach ($nama as $n) {
            $tanpaGelar = mb_strtolower(trim(explode(',', $n)[0]));
            $kata = preg_split('/\s+/', $tanpaGelar);
            if (count($kata) >= 2) {
                $grup[$kata[0].' '.$kata[1]][] = $n;
            }
        }

        return array_values(array_map(
            fn ($g) => implode(' / ', $g),
            array_filter($grup, fn ($g) => count($g) > 1),
        ));
    }

    private function simpanKodeBlanko(array $daftar): void
    {
        foreach ($daftar as $urutan => $teks) {
            $urai = KodeBlanko::uraiLabel($teks);
            if ($urai === null) {
                $this->laporan->tidakSah('kode_blanko', $teks);

                continue;
            }
            $kode = KodeBlanko::query()->firstOrCreate($urai, ['urutan' => $urutan + 1, 'aktif' => true]);
            $this->laporan->hitung('kode_blanko', $kode->wasRecentlyCreated);
        }
    }

    private function simpanBox(array $daftar): void
    {
        foreach ($daftar as $teks) {
            $urai = is_string($teks) ? BoxArsip::uraiLabel($teks) : null;
            if ($urai === null) {
                // Sel angka (mis. 2026.1) tidak bisa dibedakan dari 2026.10, jadi tidak ditebak.
                $this->laporan->tidakSah('box', is_array($teks) ? (string) $teks['angka'].' (sel angka)' : (string) $teks);

                continue;
            }
            $box = BoxArsip::query()->firstOrCreate($urai, ['aktif' => true]);
            $this->laporan->hitung('box', $box->wasRecentlyCreated);
        }
    }

    private function simpanLab(array $daftar): void
    {
        foreach (array_unique(array_map('mb_strtoupper', $daftar)) as $nama) {
            $lab = LabLhu::query()->firstOrCreate(['nama' => $nama], ['aktif' => true]);
            $this->laporan->hitung('lab', $lab->wasRecentlyCreated);
        }
    }

    /** @param  array<string, array<string, int>>  $kumpulan  kode => [nama => jumlah pemakaian] */
    private function simpanPelabuhan(array $kumpulan): void
    {
        ksort($kumpulan);
        foreach ($kumpulan as $kode => $varian) {
            arsort($varian);
            $nama = array_key_first($varian); // penulisan yang paling sering dipakai

            $pelabuhan = Pelabuhan::query()->firstOrCreate(['kode' => $kode], ['nama' => $nama, 'aktif' => true]);
            $this->laporan->hitung('pelabuhan', $pelabuhan->wasRecentlyCreated);
            if ($pelabuhan->negara_id === null) {
                $this->laporan->catatan("Pelabuhan {$pelabuhan->label}: kode negara \"".substr($kode, 0, 2).'" tidak dikenal.');
            }
        }
    }
}
