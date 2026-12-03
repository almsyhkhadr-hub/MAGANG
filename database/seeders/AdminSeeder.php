<?php

namespace Database\Seeders;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

/**
 * Membuat SATU akun admin awal dari .env (ADMIN_EMAIL, ADMIN_PASSWORD).
 * Jika akun sudah ada, password tidak diubah (aman dijalankan ulang).
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $cfg = config('simbulan.admin');

        if (blank($cfg['email'])) {
            $this->command?->warn('ADMIN_EMAIL kosong di .env: akun admin tidak dibuat.');

            return;
        }

        $user = User::query()->where('email', $cfg['email'])->first();

        if ($user === null) {
            $validator = Validator::make(
                ['password' => $cfg['password']],
                ['password' => ['required', Password::defaults()]],
            );

            if ($validator->fails()) {
                throw new RuntimeException('ADMIN_PASSWORD di .env tidak cukup kuat: '.$validator->errors()->first('password'));
            }

            $user = User::query()->create([
                'name' => $cfg['name'],
                'email' => $cfg['email'],
                'password' => $cfg['password'],
                'aktif' => true,
            ]);
            $this->command?->info("Akun admin {$user->email} dibuat.");
        }

        $user->assignRole(Peran::Admin->value);
    }
}
