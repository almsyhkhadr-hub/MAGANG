<?php

namespace App\Filament\Widgets;

use App\Enums\JenisJadwal;
use App\Filament\Pages\Modul\HalamanJadwalHarian;
use App\Models\JadwalHarian;
use App\Models\Pegawai;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Verifikator & PPHC yang bertugas hari ini (selalu hari ini, tidak ikut rentang dasbor). */
class JadwalHariIni extends TableWidget
{
    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Jadwal hari ini — '.today()->translatedFormat('l, j F Y'))
            ->records(fn (): array => $this->baris())
            ->columns([
                TextColumn::make('slot')->label('#')->width('3rem'),
                TextColumn::make('verifikator')->label('Verifikator')->placeholder('—'),
                TextColumn::make('pphc')->label('PPHC')->placeholder('—'),
            ])
            ->headerActions([
                Action::make('buka_jadwal')->label('Buka jadwal harian')
                    ->icon(Heroicon::OutlinedCalendarDays)->color('gray')
                    ->url(HalamanJadwalHarian::getUrl()),
            ])
            ->paginated(false)
            ->emptyStateHeading('Jadwal hari ini belum diisi')
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays);
    }

    /** @return array<string, array<string, mixed>> */
    private function baris(): array
    {
        $verifikator = JadwalHarian::hariIni(JenisJadwal::Verifikator);
        $pphc = JadwalHarian::hariIni(JenisJadwal::Pphc);
        $nama = Pegawai::query()->whereIn('id', [...$verifikator, ...$pphc])->pluck('nama', 'id');

        $hasil = [];
        for ($i = 0; $i < max(count($verifikator), count($pphc)); $i++) {
            $hasil[(string) ($i + 1)] = [
                'slot' => $i + 1,
                'verifikator' => isset($verifikator[$i]) ? $nama[$verifikator[$i]] ?? null : null,
                'pphc' => isset($pphc[$i]) ? $nama[$pphc[$i]] ?? null : null,
            ];
        }

        return $hasil;
    }
}
