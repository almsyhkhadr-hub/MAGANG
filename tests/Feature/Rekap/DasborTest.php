<?php

namespace Tests\Feature\Rekap;

use App\Enums\Peran;
use App\Enums\StatusVerifikasi;
use App\Filament\Pages\Dasbor;
use App\Filament\Widgets\GrafikPermohonanBulanan;
use App\Filament\Widgets\GrafikStatusDokumen;
use App\Filament\Widgets\JadwalHariIni;
use App\Filament\Widgets\NegaraTeratas;
use App\Filament\Widgets\StatistikPnbp;
use App\Filament\Widgets\StatistikVerifikasi;
use App\Filament\Widgets\UpiTeratas;
use App\Models\JadwalHarian;
use App\Models\Negara;
use App\Models\Pegawai;
use App\Models\Permohonan;
use App\Models\Upi;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

use function Livewire\invade;

/** Dasbor: filter rentang tanggal, kartu angka, grafik, peringkat, jadwal hari ini. */
class DasborTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const NOVEMBER = ['dari' => '2026-11-01', 'sampai' => '2026-11-30'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-03 10:00'));
        $this->actingAs($this->buatUser(Peran::Pimpinan));
    }

    /** @return array<string, string> label => nilai */
    private function angka(string $widget, array $filter): array
    {
        $stats = invade(Livewire::test($widget, ['pageFilters' => $filter])->instance())->getStats();

        return collect($stats)->mapWithKeys(fn (Stat $s) => [(string) $s->getLabel() => (string) $s->getValue()])->all();
    }

    public function test_dasbor_terbuka_untuk_semua_peran(): void
    {
        foreach ([Peran::Front, Peran::BendaharaPnbp, Peran::PetugasArsip] as $peran) {
            $this->actingAs($this->buatUser($peran))->get(Dasbor::getUrl())
                ->assertOk()->assertSee('Rentang tanggal');
        }
    }

    public function test_rentang_bawaan_bulan_ini_dan_tanggal_terbalik_ditukar(): void
    {
        [$dari, $sampai] = Dasbor::rentangDari(null);
        $this->assertSame(['2026-12-01', '2026-12-03'], [$dari->toDateString(), $sampai->toDateString()]);

        [$dari, $sampai] = Dasbor::rentangDari(['dari' => '2026-12-10', 'sampai' => '2026-11-05']);
        $this->assertSame(['2026-11-05', '2026-12-10'], [$dari->toDateString(), $sampai->toDateString()]);

        [$dari] = Dasbor::rentangDari(['dari' => 'bukan-tanggal']);
        $this->assertSame('2026-12-01', $dari->toDateString());
    }

    public function test_kartu_angka_mengikuti_rentang(): void
    {
        Permohonan::factory()->count(2)->create(['tanggal_permohonan' => '2026-11-03', 'status_verifikasi' => StatusVerifikasi::Ok, 'tanggal_verifikasi' => '2026-11-04']);
        Permohonan::factory()->create(['tanggal_permohonan' => '2026-11-03', 'status_verifikasi' => StatusVerifikasi::Tolak, 'tanggal_verifikasi' => '2026-11-04']);
        Permohonan::factory()->create(['tanggal_permohonan' => '2026-12-01', 'status_verifikasi' => StatusVerifikasi::Ok, 'tanggal_verifikasi' => '2026-12-02']);
        Permohonan::factory()->create(['tanggal_permohonan' => '2026-10-10']); // belum verifikasi: selalu dihitung
        Permohonan::factory()->tercetak('2026-11-20')->create();

        $this->assertSame(
            ['Belum verifikasi' => '1', 'OK' => '2', 'Tolak' => '1', 'Batal' => '0', 'Jangan Proses' => '0'],
            $this->angka(StatistikVerifikasi::class, self::NOVEMBER),
            'yang tercetak diverifikasi hari ini (Desember), jadi tidak ikut OK November',
        );
        $this->assertSame('2', $this->angka(StatistikVerifikasi::class, [])['OK'], 'bawaan: bulan ini');

        $this->assertSame(
            ['SMKHP tercetak' => '1', 'Belum terbayar' => '1', 'Sudah terbayar' => '0'],
            $this->angka(StatistikPnbp::class, self::NOVEMBER),
        );

        Livewire::test(StatistikVerifikasi::class, ['pageFilters' => self::NOVEMBER])
            ->assertSee('diverifikasi 1 Nov 2026 – 30 Nov 2026');
    }

    public function test_grafik_per_bulan_dan_status_dokumen(): void
    {
        Permohonan::factory()->count(3)->create(['tanggal_permohonan' => '2026-11-10']);
        Permohonan::factory()->create(['tanggal_permohonan' => '2026-01-15']);
        Permohonan::factory()->create(['tanggal_permohonan' => '2025-11-15']); // 13 bulan lalu: di luar grafik
        Permohonan::factory()->ok()->create(['tanggal_permohonan' => '2026-11-12']);

        $bulanan = invade(Livewire::test(GrafikPermohonanBulanan::class, ['pageFilters' => self::NOVEMBER])->instance())->getData();
        $this->assertCount(12, $bulanan['labels']);
        $this->assertSame('Des 2025', $bulanan['labels'][0]);
        $this->assertSame('Nov 2026', $bulanan['labels'][11]);
        $this->assertSame(4, $bulanan['datasets'][0]['data'][11]);
        $this->assertSame(1, $bulanan['datasets'][0]['data'][1], 'Januari 2026');
        $this->assertSame(5, array_sum($bulanan['datasets'][0]['data']), 'yang 13 bulan lalu tidak ikut');

        $status = invade(Livewire::test(GrafikStatusDokumen::class, ['pageFilters' => self::NOVEMBER])->instance())->getData();
        $this->assertSame('Proses Verifikasi', $status['labels'][0], 'urut menurut alur kerja');
        $this->assertSame(3, $status['datasets'][0]['data'][0]);
        $this->assertSame(1, $status['datasets'][0]['data'][1], 'OK → Lanjut Input 2 dan 3');
        $this->assertCount(8, $status['labels']);

        Livewire::test(GrafikPermohonanBulanan::class, ['pageFilters' => self::NOVEMBER])->assertSee('Nov 2026: 4');
    }

    public function test_peringkat_negara_dan_upi(): void
    {
        $jepang = Negara::query()->where('kode_iso2', 'JP')->value('id') ?? Negara::query()->create(['kode_iso2' => 'JP', 'nama' => 'Japan'])->id;
        $usa = Negara::query()->firstOrCreate(['kode_iso2' => 'US'], ['nama' => 'United States'])->id;
        $upi = Upi::factory()->create(['nama' => 'UPI Uji Teratas']);

        Permohonan::factory()->count(3)->create(['tanggal_permohonan' => '2026-11-05', 'negara_id' => $usa, 'upi_id' => $upi->id]);
        Permohonan::factory()->create(['tanggal_permohonan' => '2026-11-06', 'negara_id' => $jepang]);
        Permohonan::factory()->count(5)->create(['tanggal_permohonan' => '2026-10-06', 'negara_id' => $jepang]); // di luar rentang

        Livewire::test(NegaraTeratas::class, ['pageFilters' => self::NOVEMBER])
            ->assertSuccessful()
            ->assertTableColumnStateSet('peringkat', 1, (string) $usa)
            ->assertTableColumnStateSet('jumlah', 3, (string) $usa)
            ->assertTableColumnStateSet('jumlah', 1, (string) $jepang)
            ->assertSee('75,0%');

        Livewire::test(UpiTeratas::class, ['pageFilters' => self::NOVEMBER])
            ->assertTableColumnStateSet('nama', 'UPI Uji Teratas', (string) $upi->id)
            ->assertTableColumnStateSet('peringkat', 1, (string) $upi->id);
    }

    public function test_jadwal_hari_ini(): void
    {
        [$a, $b] = Pegawai::factory()->verifikator()->count(2)->create();
        $p = Pegawai::factory()->pphc()->create();
        JadwalHarian::simpanTanggal(today(), ['verifikator' => [$a->id, $b->id], 'pphc' => [$p->id]]);

        Livewire::test(JadwalHariIni::class)
            ->assertSee('Jadwal hari ini — Kamis, 3 Desember 2026')
            ->assertTableColumnStateSet('verifikator', $a->nama, '1')
            ->assertTableColumnStateSet('pphc', $p->nama, '1')
            ->assertTableColumnStateSet('verifikator', $b->nama, '2')
            ->assertTableColumnStateNotSet('pphc', $p->nama, '2');
    }
}
