<?php

namespace App\Models;

use App\Models\Concerns\CatatRiwayat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** HC cetak ulang (kolom AF–AJ): blanko baru dengan nomor seri baru untuk permohonan yang sama. */
class CetakUlang extends Model
{
    use CatatRiwayat;

    protected $table = 'cetak_ulang';

    protected $fillable = ['permohonan_id', 'kode_blanko_id', 'nomor_seri_hc', 'tanggal_ambil_blanko', 'keterangan', 'dibuat_oleh'];

    protected function casts(): array
    {
        return ['tanggal_ambil_blanko' => 'date'];
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class)->withTrashed();
    }

    public function kodeBlanko(): BelongsTo
    {
        return $this->belongsTo(KodeBlanko::class);
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
