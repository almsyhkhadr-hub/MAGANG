<?php

namespace App\Policies;

use App\Enums\Izin;
use App\Enums\StatusSeriUk;
use App\Models\SeriUk;
use App\Models\User;

/**
 * Seri UK: semua boleh melihat. Nomor dibuat lewat PenomoranSeriUk dan tidak pernah dihapus;
 * "update" di sini berarti finalkan/batalkan, hanya untuk nomor yang masih draft.
 */
class SeriUkPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, SeriUk $seriUk): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can(Izin::SeriUkKelola->value);
    }

    public function update(User $user, SeriUk $seriUk): bool
    {
        return $user->can(Izin::SeriUkKelola->value) && $seriUk->status === StatusSeriUk::Draft;
    }

    public function delete(User $user, SeriUk $seriUk): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, SeriUk $seriUk): bool
    {
        return false;
    }

    public function forceDelete(User $user, SeriUk $seriUk): bool
    {
        return false;
    }
}
