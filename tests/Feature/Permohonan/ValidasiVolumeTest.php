<?php

namespace Tests\Feature\Permohonan;

use App\Enums\Peran;
use App\Filament\Pages\Antrian\AntrianInput2;
use App\Filament\Resources\Permohonan\Schemas\FormTahap;
use App\Models\Negara;
use App\Models\Pelabuhan;
use App\Models\Pengaturan;
use App\Models\Permohonan;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Volume & nilai Rp (Input 2) wajib angka. Di Excel banyak yang diketik teks seperti
 * "13.940,00 Kg"; di web ditolak dengan pesan yang jelas. Angka tidak wajar harus dikonfirmasi.
 */
class ValidasiVolumeTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private Permohonan $permohonan;

    private Pelabuhan $pelabuhan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->buatUser(Peran::Input2));
        $this->permohonan = Permohonan::factory()->ok()->create(['negara_id' => Negara::where('kode_iso2', 'US')->value('id')]);
        $this->pelabuhan = Pelabuhan::create(['label' => 'USSAV-SAVANNAH,US']);
    }

    private function isi(string $volume, string $nilai, array $tambahan = []): Testable
    {
        return Livewire::test(AntrianInput2::class)->callAction(
            TestAction::make('tahap_input2')->table($this->permohonan),
            data: ['pelabuhan_id' => $this->pelabuhan->id, 'produk' => 'Udang beku', 'volume_netto_kg' => $volume, 'nilai_rp' => $nilai] + $tambahan,
        );
    }

    public static function volumeSalah(): array
    {
        return [
            'teks dengan satuan seperti di Excel' => ['13.940,00 Kg'],
            'satuan KGS' => ['25000 KGS'],
            'koma ganda' => ['2624,,00'],
            'titik ribuan salah' => ['4.838.40'],
            'nol' => ['0'],
            'negatif' => ['-5'],
            'lebih dari 2 desimal' => ['13,945'],
            'terlalu besar' => ['10.000.000.000.000'],
        ];
    }

    #[DataProvider('volumeSalah')]
    public function test_volume_bukan_angka_wajar_ditolak(string $volume): void
    {
        $this->isi($volume, '1.500.000.000')->assertHasFormErrors(['volume_netto_kg']);

        $this->assertNull($this->permohonan->fresh()->volume_netto_kg);
    }

    public function test_nilai_rp_dengan_teks_ditolak(): void
    {
        $this->isi('13.940,50', 'Rp 1.500.000')->assertHasFormErrors(['nilai_rp']);
    }

    public function test_volume_sama_dengan_nilai_rp_harus_dikonfirmasi(): void
    {
        $this->isi('13.940,50', '13.940,50')->assertHasFormErrors(['konfirmasi_angka']);
        $this->assertNull($this->permohonan->fresh()->volume_netto_kg);

        $this->isi('13.940,50', '13.940,50', ['konfirmasi_angka' => true])->assertHasNoFormErrors();
        $this->assertSame('13940.50', $this->permohonan->fresh()->volume_netto_kg);
    }

    public function test_volume_besar_bisa_disimpan_setelah_dikonfirmasi(): void
    {
        $this->isi('600.000', '1.500.000.000', ['konfirmasi_angka' => true])->assertHasNoFormErrors();

        $this->assertSame('600000.00', $this->permohonan->fresh()->volume_netto_kg);
    }

    public function test_ambang_volume_mengikuti_pengaturan(): void
    {
        $this->assertNull(FormTahap::alasanKonfirmasi('500.000', '1.000.000'), 'tepat di ambang belum diperingatkan');
        $this->assertStringContainsString('lebih dari 500.000 kg', FormTahap::alasanKonfirmasi('500.000,01', '1.000.000'));
        $this->assertStringContainsString('tertukar', FormTahap::alasanKonfirmasi('2.500', '2500'));
        $this->assertNull(FormTahap::alasanKonfirmasi('2.500', '45.000.000'));
        $this->assertNull(FormTahap::alasanKonfirmasi('bukan angka', '1'), 'salah ketik ditangani aturan wajib angka');

        Pengaturan::simpan('ambang_volume_kg', '100000');
        $this->assertStringContainsString('lebih dari 100.000 kg', FormTahap::alasanKonfirmasi('150.000', '1.000.000'));
        $this->isi('150.000', '1.500.000.000')->assertHasFormErrors(['konfirmasi_angka']);
    }
}
