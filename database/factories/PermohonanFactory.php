<?php

namespace Database\Factories;

use App\Enums\StatusCetak;
use App\Enums\StatusHcDicetak;
use App\Enums\StatusVerifikasi;
use App\Models\Lhu;
use App\Models\Negara;
use App\Models\Pegawai;
use App\Models\Permohonan;
use App\Models\Upi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Data permohonan PALSU untuk test. Dibuat langsung lewat model (tanpa SimpanTahap),
 * jadi kolom petugas kosong; kolom turunan tetap dihitung oleh event `saving`.
 *
 * @extends Factory<Permohonan>
 */
class PermohonanFactory extends Factory
{
    protected $model = Permohonan::class;

    public function definition(): array
    {
        return [
            'tanggal_permohonan' => today(),
            'nomor_aju' => (string) fake()->unique()->numberBetween(1, 99999),
            'upi_id' => Upi::factory(),
            'negara_id' => fn () => Negara::query()->where('kode_iso2', 'JP')->value('id')
                ?? Negara::query()->create(['kode_iso2' => 'JP', 'nama' => 'Japan'])->getKey(),
            'tanggal_keberangkatan' => today()->addDays(3),
            'verifikator_id' => Pegawai::factory()->verifikator(),
        ];
    }

    public function ok(): static
    {
        return $this->state(['status_verifikasi' => StatusVerifikasi::Ok, 'tanggal_verifikasi' => today()]);
    }

    /** SMKHP sudah tercetak (PNBP otomatis "Belum Terbayar" kecuali diisi lain). */
    public function tercetak(string $tanggalTerbit): static
    {
        return $this->ok()->state(fn () => [
            'status_cetak' => StatusCetak::SiapCetak,
            'status_hc_dicetak' => StatusHcDicetak::SudahTercetak,
            'tanggal_terbit_smkhp' => $tanggalTerbit,
            'tanggal_cetak_smkhp' => $tanggalTerbit,
            'nomor_seri_hc' => fake()->unique()->numerify('#########'),
        ]);
    }

    /** Udang ke USA dengan LHU (cek Cesium otomatis "Belum Dicek"). */
    public function udang(): static
    {
        return $this->ok()->state(fn () => [
            'terkait_udang_usa' => true,
            'lhu_id' => Lhu::factory(),
            'nomor_po' => 'PO-'.fake()->unique()->numerify('######'),
        ]);
    }
}
