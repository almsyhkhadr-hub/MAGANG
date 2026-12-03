<?php

namespace Tests\Feature\Modul;

use App\Enums\JenisJadwal;
use App\Enums\Peran;
use App\Filament\Pages\Modul\HalamanJadwalHarian;
use App\Filament\Resources\Permohonan\Pages\BuatPermohonan;
use App\Models\JadwalHarian;
use App\Models\Pegawai;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Jadwal Verifikator & PPHC harian. */
class JadwalHarianTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_admin_menyimpan_jadwal_dan_slot_kosong_dirapatkan(): void
    {
        [$a, $b] = Pegawai::factory()->verifikator()->count(2)->create();
        $pphc = Pegawai::factory()->pphc()->create();
        $this->actingAs($this->buatUser(Peran::Admin));

        Livewire::test(HalamanJadwalHarian::class)
            ->fillForm(['tanggal' => '2026-12-04', 'verifikator' => [1 => $a->id, 2 => null, 3 => $b->id], 'pphc' => [1 => $pphc->id]])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([$a->id, $b->id], JadwalHarian::pegawaiPada('2026-12-04', JenisJadwal::Verifikator));
        $this->assertSame([$pphc->id], JadwalHarian::pegawaiPada('2026-12-04', JenisJadwal::Pphc));

        // Simpan ulang = ganti, bukan menambah.
        Livewire::test(HalamanJadwalHarian::class)
            ->fillForm(['tanggal' => '2026-12-04', 'verifikator' => [1 => $b->id], 'pphc' => []])
            ->call('save');
        $this->assertSame([$b->id], JadwalHarian::pegawaiPada('2026-12-04', JenisJadwal::Verifikator));
        $this->assertSame([], JadwalHarian::pegawaiPada('2026-12-04', JenisJadwal::Pphc));
    }

    public function test_nama_yang_sama_di_dua_slot_ditolak(): void
    {
        $a = Pegawai::factory()->verifikator()->create();
        $this->actingAs($this->buatUser(Peran::Admin));

        Livewire::test(HalamanJadwalHarian::class)
            ->fillForm(['tanggal' => '2026-12-04', 'verifikator' => [1 => $a->id, 2 => $a->id]])
            ->call('save')
            ->assertHasErrors(['data.verifikator.2']);

        $this->assertSame(0, JadwalHarian::count());
    }

    public function test_salin_dari_jadwal_terakhir(): void
    {
        $a = Pegawai::factory()->verifikator()->create();
        JadwalHarian::simpanTanggal('2026-12-01', ['verifikator' => [$a->id]]);
        $this->actingAs($this->buatUser(Peran::Admin));

        Livewire::test(HalamanJadwalHarian::class)
            ->fillForm(['tanggal' => '2026-12-04'])
            ->call('salinTerakhir')
            ->assertSchemaStateSet(['verifikator.1' => $a->id])
            ->call('save');

        $this->assertSame([$a->id], JadwalHarian::pegawaiPada('2026-12-04', JenisJadwal::Verifikator));
    }

    public function test_selain_admin_hanya_melihat(): void
    {
        $this->actingAs($this->buatUser(Peran::Front));

        $this->get('/jadwal-harian')->assertOk();
        Livewire::test(HalamanJadwalHarian::class)
            ->assertFormFieldDisabled('verifikator.1')
            ->call('save')
            ->assertForbidden();
    }

    public function test_verifikator_terjadwal_tampil_paling_atas_di_input1(): void
    {
        $terjadwal = Pegawai::factory()->verifikator()->create(['nama' => 'Zainal Terjadwal']);
        Pegawai::factory()->verifikator()->create(['nama' => 'Ahmad Biasa']);
        JadwalHarian::simpanTanggal(today(), ['verifikator' => [$terjadwal->id]]);
        $this->actingAs($this->buatUser(Peran::Front));

        Livewire::test(BuatPermohonan::class)
            ->assertFormFieldExists('verifikator_id', fn (Select $field): bool => array_slice(array_values($field->getOptions()), 0, 2)
                === ['Zainal Terjadwal · jadwal hari ini', 'Ahmad Biasa']);
    }
}
