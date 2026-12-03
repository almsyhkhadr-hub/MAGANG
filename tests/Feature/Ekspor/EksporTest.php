<?php

namespace Tests\Feature\Ekspor;

use App\Enums\Peran;
use App\Enums\StatusVerifikasi;
use App\Filament\Pages\Antrian\AntrianVerifikasi;
use App\Filament\Pages\Modul\RekapPemakaianLhu;
use App\Filament\Resources\Lhu\Pages\DaftarLhu;
use App\Filament\Resources\PengembalianDraft\Pages\DaftarPengembalianDraft;
use App\Filament\Resources\Permohonan\Pages\DaftarPermohonan;
use App\Filament\Resources\SeriUk\Pages\DaftarSeriUk;
use App\Models\Lhu;
use App\Models\Negara;
use App\Models\PengembalianDraft;
use App\Models\Permohonan;
use App\Services\SeriUk\PenomoranSeriUk;
use App\Support\Ekspor\BukuExcel;
use App\Support\Ekspor\KolomEkspor;
use DateTimeInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

/** Ekspor Excel: isi file (dibaca ulang) dan tombol ekspor di tabel-tabel utama. */
class EksporTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-03 10:00'));
    }

    /** @return list<list<mixed>> nilai sel per baris (baris kosong dilewati) */
    private function baca(string $path): array
    {
        $reader = new Reader;
        $reader->open($path);
        $baris = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $baris[] = $row->toArray();
            }
            break;
        }
        $reader->close();

        return $baris;
    }

    /** Ambil file hasil unduhan Livewire, simpan sementara, lalu baca isinya. */
    private function bacaUnduhan(Testable $test): array
    {
        $path = tempnam(sys_get_temp_dir(), 'uji').'.xlsx';
        file_put_contents($path, base64_decode(data_get($test->effects, 'download.content')));

        try {
            return $this->baca($path);
        } finally {
            @unlink($path);
        }
    }

    public function test_file_berisi_keterangan_grup_judul_dan_data_dengan_tipe_yang_benar(): void
    {
        $kolom = [
            KolomEkspor::bulat('NO', fn (array $r, int $nomor) => $nomor),
            KolomEkspor::teks('NAMA', fn (array $r) => $r['nama'], 'Data'),
            KolomEkspor::tanggal('TANGGAL', fn (array $r) => $r['tanggal'], 'Data'),
            KolomEkspor::teks('STATUS', fn (array $r) => $r['status']),
            KolomEkspor::teks('UDANG', fn (array $r) => $r['udang']),
            KolomEkspor::angka('NILAI', fn (array $r) => $r['nilai']),
        ];
        $data = [
            ['nama' => 'Satu', 'tanggal' => Carbon::parse('2026-11-03'), 'status' => StatusVerifikasi::JanganProses, 'udang' => true, 'nilai' => '1234.5'],
            ['nama' => 'Dua', 'tanggal' => null, 'status' => null, 'udang' => false, 'nilai' => null],
        ];

        $path = BukuExcel::tulis('Uji', $kolom, $data, ['Judul uji', 'Filter: contoh']);
        $baris = $this->baca($path);
        @unlink($path);

        $this->assertSame(['Judul uji'], $baris[0]);
        $this->assertSame(['Filter: contoh'], $baris[1]);
        $this->assertSame('Data', $baris[2][1], 'baris grup (baris kosong pemisah tidak terbaca)');
        $this->assertSame(['NO', 'NAMA', 'TANGGAL', 'STATUS', 'UDANG', 'NILAI'], $baris[3]);

        [$no, $nama, $tanggal, $status, $udang, $nilai] = $baris[4];
        $this->assertSame(1, $no);
        $this->assertSame('Satu', $nama);
        $this->assertInstanceOf(DateTimeInterface::class, $tanggal, 'tanggal tetap tanggal, bukan teks');
        $this->assertSame('2026-11-03', $tanggal->format('Y-m-d'));
        $this->assertSame('Jangan Proses', $status, 'enum ditulis sebagai label');
        $this->assertSame('Ya', $udang);
        $this->assertEqualsWithDelta(1234.5, $nilai, 0.001, 'angka tetap angka');

        $this->assertSame(2, $baris[5][0]);
        $this->assertSame('Tidak', $baris[5][4]);
    }

    public function test_ekspor_permohonan_mengikuti_filter_tabel(): void
    {
        $this->actingAs($this->buatUser(Peran::Front)); // semua yang bisa melihat boleh mengekspor
        Permohonan::factory()->create(['nomor_aju' => '11111', 'status_verifikasi' => StatusVerifikasi::Tolak, 'tanggal_verifikasi' => today()]);
        Permohonan::factory()->ok()->create(['nomor_aju' => '22222']);

        $test = Livewire::test(DaftarPermohonan::class)
            ->filterTable('status_verifikasi', StatusVerifikasi::Tolak->value)
            ->callAction('ekspor_excel')
            ->assertFileDownloaded();

        $teks = collect($this->bacaUnduhan($test))->flatten()
            ->map(fn ($v) => $v instanceof DateTimeInterface ? $v->format('Y-m-d') : (string) $v)->implode('|');

        $this->assertStringContainsString('Daftar Permohonan', $teks);
        $this->assertStringContainsString('Filter: ', $teks);
        $this->assertStringContainsString('11111', $teks);
        $this->assertStringNotContainsString('22222', $teks, 'permohonan di luar filter tidak ikut');
    }

    public function test_tombol_ekspor_ada_dan_berjalan_di_tabel_utama(): void
    {
        $admin = $this->buatUser(Peran::Admin);
        $this->actingAs($admin);

        $lhu = Lhu::factory()->create(['jumlah_po' => 2]);
        $udang = Permohonan::factory()->udang()->create(['lhu_id' => $lhu->id]);
        PengembalianDraft::query()->create([
            'permohonan_id' => $udang->id, 'tanggal_pengembalian' => today(), 'nomor_seri_blanko' => '260000001',
            'perubahan_data' => 'Uji', 'dibuat_oleh' => $admin->id,
        ]);
        $uk = Permohonan::factory()->ok()->create(['negara_id' => Negara::where('kode_iso2', 'GB')->value('id')]);
        app(PenomoranSeriUk::class)->ambil($uk, $admin);
        Permohonan::factory()->create(); // menunggu verifikasi

        foreach ([DaftarLhu::class, RekapPemakaianLhu::class, DaftarPengembalianDraft::class, DaftarSeriUk::class, AntrianVerifikasi::class] as $halaman) {
            $test = Livewire::test($halaman)
                ->assertActionVisible('ekspor_excel')
                ->callAction('ekspor_excel')
                ->assertFileDownloaded();

            $this->assertGreaterThanOrEqual(4, count($this->bacaUnduhan($test)), $halaman.': 2 baris keterangan + judul + data');
        }
    }
}
