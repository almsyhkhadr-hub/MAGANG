<?php

namespace Database\Factories;

use App\Models\Pegawai;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Pegawai> */
class PegawaiFactory extends Factory
{
    protected $model = Pegawai::class;

    public function definition(): array
    {
        return ['nama' => fake()->unique()->name(), 'aktif' => true, 'is_petugas' => true];
    }

    public function verifikator(): static
    {
        return $this->state(['is_verifikator' => true]);
    }

    public function pphc(): static
    {
        return $this->state(['is_pphc' => true]);
    }
}
