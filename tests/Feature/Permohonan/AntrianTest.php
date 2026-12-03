<?php

namespace Tests\Feature\Permohonan;

use App\Enums\Peran;
use App\Enums\StatusCesium;
use App\Enums\StatusCetak;
use App\Enums\StatusHcDicetak;
use App\Enums\StatusVerifikasi;
use App\Enums\Tahap;
use App\Models\Pegawai;
use App\Models\Permohonan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Isi antrian "menunggu saya" per tahap (RENCANA.md §7). */
class AntrianTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function antrian(Tahap $tahap, bool $milikSaya = true, ?User $user = null): array
    {
        return Permohonan::query()->antrian($tahap, $user ?? $this->buatUser(Peran::Admin), $milikSaya)
            ->orderBy('id')->pluck('id')->all();
    }

    public function test_verifikator_melihat_yang_ditunjuk_ke_dia(): void
    {
        $saya = Pegawai::factory()->verifikator()->create();
        $user = $this->buatUser(Peran::Verifikator);
        $user->update(['pegawai_id' => $saya->id]);

        $punyaSaya = Permohonan::factory()->create(['verifikator_id' => $saya->id]);
        $orangLain = Permohonan::factory()->create();
        Permohonan::factory()->ok()->create(['verifikator_id' => $saya->id]); // sudah diverifikasi

        $this->assertSame([$punyaSaya->id], $this->antrian(Tahap::Verifikasi, true, $user->fresh()));
        $this->assertSame([$punyaSaya->id, $orangLain->id], $this->antrian(Tahap::Verifikasi, false, $user->fresh()));
    }

    public function test_antrian_tahap_lanjutan(): void
    {
        $belumVerif = Permohonan::factory()->create();
        $batal = Permohonan::factory()->create(['status_verifikasi' => StatusVerifikasi::Batal]);
        $ok = Permohonan::factory()->ok()->create();
        $udang = Permohonan::factory()->udang()->create();
        $siap = Permohonan::factory()->ok()->create(['status_cetak' => StatusCetak::SiapCetak, 'pelabuhan_id' => null]);
        $tercetak = Permohonan::factory()->ok()->create([
            'status_cetak' => StatusCetak::SiapCetak, 'status_hc_dicetak' => StatusHcDicetak::SudahTercetak, 'nomor_seri_hc' => '260000001',
        ]);

        $this->assertSame([$udang->id], $this->antrian(Tahap::Scanning));
        $this->assertSame([$ok->id, $udang->id, $siap->id, $tercetak->id], $this->antrian(Tahap::Input2));
        $this->assertSame([$ok->id, $udang->id], $this->antrian(Tahap::Input3));
        $this->assertSame([$siap->id], $this->antrian(Tahap::Input5));
        $this->assertSame([$siap->id], $this->antrian(Tahap::Cetak));
        $this->assertSame([$tercetak->id], $this->antrian(Tahap::Pnbp));
        $this->assertSame([$tercetak->id], $this->antrian(Tahap::Penyerahan));
        $this->assertSame([$tercetak->id], $this->antrian(Tahap::Arsip));

        // Permohonan batal / belum verifikasi tidak masuk antrian lanjutan mana pun.
        foreach ([Tahap::Scanning, Tahap::Input2, Tahap::Input3, Tahap::Input5, Tahap::Cetak, Tahap::Arsip] as $tahap) {
            $this->assertNotContains($batal->id, $this->antrian($tahap));
            $this->assertNotContains($belumVerif->id, $this->antrian($tahap));
        }

        // Setelah scanning OK, keluar dari antrian scanning.
        $udang->update(['status_cek_cesium' => StatusCesium::Ok]);
        $this->assertSame([], $this->antrian(Tahap::Scanning));
    }
}
