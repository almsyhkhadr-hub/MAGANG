<?php

namespace Database\Factories;

use App\Models\LabLhu;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LabLhu> */
class LabLhuFactory extends Factory
{
    protected $model = LabLhu::class;

    public function definition(): array
    {
        return ['nama' => 'LAB '.strtoupper(fake()->unique()->lexify('????')), 'aktif' => true];
    }
}
