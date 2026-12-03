<?php

namespace App\Policies;

use App\Enums\Izin;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

/** Log aktivitas global hanya bisa dilihat, tidak bisa diubah atau dihapus siapa pun. */
class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Izin::LogAktivitasLihat->value);
    }

    public function view(User $user, Activity $activity): bool
    {
        return $user->can(Izin::LogAktivitasLihat->value);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Activity $activity): bool
    {
        return false;
    }

    public function delete(User $user, Activity $activity): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
