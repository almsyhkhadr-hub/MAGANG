<?php

namespace App\Models;

use App\Models\Concerns\CatatRiwayat;
use App\Models\Concerns\CekPemakaian;
use App\Support\Teks;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Lembaga penerbit LHU/Suket Cesium-137 (BRIN, BAPETEN, ALYPZ, BUSPM). */
class LabLhu extends Model
{
    use CatatRiwayat, CekPemakaian, HasFactory;

    protected $table = 'lab_lhu';

    protected $fillable = ['nama', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (LabLhu $lab): void {
            $lab->nama = mb_strtoupper((string) Teks::rapikan($lab->nama));
        });
    }

    protected function pemakaian(): array
    {
        return [
            'register LHU' => fn () => Lhu::query()->where('lab_lhu_id', $this->id),
        ];
    }
}
