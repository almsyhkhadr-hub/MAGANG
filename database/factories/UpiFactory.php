<?php

namespace Database\Factories;

use App\Models\Upi;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Upi> */
class UpiFactory extends Factory
{
    protected $model = Upi::class;

    public function definition(): array
    {
        return ['nama' => 'PT '.fake()->unique()->company(), 'aktif' => true];
    }
}
