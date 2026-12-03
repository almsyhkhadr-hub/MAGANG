<?php

namespace Database\Seeders;

use App\Models\Pengaturan;
use Illuminate\Database\Seeder;

/**
 * `php artisan db:seed` — mengisi data yang BUKAN data pribadi:
 * peran & izin, pengaturan bawaan, daftar negara, dan 1 akun admin dari .env.
 * Master data dari Excel (UPI, pegawai, dst.) diisi dengan `php artisan simbulan:import-master`.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            NegaraSeeder::class,
            AdminSeeder::class,
        ]);

        Pengaturan::isiBawaan();
    }
}
