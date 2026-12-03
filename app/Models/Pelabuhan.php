<?php

namespace App\Models;

use App\Models\Concerns\CatatRiwayat;
use App\Models\Concerns\CekPemakaian;
use App\Support\Teks;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pelabuhan tujuan, ditulis seperti di SMKHP: "KODE-NAMA", mis. "USSAV-SAVANNAH,US".
 * KODE = UN/LOCODE 5 karakter; 2 huruf pertamanya kode negara ISO.
 */
class Pelabuhan extends Model
{
    use CatatRiwayat, CekPemakaian;

    protected $table = 'pelabuhan';

    protected $fillable = ['kode', 'nama', 'label', 'negara_id', 'aktif'];

    /** Pola label yang sah: 5 karakter kode, tanda "-", lalu nama. */
    public const POLA_LABEL = '/^\s*([A-Za-z]{2}[A-Za-z0-9]{3})\s*-\s*(.+?)\s*$/u';

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (Pelabuhan $pelabuhan): void {
            // Petugas cukup mengetik label "USSAV-SAVANNAH,US"; kode & nama diurai dari situ.
            if ($pelabuhan->isDirty('label') && ($urai = self::uraiLabel($pelabuhan->label))) {
                $pelabuhan->kode = $urai['kode'];
                $pelabuhan->nama = $urai['nama'];
            }

            $pelabuhan->kode = strtoupper((string) Teks::rapikan($pelabuhan->kode));
            $pelabuhan->nama = mb_strtoupper((string) Teks::rapikan($pelabuhan->nama));
            $pelabuhan->label = $pelabuhan->kode.'-'.$pelabuhan->nama;

            if ($pelabuhan->negara_id === null || $pelabuhan->isDirty('kode')) {
                $pelabuhan->negara_id = Negara::query()
                    ->where('kode_iso2', substr($pelabuhan->kode, 0, 2))
                    ->value('id');
            }
        });
    }

    /**
     * Urai teks "USSAV-SAVANNAH,US" menjadi ['kode' => 'USSAV', 'nama' => 'SAVANNAH,US'].
     * Mengembalikan null jika formatnya tidak sesuai.
     *
     * @return array{kode: string, nama: string}|null
     */
    public static function uraiLabel(?string $teks): ?array
    {
        $teks = Teks::rapikan($teks);
        if ($teks === null || ! preg_match(self::POLA_LABEL, $teks, $m)) {
            return null;
        }

        return ['kode' => strtoupper($m[1]), 'nama' => mb_strtoupper(Teks::rapikan($m[2]))];
    }

    public function negara(): BelongsTo
    {
        return $this->belongsTo(Negara::class);
    }

    protected function pemakaian(): array
    {
        return [
            'permohonan' => fn () => Permohonan::withTrashed()->where('pelabuhan_id', $this->id),
        ];
    }
}
