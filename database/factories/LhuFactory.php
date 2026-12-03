<?php

namespace Database\Factories;

use App\Models\LabLhu;
use App\Models\Lhu;
use App\Models\Upi;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Lhu> */
class LhuFactory extends Factory
{
    protected $model = Lhu::class;

    public function definition(): array
    {
        return [
            'nomor_lhu' => 'LHU-'.fake()->unique()->numerify('####').'/2026',
            'lab_lhu_id' => LabLhu::factory(),
            'upi_id' => Upi::factory(),
            'tanggal_terbit' => today(),
        ];
    }
}
