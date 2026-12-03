<?php

namespace App\Policies;

use App\Enums\Izin;
use App\Models\Permohonan;
use App\Models\User;

/**
 * Policy = aturan "siapa boleh apa" untuk satu model. Filament memanggilnya otomatis
 * (menyembunyikan tombol dan menolak akses URL). Hak mengisi tiap tahap dicek di
 * App\Services\Permohonan\AturanTahap karena bergantung pada isi permohonannya.
 */
class PermohonanPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Permohonan $permohonan): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can(Izin::PermohonanBuat->value);
    }

    /** Tidak ada halaman "ubah semua kolom": perubahan selalu lewat form per tahap. */
    public function update(User $user, Permohonan $permohonan): bool
    {
        return false;
    }

    public function delete(User $user, Permohonan $permohonan): bool
    {
        return $user->can(Izin::PermohonanHapus->value);
    }

    public function restore(User $user, Permohonan $permohonan): bool
    {
        return $user->can(Izin::PermohonanHapus->value);
    }

    public function forceDelete(User $user, Permohonan $permohonan): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}
