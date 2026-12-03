<?php

namespace App\Filament\Resources\SeriUk;

use App\Enums\StatusSeriUk;
use App\Filament\Resources\Permohonan\PermohonanResource;
use App\Filament\Resources\SeriUk\Pages\DaftarSeriUk;
use App\Models\SeriUk;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Penomoran seri UK (pengganti sheet tersembunyi "Penomoran Seri UK"). */
class SeriUkResource extends Resource
{
    protected static ?string $model = SeriUk::class;

    protected static ?string $slug = 'seri-uk';

    protected static string|UnitEnum|null $navigationGroup = 'Modul';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHashtag;

    protected static ?string $navigationLabel = 'Penomoran Seri UK';

    protected static ?string $modelLabel = 'nomor seri UK';

    protected static ?string $pluralModelLabel = 'Penomoran Seri UK';

    public static function table(Table $table): Table
    {
        return self::kolom($table)
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['permohonan.upi', 'dibuatOleh.pegawai']))
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('tahun')->orderByDesc('nomor_urut'))
            ->filters([
                SelectFilter::make('status')->label('Status')->options(StatusSeriUk::class),
                SelectFilter::make('tahun')->label('Tahun')
                    ->options(fn (): array => SeriUk::query()->distinct()->orderByDesc('tahun')->pluck('tahun', 'tahun')->all()),
            ])
            ->recordActions([
                AksiSeriUk::finalkan(),
                AksiSeriUk::batalkan(),
            ]);
    }

    /** Kolom bersama untuk halaman ini dan tab Seri UK di detail permohonan. */
    public static function kolom(Table $table, bool $denganPermohonan = true): Table
    {
        return $table->columns(array_values(array_filter([
            TextColumn::make('nomor_seri')->label('Nomor seri')->searchable()->weight('bold')->copyable(),
            TextColumn::make('status')->label('Status')->badge(),
            $denganPermohonan ? TextColumn::make('permohonan.nomor_aju')->label('No aju')->searchable()
                ->description(fn (SeriUk $record): string => (string) $record->permohonan?->tahun_aju)
                ->url(fn (SeriUk $record): ?string => $record->permohonan
                    ? PermohonanResource::getUrl('view', ['record' => $record->permohonan]) : null) : null,
            $denganPermohonan ? TextColumn::make('permohonan.upi.nama')->label('UPI')->searchable()->wrap()->limit(35) : null,
            TextColumn::make('permohonan.noref_lengkap')->label('No referensi HC')->placeholder('—'),
            TextColumn::make('created_at')->label('Dibuat')->dateTime('d/m/Y H:i'),
            TextColumn::make('dibuatOleh.name')->label('Petugas')
                ->formatStateUsing(fn ($state, SeriUk $record) => $record->dibuatOleh?->pegawai?->nama ?? $state),
            TextColumn::make('keterangan')->label('Keterangan')->wrap()->placeholder('—'),
        ])));
    }

    public static function getPages(): array
    {
        return [
            'index' => DaftarSeriUk::route('/'),
        ];
    }
}
