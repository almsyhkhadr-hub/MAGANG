<?php

namespace Tests\Feature;

use App\Models\BoxArsip;
use App\Models\KodeBlanko;
use App\Models\LabLhu;
use App\Models\Pegawai;
use App\Models\Pelabuhan;
use App\Models\Upi;
use App\Services\ImportMaster\BacaExcel;
use App\Services\ImportMaster\ImportMaster;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use Tests\TestCase;

/**
 * File Excel uji dibuat saat test berjalan, berisi data PALSU dengan susunan kolom
 * yang sama seperti SI-MBULAN. Tidak ada file Excel asli yang dipakai atau di-commit.
 */
class ImportMasterTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true; // butuh daftar negara untuk pelabuhan

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->file = tempnam(sys_get_temp_dir(), 'uji_').'.xlsx';
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        parent::tearDown();
    }

    /** Satu baris sheet: ['B' => 'PT A', 'AA' => 'Eko'] → array nilai per indeks kolom. */
    private function baris(array $sel): Row
    {
        $nilai = array_fill(0, 30, null);
        foreach ($sel as $kolom => $isi) {
            $nilai[BacaExcel::kolom($kolom)] = $isi;
        }

        return Row::fromValues($nilai);
    }

    private function orang(string $awal, string $nama, string $gol, string $nip): array
    {
        $k = $awal === 'ver' ? ['G', 'H', 'I', 'J', 'K'] : ['Q', 'R', 'S', 'T', 'U'];

        return [$k[0] => $nama, $k[1] => $gol, $k[2] => 'Penata', $k[3] => 'Pengendali Mutu', $k[4] => $nip];
    }

    private function buatFile(array $judulB1 = ['B' => 'UPI']): void
    {
        $w = new Writer;
        $w->openToFile($this->file);
        $w->getCurrentSheet()->setName('Database');

        $w->addRow($this->baris($judulB1 + ['G' => 'Verifikator', 'Q' => 'PPHC', 'AA' => 'Petugas', 'AC' => 'LAB']));
        $w->addRow($this->baris(['B' => 'PT Contoh Satu', 'O' => 'Kode', 'P' => 'Box', 'AA' => 'Eko Prasetyo', 'AC' => 'brin']
            + $this->orang('ver', 'Budi Santoso, S.Pi', 'III/a', '199001012015031001')
            + $this->orang('pphc', 'Budi Santoso, S.Pi', 'III/a', '199001012015031001')));
        $w->addRow($this->baris(['B' => '  PT  Contoh   Satu ', 'O' => 'F (USA)', 'P' => '2026.1', 'AA' => 'Budi Santoso, S.Pi', 'AC' => 'BRIN']
            + $this->orang('ver', 'Citra Lestari', 'III/b', '199202022016042002')
            + $this->orang('pphc', 'Dewi Anggraini', 'III/c', '199202022016042002')));   // NIP sama → bentrok
        $w->addRow($this->baris(['B' => 'CV Dua', 'O' => 'XA  ( Jerman)', 'P' => '2026.10', 'AA' => 'Budi Santoso Wibowo', 'AC' => 'Lab Lain']
            + $this->orang('ver', 'Fajar Nugroho', 'III/a', '199303032017051003')
            + $this->orang('pphc', 'Fajar Nugroho', 'III/d', '199303032017051003'))); // golongan beda → bentrok
        $w->addRow($this->baris(['O' => 'kode rusak', 'P' => 2026.2]));               // tidak sah

        $w->addNewSheetAndMakeItCurrent()->setName('Januari26');
        $w->addRow(Row::fromValues(['SI-MBULAN']));
        for ($i = 2; $i <= 7; $i++) {
            $w->addRow(Row::fromValues($i === 5 ? ['No', 'UPI', 'PELABUHAN TUJUAN'] : []));
        }
        foreach (['USSAV-SAVANNAH,US', 'USSAV - savannah,us', 'USSAV-SAVANAH', 'jptyo-Tokyo', 'SAVANNAH,GA,USA', 'ZZABC-ANTAH'] as $p) {
            $w->addRow(Row::fromValues([1, 'PT Contoh Satu', $p]));
        }

        $w->addNewSheetAndMakeItCurrent()->setName('Rekap'); // diabaikan
        $w->addRow(Row::fromValues(['XXXXX-BUKAN PELABUHAN']));
        $w->close();
    }

    public function test_import_mengisi_master_data_dan_merapikan(): void
    {
        $this->buatFile();
        $laporan = (new ImportMaster)->jalankan($this->file);

        // UPI: spasi dirapikan, duplikat dibuang
        $this->assertSame(['CV Dua', 'PT Contoh Satu'], Upi::orderBy('nama')->pluck('nama')->all());
        $this->assertSame(1, $laporan->jumlah['upi']['duplikat']);

        // Pegawai digabung per nama; fungsi bisa lebih dari satu
        $budi = Pegawai::where('nama', 'Budi Santoso, S.Pi')->firstOrFail();
        $this->assertTrue($budi->is_verifikator && $budi->is_pphc && $budi->is_petugas);
        $this->assertSame('199001012015031001', $budi->nip);
        $this->assertSame('III/a', $budi->golongan);
        $this->assertSame(6, Pegawai::count());

        // NIP bentrok → dikosongkan dan dilaporkan, tidak ditebak
        $this->assertNull(Pegawai::where('nama', 'Citra Lestari')->value('nip'));
        $this->assertNull(Pegawai::where('nama', 'Dewi Anggraini')->value('nip'));
        $this->assertNull(Pegawai::where('nama', 'Fajar Nugroho')->value('nip'));
        $this->assertCount(3, $laporan->konflik);
        $this->assertSame(['Budi Santoso, S.Pi / Budi Santoso Wibowo'], $laporan->mungkinSama);

        // Kode blanko, box, lab
        $this->assertSame(['F (USA)', 'XA (Jerman)'], KodeBlanko::orderBy('urutan')->pluck('label')->all());
        $this->assertSame(['2026.1', '2026.10'], BoxArsip::orderBy('nomor')->pluck('label')->all());
        $this->assertSame(1, $laporan->jumlah['kode_blanko']['tidak_sah']);
        $this->assertSame(1, $laporan->jumlah['box']['tidak_sah']); // sel angka 2026.2 tidak ditebak
        $this->assertSame(['BRIN', 'LAB LAIN'], LabLhu::orderBy('nama')->pluck('nama')->all());

        // Pelabuhan: penulisan terbanyak dipakai, negara terhubung dari 2 huruf kode
        $savannah = Pelabuhan::where('kode', 'USSAV')->firstOrFail();
        $this->assertSame('USSAV-SAVANNAH,US', $savannah->label);
        $this->assertSame('US', $savannah->negara->kode_iso2);
        $this->assertSame('JPTYO-TOKYO', Pelabuhan::where('kode', 'JPTYO')->value('label'));
        $this->assertNull(Pelabuhan::where('kode', 'ZZABC')->value('negara_id'));
        $this->assertSame(3, Pelabuhan::count());
        $this->assertSame(1, $laporan->jumlah['pelabuhan']['tidak_sah']);
        $this->assertNotEmpty($laporan->catatan); // ZZ tidak dikenal
    }

    public function test_import_ulang_tidak_membuat_data_dobel_dan_tidak_menimpa_suntingan(): void
    {
        $this->buatFile();
        (new ImportMaster)->jalankan($this->file);

        // Admin menyunting data setelah import pertama
        Pegawai::where('nama', 'Citra Lestari')->update(['nip' => '199999992020121001', 'jabatan' => 'Kepala Seksi']);
        Upi::where('nama', 'CV Dua')->update(['aktif' => false]);

        $jumlahSebelum = [Upi::count(), Pegawai::count(), KodeBlanko::count(), BoxArsip::count(), LabLhu::count(), Pelabuhan::count()];
        $laporan = (new ImportMaster)->jalankan($this->file);

        $this->assertSame($jumlahSebelum, [Upi::count(), Pegawai::count(), KodeBlanko::count(), BoxArsip::count(), LabLhu::count(), Pelabuhan::count()]);
        foreach ($laporan->jumlah as $jenis => $j) {
            $this->assertSame(0, $j['baru'], "{$jenis} tidak boleh bertambah");
        }

        $citra = Pegawai::where('nama', 'Citra Lestari')->first();
        $this->assertSame('199999992020121001', $citra->nip);
        $this->assertSame('Kepala Seksi', $citra->jabatan);
        $this->assertFalse(Upi::where('nama', 'CV Dua')->first()->aktif);
    }

    public function test_import_dibatalkan_jika_susunan_kolom_berubah(): void
    {
        $this->buatFile(['B' => 'Nama Perusahaan']);

        try {
            (new ImportMaster)->jalankan($this->file);
            $this->fail('Seharusnya gagal');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('B1', $e->getMessage());
        }

        $this->assertSame(0, Upi::count());
    }

    public function test_perintah_artisan(): void
    {
        $this->buatFile();

        $this->artisan('simbulan:import-master', ['file' => $this->file])
            ->expectsOutputToContain('Membaca')
            ->assertSuccessful();

        $this->artisan('simbulan:import-master', ['file' => 'tidak-ada.xlsx'])
            ->expectsOutputToContain('File tidak ditemukan')
            ->assertFailed();

        $this->assertSame(2, Upi::count());
    }
}
