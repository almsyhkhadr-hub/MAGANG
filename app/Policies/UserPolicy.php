<?php

namespace App\Policies;

use App\Enums\Izin;
use App\Models\User;

/** Hanya Admin (izin pengguna.kelola) yang boleh melihat dan mengelola akun. */
class UserPolicy
{
    private function boleh(User $user): bool
    {
        return $user->can(Izin::PenggunaKelola->value);
    }

    public function viewAny(User $user): bool
    {
        return $this->boleh($user);
    }

    public function view(User $user, User $record): bool
    {
        return $this->boleh($user);
    }

    public function create(User $user): bool
    {
        return $this->boleh($user);
    }

    public function update(User $user, User $record): bool
    {
        return $this->boleh($user);
    }

    /** Admin tidak bisa menghapus akunnya sendiri (supaya tidak terkunci di luar). */
    public function delete(User $user, User $record): bool
    {
        return $this->boleh($user) && $user->isNot($record);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
