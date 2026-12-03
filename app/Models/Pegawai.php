<?php

namespace App\Models;

use App\Models\Concerns\CatatRiwayat;
use App\Models\Concerns\CekPemakaian;
use App\Support\Teks;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pegawai extends Model
{
    use CatatRiwayat, CekPemakaian, HasFactory;

    // Laravel menebak nama tabel dalam bahasa Inggris ("pegawais"), jadi ditulis eksplisit.
    protected $table = 'pegawai';

    protected $fillable = [
        'nama', 'nip', 'golongan', 'pangkat', 'jabatan',
        'is_verifikator', 'is_pphc', 'is_petugas', 'aktif',
    ];

    protected function casts(): array
    {
        return [
            'is_verifikator' => 'boolean',
            'is_pphc' => 'boolean',
            'is_petugas' => 'boolean',
            'aktif' => 'boolean',
        ];
    }

    /**
     * Event "saving" dijalankan Eloquent tepat sebelum INSERT/UPDATE:
     * tempat yang pas untuk merapikan data supaya tidak ada variasi tulisan.
     */
    protected static function booted(): void
    {
        static::saving(function (Pegawai $pegawai): void {
            $pegawai->nama = Teks::rapikan($pegawai->nama);
            $pegawai->nama_kunci = Teks::kunci($pegawai->nama);
            $pegawai->nip = Teks::rapikan($pegawai->nip);
        });
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /** Pemakaian: Pegawai::query()->verifikator()->get() */
    public function scopeVerifikator(Builder $query): void
    {
        $query->where('is_verifikator', true);
    }

    public function scopePphc(Builder $query): void
    {
        $query->where('is_pphc', true);
    }

    public function scopeAktif(Builder $query): void
    {
        $query->where('aktif', true);
    }

    /** Ringkasan fungsi untuk ditampilkan di tabel, mis. "Verifikator, PPHC". */
    public function getFungsiAttribute(): string
    {
        return collect([
            $this->is_verifikator ? 'Verifikator' : null,
            $this->is_pphc ? 'PPHC' : null,
            $this->is_petugas ? 'Petugas' : null,
        ])->filter()->implode(', ');
    }

    protected function pemakaian(): array
    {
        return [
            'permohonan' => fn () => Permohonan::withTrashed()->where(fn ($q) => $q
                ->where('verifikator_id', $this->id)->orWhere('pphc_id', $this->id)->orWhere('penandatangan_coa_id', $this->id)),
            'petugas scanning' => fn () => Permohonan::withTrashed()->whereHas('petugasScanning', fn ($q) => $q->whereKey($this->id)),
            'akun pengguna' => fn () => $this->user(),
            'jadwal harian' => fn () => JadwalHarian::query()->where('pegawai_id', $this->id),
        ];
    }
}
