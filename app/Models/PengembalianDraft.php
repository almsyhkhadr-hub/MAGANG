<?php

namespace App\Models;

use App\Models\Concerns\CatatRiwayat;
use App\Support\Teks;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pengembalian draft SMKHP (pengganti sheet "Pengembalian Draft"). */
class PengembalianDraft extends Model
{
    use CatatRiwayat;

    protected $table = 'pengembalian_draft';

    protected $fillable = ['permohonan_id', 'tanggal_pengembalian', 'nomor_seri_blanko', 'perubahan_data', 'keterangan', 'dibuat_oleh'];

    protected function casts(): array
    {
        return ['tanggal_pengembalian' => 'date'];
    }

    protected static function booted(): void
    {
        static::saving(function (PengembalianDraft $draft): void {
            $draft->nomor_seri_blanko = Teks::rapikan($draft->nomor_seri_blanko);
            $draft->perubahan_data = Teks::rapikan($draft->perubahan_data);
        });
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class)->withTrashed();
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
