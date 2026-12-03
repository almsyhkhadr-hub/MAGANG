<?php

namespace App\Models;

use App\Models\Concerns\CatatRiwayat;
use App\Models\Concerns\CekPemakaian;
use App\Support\Teks;
use Illuminate\Database\Eloquent\Model;

/**
 * Kode blanko HC per negara, mis. "F (USA)". Dipakai untuk blanko HC,
 * cetak ulang, dan kode arsip.
 */
class KodeBlanko extends Model
{
    use CatatRiwayat, CekPemakaian;

    protected $table = 'kode_blanko';

    protected $fillable = ['kode', 'keterangan', 'urutan', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'urutan' => 'integer'];
    }

    protected static function booted(): void
    {
        // Kode baru ditaruh di urutan paling bawah.
        static::creating(function (KodeBlanko $kode): void {
            if (! $kode->urutan) {
                $kode->urutan = (int) static::query()->max('urutan') + 1;
            }
        });

        static::saving(function (KodeBlanko $kode): void {
            $kode->kode = Teks::rapikan($kode->kode);
            $kode->keterangan = Teks::rapikan($kode->keterangan);
            $kode->label = "{$kode->kode} ({$kode->keterangan})";
        });
    }

    /**
     * Urai teks Excel "XA  ( Jerman)" menjadi ['kode' => 'XA', 'keterangan' => 'Jerman'].
     *
     * @return array{kode: string, keterangan: string}|null
     */
    public static function uraiLabel(?string $teks): ?array
    {
        $teks = Teks::rapikan($teks);
        if ($teks === null || ! preg_match('/^(\S+)\s*\(\s*(.+?)\s*\)$/u', $teks, $m)) {
            return null;
        }

        return ['kode' => $m[1], 'keterangan' => $m[2]];
    }

    protected function pemakaian(): array
    {
        return [
            'permohonan' => fn () => Permohonan::withTrashed()->where(fn ($q) => $q
                ->where('kode_blanko_id', $this->id)->orWhere('kode_arsip_id', $this->id)),
            'cetak ulang' => fn () => CetakUlang::query()->where('kode_blanko_id', $this->id),
        ];
    }
}
