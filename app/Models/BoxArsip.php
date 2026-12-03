<?php

namespace App\Models;

use App\Models\Concerns\CatatRiwayat;
use App\Models\Concerns\CekPemakaian;
use Illuminate\Database\Eloquent\Model;

/** Nomor box arsip, ditulis "tahun.nomor", mis. "2026.1". */
class BoxArsip extends Model
{
    use CatatRiwayat, CekPemakaian;

    protected $table = 'box_arsip';

    protected $fillable = ['tahun', 'nomor', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'tahun' => 'integer', 'nomor' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (BoxArsip $box): void {
            $box->label = "{$box->tahun}.{$box->nomor}";
        });
    }

    /**
     * Urai "2026.10" menjadi ['tahun' => 2026, 'nomor' => 10].
     *
     * @return array{tahun: int, nomor: int}|null
     */
    public static function uraiLabel(?string $teks): ?array
    {
        if ($teks === null || ! preg_match('/^\s*(\d{4})\.(\d{1,4})\s*$/', $teks, $m)) {
            return null;
        }

        return ['tahun' => (int) $m[1], 'nomor' => (int) $m[2]];
    }

    protected function pemakaian(): array
    {
        return [
            'permohonan' => fn () => Permohonan::withTrashed()->where('box_arsip_id', $this->id),
        ];
    }
}
