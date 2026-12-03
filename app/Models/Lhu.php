<?php

namespace App\Models;

use App\Models\Concerns\CatatRiwayat;
use App\Models\Concerns\CekPemakaian;
use App\Support\Teks;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Register LHU / Suket Cesium-137 (pengganti sheet "LHU Cesium-137").
 *
 * Pemakaian TIDAK disimpan di tabel ini: dihitung dari permohonan yang memilih LHU ini,
 * jadi tidak ada lagi 12 slot aju/kontainer/PO yang diketik ulang atau rumus bulanan yang salah sheet.
 */
class Lhu extends Model
{
    use CatatRiwayat, CekPemakaian, HasFactory;

    protected $table = 'lhu';

    protected $fillable = [
        'nomor_lhu', 'lab_lhu_id', 'upi_id', 'asal_bahan_baku', 'jumlah_po',
        'tanggal_pengantar', 'tanggal_terbit', 'keterangan', 'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return ['tanggal_pengantar' => 'date', 'tanggal_terbit' => 'date', 'jumlah_po' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (Lhu $lhu): void {
            $lhu->nomor_lhu = Teks::rapikan($lhu->nomor_lhu);
            $lhu->asal_bahan_baku = Teks::rapikan($lhu->asal_bahan_baku);
            $lhu->jumlah_po = $lhu->jumlah_po ?: null;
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
        return $this->hasMany(LhuSampel::class)->orderBy('id');
    }

    public function permohonan(): HasMany
    {
        return $this->hasMany(Permohonan::class);
    }

    /** Permohonan yang dihitung sebagai pemakaian (tanpa yang ditolak/batal/jangan proses). */
    public function permohonanTerhitung(): HasMany
    {
        return $this->permohonan()->terhitungPemakaianLhu();
    }

    /** Tambahkan kolom `pemakaian_count` ke query (satu subquery, bukan query per baris). */
    public function scopeDenganPemakaian(Builder $query): void
    {
        $query->withCount('permohonanTerhitung as pemakaian_count');
    }

    public function jumlahPemakaian(): int
    {
        return $this->pemakaian_count ?? $this->permohonanTerhitung()->count();
    }

    /** Kuota "Jumlah PO" terlampaui (keputusan 14: hanya peringatan, tidak memblokir). */
    public function lewatKuota(?int $tambahan = 0): bool
    {
        return $this->jumlah_po !== null && $this->jumlahPemakaian() + $tambahan > $this->jumlah_po;
    }

    /** "3 / 5 PO" atau "3 PO" bila kuota tidak diisi. */
    public function ringkasanPemakaian(): string
    {
        return $this->jumlahPemakaian().($this->jumlah_po ? " / {$this->jumlah_po}" : '').' PO';
    }

    /** Label dropdown, mis. "B-123/LHU/2026 (BUSPM)". */
    public function getLabelAttribute(): string
    {
        return ($this->nomor_lhu ?? '(belum bernomor)').' ('.$this->labLhu?->nama.')';
    }

    protected function pemakaian(): array
    {
        return [
            'permohonan' => fn () => Permohonan::withTrashed()->where('lhu_id', $this->id),
        ];
    }
}
