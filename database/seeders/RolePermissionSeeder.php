<?php

namespace Database\Seeders;

use App\Enums\Izin;
use App\Enums\Peran;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Menyalin daftar peran & izin dari enum Peran/Izin ke tabel spatie.
 * Aman dijalankan berulang (findOrCreate + syncPermissions).
 */
class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Izin::cases() as $izin) {
            Permission::findOrCreate($izin->value, 'web');
        }

        foreach (Peran::cases() as $peran) {
            Role::findOrCreate($peran->value, 'web')
                ->syncPermissions(array_map(fn (Izin $i) => $i->value, $peran->izin()));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
