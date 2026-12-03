<?php

namespace App\Models;

use App\Models\Concerns\CatatRiwayat;
use App\Models\Concerns\CekPemakaian;
use App\Support\Teks;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Negara extends Model
{
    use CatatRiwayat, CekPemakaian;

    protected $table = 'negara';

    protected $fillable = ['kode_iso2', 'nama', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (Negara $negara): void {
            $negara->kode_iso2 = strtoupper((string) Teks::rapikan($negara->kode_iso2));
            $negara->nama = Teks::rapikan($negara->nama);
        });
    }

    public function pelabuhan(): HasMany
    {
        return $this->hasMany(Pelabuhan::class);
    }

    protected function pemakaian(): array
    {
        return [
            'permohonan' => fn () => Permohonan::withTrashed()->where('negara_id', $this->id),
            'master pelabuhan' => fn () => $this->pelabuhan(),
        ];
    }
}
