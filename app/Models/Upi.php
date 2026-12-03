<?php

namespace App\Models;

use App\Models\Concerns\CatatRiwayat;
use App\Support\Teks;
use Illuminate\Database\Eloquent\Model;

/** Unit Pengolahan Ikan (perusahaan pemohon). */
class Upi extends Model
{
    use CatatRiwayat;

    protected $table = 'upi';

    protected $fillable = ['nama', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (Upi $upi): void {
            $upi->nama = Teks::rapikan($upi->nama);
            $upi->nama_kunci = Teks::kunci($upi->nama);
        });
    }
}
