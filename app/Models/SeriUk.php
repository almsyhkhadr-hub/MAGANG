<?php

namespace App\Models;

use App\Enums\StatusSeriUk;
use App\Models\Concerns\CatatRiwayat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Nomor seri UK. Dibuat HANYA lewat App\Services\SeriUk\PenomoranSeriUk
 * (yang menjaga urutan tidak dobel); tidak pernah dihapus — yang batal tetap tercatat.
 */
class SeriUk extends Model
{
    use CatatRiwayat;

    protected $table = 'seri_uk';

    protected $fillable = ['permohonan_id', 'tahun', 'nomor_urut', 'nomor_seri', 'status', 'keterangan', 'dibuat_oleh'];

    protected function casts(): array
    {
        return ['status' => StatusSeriUk::class, 'tahun' => 'integer', 'nomor_urut' => 'integer'];
    }

    /** UK + 2 digit tahun + kode UPT + 4 digit urut, mis. UK26040001. */
    public static function susunNomor(int $tahun, string $kodeUpt, int $urut): string
    {
        return 'UK'.substr((string) $tahun, -2).$kodeUpt.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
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
