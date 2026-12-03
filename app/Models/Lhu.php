<?php

namespace App\Models;

use App\Models\Concerns\CatatRiwayat;
use App\Support\Teks;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** LHU / Suket Cesium-137 (register). Halaman pengelolaannya dibuat di Fase 3. */
class Lhu extends Model
{
    use CatatRiwayat, HasFactory;

    protected $table = 'lhu';

    protected $fillable = ['nomor_lhu', 'lab_lhu_id', 'upi_id', 'tanggal_pengantar', 'tanggal_terbit', 'keterangan', 'dibuat_oleh'];

    protected function casts(): array
    {
        return ['tanggal_pengantar' => 'date', 'tanggal_terbit' => 'date'];
    }

    protected static function booted(): void
    {
        static::saving(function (Lhu $lhu): void {
            $lhu->nomor_lhu = Teks::rapikan($lhu->nomor_lhu);
        });
    }

    public function labLhu(): BelongsTo
    {
        return $this->belongsTo(LabLhu::class);
    }

    public function upi(): BelongsTo
    {
        return $this->belongsTo(Upi::class);
    }

    public function sampel(): HasMany
    {
        return $this->hasMany(LhuSampel::class);
    }

    public function permohonan(): HasMany
    {
        return $this->hasMany(Permohonan::class);
    }

    /** Label dropdown, mis. "B-123/LHU/2026 (BUSPM)". */
    public function getLabelAttribute(): string
    {
        return ($this->nomor_lhu ?? '(belum bernomor)').' ('.$this->labLhu?->nama.')';
    }
}
