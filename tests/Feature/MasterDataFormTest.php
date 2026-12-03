<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Filament\Resources\MasterData\KodeBlanko\Pages\KelolaKodeBlanko;
use App\Filament\Resources\MasterData\Pelabuhan\Pages\KelolaPelabuhan;
use App\Filament\Resources\MasterData\Upi\Pages\KelolaUpi;
use App\Models\KodeBlanko;
use App\Models\Pelabuhan;
use App\Models\Upi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Form tambah master data lewat halaman Filament (modal "Buat"). */
class MasterDataFormTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_input2_menambah_pelabuhan_dengan_format_smkhp(): void
    {
        $this->actingAs($this->buatUser(Peran::Input2));

        Livewire::test(KelolaPelabuhan::class)
            ->callAction('create', data: ['label' => ' ussav -  savannah,us ', 'aktif' => true])
            ->assertHasNoFormErrors();

        $p = Pelabuhan::where('kode', 'USSAV')->firstOrFail();
        $this->assertSame('USSAV-SAVANNAH,US', $p->label);
        $this->assertSame('US', $p->negara->kode_iso2);
    }

    public function test_pelabuhan_ditolak_jika_format_salah_kode_dobel_atau_negara_tidak_dikenal(): void
    {
        $this->actingAs($this->buatUser(Peran::Admin));
        Pelabuhan::create(['label' => 'USSAV-SAVANNAH,US']);

        foreach (['SAVANNAH,GA,USA', 'ussav-Savannah', 'ZZABC-ANTAH'] as $label) {
            Livewire::test(KelolaPelabuhan::class)
                ->callAction('create', data: ['label' => $label])
                ->assertHasFormErrors(['label']);
        }

        $this->assertSame(1, Pelabuhan::count());
    }

    public function test_upi_dobel_ditolak_walau_beda_spasi_dan_huruf(): void
    {
        $this->actingAs($this->buatUser(Peran::Admin));
        Upi::create(['nama' => 'PT Contoh Satu']);

        Livewire::test(KelolaUpi::class)
            ->callAction('create', data: ['nama' => '  pt  CONTOH satu '])
            ->assertHasFormErrors(['nama']);

        $this->assertSame(1, Upi::count());
    }

    public function test_kode_blanko_baru_ditaruh_di_urutan_terakhir(): void
    {
        $this->actingAs($this->buatUser(Peran::Admin));
        KodeBlanko::create(['kode' => 'F', 'keterangan' => 'USA', 'urutan' => 5]);

        Livewire::test(KelolaKodeBlanko::class)
            ->callAction('create', data: ['kode' => 'XA', 'keterangan' => 'Jerman'])
            ->assertHasNoFormErrors();

        $this->assertSame(6, KodeBlanko::where('kode', 'XA')->value('urutan'));
    }
}
