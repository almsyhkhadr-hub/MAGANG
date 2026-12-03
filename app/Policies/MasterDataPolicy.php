<?php

namespace App\Policies;

use App\Enums\Izin;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Policy = aturan "siapa boleh apa" untuk satu model. Laravel menemukannya otomatis
 * dari nama kelas (Upi → UpiPolicy), dan Filament memakainya untuk menampilkan/
 * menyembunyikan tombol Tambah, Ubah, Hapus.
 *
 * Master data: semua pengguna panel boleh melihat; hanya pemegang izin master.kelola
 * (Admin) yang boleh mengubah.
 */
abstract class MasterDataPolicy
{
    protected function bolehUbah(User $user): bool
    {
        return $user->can(Izin::MasterKelola->value);
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Model $record): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $this->bolehUbah($user);
    }

    public function update(User $user, Model $record): bool
    {
        return $this->bolehUbah($user);
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->bolehUbah($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->bolehUbah($user);
    }

    public function reorder(User $user): bool
    {
        return $this->bolehUbah($user);
    }
}
