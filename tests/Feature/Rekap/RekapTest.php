<?php

namespace Tests\Feature\Rekap;

use App\Enums\Peran;
use App\Enums\StatusPnbp;
use App\Enums\StatusVerifikasi;
use App\Filament\Pages\Rekap\HalamanRekapBulanan;
use App\Filament\Pages\Rekap\HalamanRekapPnbp;
use App\Models\Permohonan;
use App\Support\Rekap\RekapBulanan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/** Rekap bulanan (dasar: tanggal verifikasi / tanggal terbit) dan rekap PNBP. */
class RekapTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /** @var array<string, Permohonan> */
    private array $p = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-03 10:00'));

        $verif = fn (string $permohonan, ?StatusVerifikasi $status, ?string $tanggal) => [
            'tanggal_permohonan' => $permohonan, 'status_verifikasi' => $status, 'tanggal_verifikasi' => $tanggal,
        ];

        $this->p = [
            // diajukan Oktober, diverifikasi November → masuk November
            'ok_nov' => Permohonan::factory()->create($verif('2026-10-28', StatusVerifikasi::Ok, '2026-11-02')),
            'tolak_nov' => Permohonan::factory()->create($verif('2026-11-09', StatusVerifikasi::Tolak, '2026-11-10')),
            'belum_nov' => Permohonan::factory()->create($verif('2026-11-15', null, null)),
            'batal_okt' => Permohonan::factory()->create($verif('2026-10-03', StatusVerifikasi::Batal, '2026-10-05')),
            'jp_nov' => Permohonan::factory()->create($verif('2026-11-29', StatusVerifikasi::JanganProses, '2026-11-30')),
            // diverifikasi November, terbit Desember, belum bayar
            'terbit_des' => Permohonan::factory()->tercetak('2026-12-01')->create($verif('2026-11-25', StatusVerifikasi::Ok, '2026-11-26')),
            // diverifikasi & terbit November, sudah bayar
            'terbit_nov' => Permohonan::factory()->tercetak('2026-11-20')
                ->create($verif('2026-11-18', StatusVerifikasi::Ok, '2026-11-19') + ['status_pnbp' => StatusPnbp::SudahTerbayar]),
            'tahun_lalu' => Permohonan::factory()->create($verif('2025-11-01', StatusVerifikasi::Ok, '2025-11-03')),
        ];

        Permohonan::factory()->create($verif('2026-11-04', StatusVerifikasi::Ok, '2026-11-05'))->delete();
    }

    public function test_rekap_bulanan_menghitung_menurut_tanggal_verifikasi_dan_tanggal_terbit(): void
    {
        $rekap = RekapBulanan::tahun(2026);

        $this->assertCount(13, $rekap);
        $this->assertSame('November 2026', $rekap['11']['bulan']);
        $this->assertSame('2026-11-30', $rekap['11']['sampai']->toDateString());

        $nov = array_intersect_key($rekap['11'], array_flip(['belum', 'ok', 'tolak', 'batal', 'jangan_proses', 'jumlah', 'tercetak_belum_bayar', 'tercetak_sudah_bayar', 'tercetak_total']));
        $this->assertSame([
            'belum' => 1, 'ok' => 3, 'tolak' => 1, 'batal' => 0, 'jangan_proses' => 1, 'jumlah' => 6,
            'tercetak_belum_bayar' => 0, 'tercetak_sudah_bayar' => 1, 'tercetak_total' => 1,
        ], $nov, 'permohonan Oktober yang diverifikasi November masuk November; yang dihapus tidak dihitung');

        $this->assertSame(1, $rekap['10']['batal']);
        $this->assertSame(0, $rekap['10']['ok']);
        $this->assertSame(1, $rekap['12']['tercetak_belum_bayar'], 'tercetak dihitung menurut bulan tanggal terbit');
        $this->assertSame(0, $rekap['12']['jumlah']);

        $this->assertSame('Total 2026', $rekap['total']['bulan']);
        $this->assertSame(7, $rekap['total']['jumlah']);
        $this->assertSame(2, $rekap['total']['tercetak_total']);

        $this->assertSame(1, RekapBulanan::tahun(2025)['11']['ok']);
    }

    public function test_rekap_rentang_untuk_dashboard(): void
    {
        $this->assertSame([
            'belum' => 1, 'ok' => 3, 'tolak' => 1, 'batal' => 0, 'jangan_proses' => 1,
            'tercetak_belum_bayar' => 0, 'tercetak_sudah_bayar' => 1,
        ], RekapBulanan::rentang(Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30')));
    }

    public function test_halaman_rekap_bulanan_bisa_ganti_tahun_dan_diekspor(): void
    {
        $this->actingAs($this->buatUser(Peran::Pimpinan));

        Livewire::test(HalamanRekapBulanan::class)
            ->assertSuccessful()
            ->assertSee('November 2026')
            ->assertTableColumnStateSet('ok', 3, '11')
            ->assertTableColumnStateSet('jumlah', 7, 'total')
            ->assertTableColumnStateSet('tercetak_belum_bayar', 1, '12')
            ->filterTable('tahun', '2025')
            ->assertTableColumnStateSet('ok', 1, '11')
            ->assertTableColumnStateSet('ok', 1, 'total')
            ->callAction('ekspor_excel')
            ->assertFileDownloaded();
    }

    public function test_rekap_pnbp_menyaring_tanggal_terbit_bulan_ini_dan_meringkas(): void
    {
        $this->actingAs($this->buatUser(Peran::BendaharaPnbp));
        $lunas = Permohonan::factory()->tercetak('2026-12-02')->create(['status_pnbp' => StatusPnbp::SudahTerbayar]);

        Livewire::test(HalamanRekapPnbp::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$this->p['terbit_des'], $lunas])
            ->assertCanNotSeeTableRecords([$this->p['terbit_nov'], $this->p['ok_nov']])
            ->assertSee('Belum terbayar 1 · Sudah terbayar 1 · Total 2')
            ->filterTable('status_pnbp', StatusPnbp::BelumTerbayar->value)
            ->assertCanSeeTableRecords([$this->p['terbit_des']])
            ->assertCanNotSeeTableRecords([$lunas])
            ->assertSee('Belum terbayar 1 · Sudah terbayar 0 · Total 1')
            ->resetTableFilters()
            ->filterTable('tanggal_terbit', ['dari' => '2026-11-01', 'sampai' => '2026-11-30'])
            ->assertCanSeeTableRecords([$this->p['terbit_nov']])
            ->assertCanNotSeeTableRecords([$this->p['terbit_des'], $lunas])
            ->callAction('ekspor_excel')
            ->assertFileDownloaded();
    }

    public function test_halaman_rekap_bisa_dibuka_semua_peran(): void
    {
        foreach ([Peran::Front, Peran::Verifikator, Peran::Pimpinan, Peran::PetugasArsip] as $peran) {
            $this->actingAs($this->buatUser($peran));
            $this->get(HalamanRekapBulanan::getUrl())->assertOk();
            $this->get(HalamanRekapPnbp::getUrl())->assertOk();
        }
    }
}
