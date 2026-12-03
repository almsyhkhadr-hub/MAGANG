<?php

namespace App\Filament\Support;

use App\Models\Permohonan;
use Closure;
use Filament\Forms\Components\Select;
use Illuminate\Database\Eloquent\Builder;

/**
 * Dropdown pilih permohonan, dicari dari nomor aju atau nama UPI.
 * Dipakai modul Pengembalian Draft & Seri UK supaya UPI/no aju tidak diketik ulang.
 */
class PilihPermohonan
{
    /** @param  Closure(Builder): mixed|null  $batasi  penyaring tambahan, mis. hanya tujuan UK */
    public static function make(string $nama = 'permohonan_id', ?Closure $batasi = null): Select
    {
        return Select::make($nama)->label('Permohonan')
            ->placeholder('Ketik nomor aju atau nama UPI')
            ->searchable()
            ->getSearchResultsUsing(function (string $search) use ($batasi): array {
                $search = trim($search);

                return Permohonan::query()->with('upi')
                    ->where(fn (Builder $q) => $q->where('nomor_aju', 'like', "%{$search}%")
                        ->orWhereHas('upi', fn (Builder $u) => $u->where('nama', 'like', "%{$search}%")))
                    ->when($batasi, fn (Builder $q) => $batasi($q))
                    ->latest('tanggal_permohonan')->latest('id')
                    ->limit(50)->get()
                    ->mapWithKeys(fn (Permohonan $p) => [$p->id => self::label($p)])
                    ->all();
            })
            ->getOptionLabelUsing(fn ($value): ?string => ($p = Permohonan::withTrashed()->with('upi')->find($value)) ? self::label($p) : null);
    }

    /** "09801/2026 — PT. Contoh". */
    public static function label(Permohonan $permohonan): string
    {
        return "{$permohonan->nomor_aju}/{$permohonan->tahun_aju} — {$permohonan->upi?->nama}";
    }
}
