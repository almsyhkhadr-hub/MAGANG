<?php

namespace App\Policies;

use App\Enums\Izin;
use App\Models\Lhu;
use App\Models\User;

/** Register LHU: semua boleh melihat; tambah/ubah/hapus hanya Pengelola LHU & Admin. */
class LhuPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Lhu $lhu): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can(Izin::LhuKelola->value);
    }

    public function update(User $user, Lhu $lhu): bool
    {
        return $user->can(Izin::LhuKelola->value);
    }

    public function delete(User $user, Lhu $lhu): bool
    {
        return $user->can(Izin::LhuKelola->value);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, Lhu $lhu): bool
    {
        return false;
    }

    public function forceDelete(User $user, Lhu $lhu): bool
    {
        return false;
    }
}
