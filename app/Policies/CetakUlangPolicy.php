<?php

namespace App\Policies;

use App\Enums\Tahap;
use App\Models\CetakUlang;
use App\Models\User;
use App\Services\Permohonan\AturanTahap;

/** Cetak ulang termasuk tahap Input 5 (Blanko). */
class CetakUlangPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, CetakUlang $cetakUlang): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can(Tahap::Input5->izin()->value);
    }

    public function update(User $user, CetakUlang $cetakUlang): bool
    {
        return AturanTahap::boleh($user, $cetakUlang->permohonan, Tahap::Input5);
    }

    public function delete(User $user, CetakUlang $cetakUlang): bool
    {
        return AturanTahap::boleh($user, $cetakUlang->permohonan, Tahap::Input5);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
