<?php

namespace Tests\Feature\Permohonan;

use App\Enums\Peran;
use App\Enums\StatusCetak;
use App\Filament\Pages\Antrian\AntrianInput2;
use App\Filament\Pages\Antrian\AntrianVerifikasi;
use App\Filament\Resources\MasterData\Upi\Pages\KelolaUpi;
use App\Filament\Resources\Permohonan\Pages\BuatPermohonan;
use App\Filament\Resources\Permohonan\Pages\DaftarPermohonan;
use App\Filament\Resources\Permohonan\Pages\LihatPermohonan;
use App\Models\Negara;
use App\Models\Pegawai;
use App\Models\Pelabuhan;
use App\Models\Permohonan;
use App\Models\Upi;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Halaman permohonan, form tahap di modal, dan hak akses lewat antarmuka. */
class PanelPermohonanTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public static function halaman(): array
    {
        return [
            ['/permohonan'], ['/permohonan/buat'], ['/pengaturan/log-aktivitas'],
            ['/antrian/input-hari-ini'], ['/antrian/verifikasi'], ['/antrian/scanning'], ['/antrian/input2'],
            ['/antrian/input3'], ['/antrian/blanko'], ['/antrian/cetak'], ['/antrian/pnbp'],
            ['/antrian/penyerahan'], ['/antrian/arsip'],
        ];
    }

    #[DataProvider('halaman')]
    public function test_admin_membuka_semua_halaman_permohonan(string $url): void
    {
        Permohonan::factory()->udang()->create();
        Permohonan::factory()->ok()->create(['status_cetak' => StatusCetak::SiapCetak]);

        $this->actingAs($this->buatUser(Peran::Admin))->get($url)->assertOk();
    }

    public function test_halaman_detail_menampilkan_semua_tahap_dan_riwayat(): void
    {
        $p = Permohonan::factory()->udang()->create();

        $this->actingAs($this->buatUser(Peran::Pimpinan))
            ->get("/permohonan/{$p->id}")
            ->assertOk()
            ->assertSee('Input 1 (Front)')
            ->assertSee('Scanning Cesium-137')
            ->assertSee('Riwayat perubahan')
            ->assertSee($p->upi->nama);
    }

    public function test_hak_akses_halaman_sesuai_peran(): void
    {
        $pimpinan = $this->buatUser(Peran::Pimpinan);
        $this->actingAs($pimpinan)->get('/permohonan')->assertOk();
        $this->actingAs($pimpinan)->get('/permohonan/buat')->assertForbidden();
        $this->actingAs($pimpinan)->get('/antrian/verifikasi')->assertForbidden();
        $this->actingAs($pimpinan)->get('/pengaturan/log-aktivitas')->assertForbidden();

        $this->actingAs($this->buatUser(Peran::Input2))->get('/antrian/input2')->assertOk();
        $this->actingAs($this->buatUser(Peran::Input2))->get('/antrian/cetak')->assertForbidden();
    }

    public function test_front_membuat_permohonan_lewat_form(): void
    {
        $front = $this->buatUser(Peran::Front);
        $this->actingAs($front);

        Livewire::test(BuatPermohonan::class)
            ->fillForm([
                'tanggal_permohonan' => '2026-12-03',
                'nomor_aju' => '42',
                'upi_id' => Upi::factory()->create()->id,
                'negara_id' => Negara::where('kode_iso2', 'US')->value('id'),
                'tanggal_keberangkatan' => '2026-12-10',
                'verifikator_id' => Pegawai::factory()->verifikator()->create()->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $p = Permohonan::firstOrFail();
        $this->assertSame('00042', $p->nomor_aju);
        $this->assertSame($front->id, $p->input1_oleh);
        $this->assertSame('2026-12-01', $p->periode->format('Y-m-d'));
    }

    public function test_nomor_aju_dobel_muncul_sebagai_error_di_form(): void
    {
        $this->actingAs($this->buatUser(Peran::Front));
        $lama = Permohonan::factory()->create(['tanggal_permohonan' => '2026-12-01', 'nomor_aju' => '00042']);

        Livewire::test(BuatPermohonan::class)
            ->fillForm([
                'tanggal_permohonan' => '2026-12-03', 'nomor_aju' => '42', 'upi_id' => $lama->upi_id,
                'negara_id' => $lama->negara_id, 'tanggal_keberangkatan' => '2026-12-10', 'verifikator_id' => $lama->verifikator_id,
            ])
            ->call('create')
            ->assertHasFormErrors(['nomor_aju']);
    }

    public function test_verifikator_mengisi_dari_antrian(): void
    {
        $pegawai = Pegawai::factory()->verifikator()->create();
        $user = $this->buatUser(Peran::Verifikator);
        $user->update(['pegawai_id' => $pegawai->id]);
        $p = Permohonan::factory()->create(['verifikator_id' => $pegawai->id]);
        $this->actingAs($user->fresh());

        Livewire::test(AntrianVerifikasi::class)
            ->assertCanSeeTableRecords([$p])
            ->callAction(TestAction::make('tahap_verifikasi')->table($p), data: [
                'tanggal_verifikasi' => '2026-12-03', 'status_verifikasi' => 'OK',
            ])
            ->assertHasNoFormErrors()
            ->assertCanNotSeeTableRecords([$p]);

        $this->assertSame($user->id, $p->fresh()->verifikasi_oleh);
    }

    public function test_input2_angka_gaya_indonesia_dan_konfirmasi_volume_besar(): void
    {
        $this->actingAs($this->buatUser(Peran::Input2));
        $p = Permohonan::factory()->ok()->create(['negara_id' => Negara::where('kode_iso2', 'US')->value('id')]);
        $pelabuhan = Pelabuhan::create(['label' => 'USSAV-SAVANNAH,US']);
        $aksi = TestAction::make('tahap_input2')->table($p);

        Livewire::test(AntrianInput2::class)
            ->callAction($aksi, data: [
                'pelabuhan_id' => $pelabuhan->id, 'produk' => 'Udang beku',
                'volume_netto_kg' => '600.000', 'nilai_rp' => '1.500.000.000,50',
            ])
            ->assertHasFormErrors(['konfirmasi_angka']);

        Livewire::test(AntrianInput2::class)
            ->callAction($aksi, data: [
                'pelabuhan_id' => $pelabuhan->id, 'produk' => 'Udang beku',
                'volume_netto_kg' => '13.940,50', 'nilai_rp' => '1.500.000.000,50',
            ])
            ->assertHasNoFormErrors();

        $p->refresh();
        $this->assertSame('13940.50', $p->volume_netto_kg);
        $this->assertSame('1500000000.50', $p->nilai_rp);
    }

    public function test_siap_cetak_udang_tanpa_cesium_ok_muncul_sebagai_error_di_form(): void
    {
        $this->actingAs($this->buatUser(Peran::Input3));
        $p = Permohonan::factory()->udang()->create();

        Livewire::test(LihatPermohonan::class, ['record' => $p->getRouteKey()])
            ->callAction('tahap_input3', data: ['status_cetak' => 'SIAP_CETAK'])
            ->assertHasFormErrors(['status_cetak']);

        $this->assertSame(StatusCetak::Belum, $p->fresh()->status_cetak);
    }

    public function test_tombol_tahap_hanya_untuk_peran_terkait(): void
    {
        $p = Permohonan::factory()->create();
        $this->actingAs($this->buatUser(Peran::Input2));

        Livewire::test(LihatPermohonan::class, ['record' => $p->getRouteKey()])
            ->assertActionHidden('tahap_verifikasi')
            ->assertActionVisible('tahap_input2')
            ->assertActionDisabled('tahap_input2'); // belum verifikasi OK
    }

    public function test_filter_periode_bawaan_bulan_ini(): void
    {
        $this->actingAs($this->buatUser(Peran::Admin));
        $bulanIni = Permohonan::factory()->create(['tanggal_permohonan' => today()]);
        $bulanLalu = Permohonan::factory()->create(['tanggal_permohonan' => today()->subMonthNoOverflow()->startOfMonth()]);

        Livewire::test(DaftarPermohonan::class)
            ->assertCanSeeTableRecords([$bulanIni])
            ->assertCanNotSeeTableRecords([$bulanLalu])
            ->filterTable('periode', today()->subMonthNoOverflow()->startOfMonth()->format('Y-m-d'))
            ->assertCanSeeTableRecords([$bulanLalu]);
    }

    public function test_master_yang_dipakai_permohonan_tidak_bisa_dihapus(): void
    {
        $this->actingAs($this->buatUser(Peran::Admin));
        $p = Permohonan::factory()->create();

        Livewire::test(KelolaUpi::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($p->upi))
            ->assertNotified('Tidak bisa dihapus');

        $this->assertTrue(Upi::whereKey($p->upi_id)->exists());
    }
}
