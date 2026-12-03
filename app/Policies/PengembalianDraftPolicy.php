<?php

namespace App\Policies;

use App\Enums\Izin;
use App\Models\PengembalianDraft;
use App\Models\User;

/** Pengembalian draft: semua boleh melihat; diisi Front, Input 3, dan Admin. */
class PengembalianDraftPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, PengembalianDraft $pengembalianDraft): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can(Izin::PengembalianDraftKelola->value);
    }

    public function update(User $user, PengembalianDraft $pengembalianDraft): bool
    {
        return $user->can(Izin::PengembalianDraftKelola->value);
    }

    public function delete(User $user, PengembalianDraft $pengembalianDraft): bool
    {
        return $user->can(Izin::PengembalianDraftKelola->value);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, PengembalianDraft $pengembalianDraft): bool
    {
        return false;
    }

    public function forceDelete(User $user, PengembalianDraft $pengembalianDraft): bool
    {
        return false;
    }
}
