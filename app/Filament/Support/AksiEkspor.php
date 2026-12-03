<?php

namespace App\Filament\Support;

use App\Support\Ekspor\BukuExcel;
use App\Support\Ekspor\KolomEkspor;
use Closure;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Indicator;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tombol "Ekspor Excel" untuk tabel Filament. Data yang diekspor = data di tabel saat itu:
 * filter, pencarian, dan urutan yang sedang aktif ikut terbawa (semua halaman, bukan hanya yang tampil).
 * Semua pengguna yang bisa melihat tabel boleh mengekspor (keputusan 20).
 */
class AksiEkspor
{
    /**
     * @param  Closure(): list<KolomEkspor>  $kolom
     * @param  list<string>  $relasi  relasi yang dimuat sekaligus
     */
    public static function make(string $judul, Closure $kolom, array $relasi = []): Action
    {
        return Action::make('ekspor_excel')
            ->label('Ekspor Excel')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->action(function (HasTable $livewire) use ($judul, $kolom, $relasi): StreamedResponse {
                $query = $livewire->getFilteredSortedTableQuery()->with($relasi);

                return BukuExcel::unduh(
                    self::namaFile($judul),
                    $judul,
                    $kolom(),
                    $query->lazy(500),
                    self::keterangan($judul, $livewire),
                );
            });
    }

    /** "rekap-bulanan-20261203-1405.xlsx" */
    public static function namaFile(string $judul): string
    {
        return str($judul)->slug()->append('-', now()->format('Ymd-Hi'), '.xlsx')->toString();
    }

    /** @return list<string> */
    public static function keterangan(string $judul, ?HasTable $livewire = null): array
    {
        $baris = [$judul];

        $filter = $livewire ? collect($livewire->getTable()->getFilterIndicators())
            ->map(fn (Indicator $i) => strip_tags((string) $i->getLabel()))->implode('; ') : '';
        $cari = $livewire?->getTableSearch();
        if ($filter !== '' || filled($cari)) {
            $baris[] = 'Filter: '.collect([$filter ?: null, filled($cari) ? "pencarian \"{$cari}\"" : null])->filter()->implode('; ');
        }

        $baris[] = 'Diekspor '.now()->translatedFormat('j F Y H:i').' oleh '.(auth()->user()?->pegawai?->nama ?? auth()->user()?->name);

        return $baris;
    }
}
