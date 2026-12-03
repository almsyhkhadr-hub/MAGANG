<?php

namespace App\Models;

use App\Support\Teks;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Kode sampel LHU. Satu LHU bisa berisi beberapa kode sampel. */
class LhuSampel extends Model
{
    protected $table = 'lhu_sampel';

    protected $fillable = ['lhu_id', 'kode_sampel'];

    protected static function booted(): void
    {
        static::saving(function (LhuSampel $sampel): void {
            $sampel->kode_sampel = Teks::rapikan($sampel->kode_sampel);
        });
    }

    public function lhu(): BelongsTo
    {
        return $this->belongsTo(Lhu::class);
    }
}
