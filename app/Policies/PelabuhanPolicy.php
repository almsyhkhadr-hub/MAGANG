<?php

namespace App\Policies;

use App\Enums\Izin;
use App\Models\User;

/** Petugas Input 2 boleh MENAMBAH pelabuhan baru; mengubah/menghapus tetap Admin. */
class PelabuhanPolicy extends MasterDataPolicy
{
    public function create(User $user): bool
    {
        return $user->can(Izin::PelabuhanTambah->value) || $this->bolehUbah($user);
    }
}
