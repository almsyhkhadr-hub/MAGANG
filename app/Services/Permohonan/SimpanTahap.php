<?php

namespace App\Services\Permohonan;

use App\Enums\Izin;
use App\Enums\Tahap;
use App\Models\Pegawai;
use App\Models\Permohonan;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya jalan untuk menyimpan isian tahap. Mengurus:
 * hak akses, aturan bisnis, kolom petugas & waktu (otomatis dari user login), dan riwayat.
 */
class SimpanTahap
{
    /** Input 1: membuat permohonan baru. */
    public function buat(array $data, User $user): Permohonan
    {
        if (! $user->can(Izin::PermohonanBuat->value)) {
            throw new AuthorizationException('Anda tidak punya akses untuk membuat permohonan.');
        }

        $p = new Permohonan;
        $p->tahapDisimpan = Tahap::Input1;

        return DB::transaction(function () use ($p, $data, $user): Permohonan {
            $p->fill(Arr::only($data, Tahap::Input1->kolom()));
            $this->pastikanSah($p);
            $p->forceFill([Tahap::Input1->kolomOleh() => $user->getKey(), Tahap::Input1->kolomPada() => now()]);
            $p->save();

            return $p;
        });
    }

    /**
     * Simpan isian satu tahap. Kolom di luar tahap itu diabaikan.
     *
     * @throws AuthorizationException jika user tidak boleh mengisi tahap ini
     * @throws ValidationException jika melanggar aturan bisnis
     */
    public function simpan(Permohonan $p, Tahap $tahap, array $data, User $user): Permohonan
    {
        if ($alasan = AturanTahap::alasanDitolak($user, $p, $tahap)) {
            throw new AuthorizationException($alasan);
        }

        return DB::transaction(function () use ($p, $tahap, $data, $user): Permohonan {
            $p->fill(Arr::only($data, $tahap->kolom()));
            $this->pastikanSah($p);

            $petugasBerubah = $tahap === Tahap::Scanning
                && $this->simpanPetugasScanning($p, (array) ($data['petugas_scanning'] ?? []), $user);

            if ($p->isDirty() || $petugasBerubah) {
                $p->tahapDisimpan = $tahap;
                $p->forceFill([$tahap->kolomOleh() => $user->getKey(), $tahap->kolomPada() => now()]);
                $p->save();
            }

            return $p;
        });
    }

    private function pastikanSah(Permohonan $p): void
    {
        if ($galat = AturanTahap::periksa($p)) {
            throw ValidationException::withMessages($galat);
        }
    }

    /** Petugas scanning bisa lebih dari satu orang (tabel pivot). Mengembalikan true jika berubah. */
    private function simpanPetugasScanning(Permohonan $p, array $pegawaiIds, User $user): bool
    {
        $baru = collect($pegawaiIds)->map(fn ($id) => (int) $id)->filter()->unique()->sort()->values()->all();
        $lama = $p->petugasScanning()->pluck('pegawai.id')->map(fn ($id) => (int) $id)->sort()->values()->all();

        if ($baru === $lama) {
            return false;
        }

        $p->petugasScanning()->sync($baru);
        $p->unsetRelation('petugasScanning');

        // Perubahan tabel pivot tidak tercatat otomatis, jadi dicatat manual ke riwayat.
        $nama = fn (array $ids) => Pegawai::query()->whereKey($ids)->orderBy('nama')->pluck('nama')->implode(', ') ?: null;
        activity('permohonan')
            ->performedOn($p)
            ->causedBy($user)
            ->event('updated')
            ->withProperties(['old' => ['petugas_scanning' => $nama($lama)], 'attributes' => ['petugas_scanning' => $nama($baru)]])
            ->log(Tahap::Scanning->label());

        return true;
    }
}
