<?php

namespace Tests;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Buat user aktif dengan peran tertentu (peran & izin harus sudah di-seed). */
    protected function buatUser(Peran ...$peran): User
    {
        $user = User::factory()->create(['aktif' => true]);
        $user->assignRole(array_map(fn (Peran $p) => $p->value, $peran));

        return $user;
    }
}
