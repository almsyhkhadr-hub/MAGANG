<?php

namespace App\Services\SeriUk;

use App\Enums\Izin;
use App\Enums\StatusSeriUk;
use App\Enums\StatusVerifikasi;
use App\Models\Pengaturan;
use App\Models\Permohonan;
use App\Models\SeriUk;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya pintu untuk membuat/mengubah nomor seri UK.
 *
 * Kenapa pakai transaksi + lockForUpdate: kalau dua petugas menekan "Ambil nomor" di detik yang
 * sama, keduanya bisa membaca nomor terakhir yang sama lalu membuat nomor kembar. Dengan
 * `SELECT ... FOR UPDATE`, petugas kedua menunggu sampai transaksi pertama selesai.
 * Unique index (tahun, nomor_urut) tetap jadi penjaga terakhir; bila bentrok, dicoba ulang.
 */
class PenomoranSeriUk
{
    public static function alasanTidakBisaAmbil(Permohonan $permohonan): ?string
    {
        return match (true) {
            $permohonan->trashed() => 'Permohonan sudah dihapus.',
            ! $permohonan->keInggris() => 'Seri UK hanya untuk permohonan tujuan United Kingdom.',
            $permohonan->status_verifikasi !== StatusVerifikasi::Ok => 'Status verifikasi permohonan belum OK.',
            ($aktif = $permohonan->seriUkAktif()) !== null => "Permohonan ini sudah punya nomor {$aktif->nomor_seri}.",
            default => null,
        };
    }

    public function ambil(Permohonan $permohonan, User $user): SeriUk
    {
        $this->pastikanBoleh($user);

        for ($coba = 1; ; $coba++) {
            try {
                return DB::transaction(function () use ($permohonan, $user): SeriUk {
                    // Kunci baris permohonan: permohonan yang sama tidak bisa dapat dua nomor sekaligus.
                    $permohonan = Permohonan::withTrashed()->with('negara')->lockForUpdate()->findOrFail($permohonan->getKey());
                    if ($alasan = self::alasanTidakBisaAmbil($permohonan)) {
                        throw ValidationException::withMessages(['permohonan_id' => $alasan]);
                    }

                    $tahun = today()->year; // urutan mulai 0001 lagi tiap tahun (keputusan 15)
                    $urut = (int) SeriUk::query()->where('tahun', $tahun)->lockForUpdate()->max('nomor_urut') + 1;

                    return SeriUk::query()->create([
                        'permohonan_id' => $permohonan->getKey(),
                        'tahun' => $tahun,
                        'nomor_urut' => $urut,
                        'nomor_seri' => SeriUk::susunNomor($tahun, (string) Pengaturan::nilai('kode_seri_uk'), $urut),
                        'status' => StatusSeriUk::Draft,
                        'dibuat_oleh' => $user->getKey(),
                    ]);
                });
            } catch (UniqueConstraintViolationException $e) {
                if ($coba >= 3) {
                    throw $e;
                }
            }
        }
    }

    public function finalkan(SeriUk $seri, User $user): void
    {
        $this->pastikanBoleh($user);
        $this->pastikanDraft($seri);

        $seri->update(['status' => StatusSeriUk::Final]);
    }

    /** Nomor draft yang dibatalkan hangus: tetap tercatat, tidak dipakai ulang (keputusan 16). */
    public function batalkan(SeriUk $seri, User $user, string $alasan): void
    {
        $this->pastikanBoleh($user);
        $this->pastikanDraft($seri);

        $seri->update(['status' => StatusSeriUk::Batal, 'keterangan' => trim($alasan)]);
    }

    private function pastikanBoleh(User $user): void
    {
        if (! $user->can(Izin::SeriUkKelola->value)) {
            throw new AuthorizationException('Anda tidak berhak mengelola nomor seri UK.');
        }
    }

    private function pastikanDraft(SeriUk $seri): void
    {
        if ($seri->status !== StatusSeriUk::Draft) {
            throw ValidationException::withMessages([
                'status' => "Nomor {$seri->nomor_seri} sudah berstatus {$seri->status->getLabel()}; hanya nomor draft yang bisa diubah.",
            ]);
        }
    }
}
