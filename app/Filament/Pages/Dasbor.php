<?php

namespace App\Filament\Pages;

use Carbon\Exceptions\InvalidFormatException;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Dashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;

/**
 * Dasbor: ringkasan angka untuk rentang tanggal yang dipilih di atas.
 * Widget-widgetnya ada di app/Filament/Widgets dan membaca rentang ini lewat $this->pageFilters.
 */
class Dasbor extends Dashboard
{
    use HasFiltersForm;

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Rentang tanggal')
                ->description('Berlaku untuk angka status, SMKHP tercetak, grafik status dokumen, dan peringkat. '
                    .'Grafik per bulan menampilkan 12 bulan sampai bulan "Sampai tanggal".')
                ->schema([
                    DatePicker::make('dari')->label('Dari tanggal')
                        ->default(fn (): string => today()->startOfMonth()->toDateString()),
                    DatePicker::make('sampai')->label('Sampai tanggal')
                        ->default(fn (): string => today()->toDateString()),
                ])
                ->columns(2)
                ->columnSpanFull(),
        ]);
    }

    public function getSubheading(): ?string
    {
        $nama = auth()->user()?->pegawai?->nama ?? auth()->user()?->name;

        return 'Halo, '.$nama.'. Hari ini '.today()->translatedFormat('l, j F Y').'.';
    }

    /**
     * Rentang dari isian filter; kosong/salah → awal bulan ini s.d. hari ini; terbalik → ditukar.
     *
     * @param  array<string, mixed>|null  $filters
     * @return array{Carbon, Carbon}
     */
    public static function rentangDari(?array $filters): array
    {
        $dari = self::tanggal($filters['dari'] ?? null) ?? today()->startOfMonth();
        $sampai = self::tanggal($filters['sampai'] ?? null) ?? today();

        return $dari->lte($sampai) ? [$dari, $sampai] : [$sampai, $dari];
    }

    /** "1 Des 2026 – 3 Des 2026" */
    public static function labelRentang(Carbon $dari, Carbon $sampai): string
    {
        return $dari->translatedFormat('j M Y').' – '.$sampai->translatedFormat('j M Y');
    }

    private static function tanggal(mixed $nilai): ?Carbon
    {
        try {
            return filled($nilai) ? Carbon::parse($nilai)->startOfDay() : null;
        } catch (InvalidFormatException) {
            return null;
        }
    }
}
