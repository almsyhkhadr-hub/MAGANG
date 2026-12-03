<?php

namespace App\Filament\Resources\LogAktivitas;

use App\Filament\Resources\LogAktivitas\Pages\DaftarLogAktivitas;
use App\Filament\Resources\Permohonan\PermohonanResource;
use App\Models\Permohonan;
use App\Support\RiwayatPermohonan;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Models\Activity;
use UnitEnum;

/** Semua catatan riwayat (activity_log). Hanya-baca, hanya untuk Admin. */
class LogAktivitasResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static ?string $slug = 'pengaturan/log-aktivitas';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $modelLabel = 'log aktivitas';

    protected static ?string $pluralModelLabel = 'Log Aktivitas';

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['causer.pegawai', 'subject']))
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime()->sortable(),
                TextColumn::make('causer.name')->label('Oleh')
                    ->formatStateUsing(fn ($state, Activity $record) => $record->causer?->pegawai?->nama ?? $state)
                    ->placeholder('sistem'),
                TextColumn::make('log_name')->label('Data')->badge(),
                TextColumn::make('event')->label('Aksi')->badge()
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        'created' => 'dibuat', 'updated' => 'diubah', 'deleted' => 'dihapus', 'restored' => 'dipulihkan', default => $state,
                    }),
                TextColumn::make('description')->label('Keterangan')
                    ->formatStateUsing(fn (?string $state) => in_array($state, ['created', 'updated', 'deleted', 'restored'], true) ? '—' : $state),
                TextColumn::make('subject_id')->label('Objek')
                    ->formatStateUsing(fn ($state, Activity $record) => $record->subject instanceof Permohonan
                        ? "Aju {$record->subject->nomor_aju}/{$record->subject->tahun_aju}"
                        : class_basename((string) $record->subject_type)." #{$state}")
                    ->url(fn (Activity $record): ?string => $record->subject_type === Permohonan::class && $record->subject_id
                        ? PermohonanResource::getUrl('view', ['record' => $record->subject_id]) : null),
                TextColumn::make('properties')->label('Perubahan')->wrap()
                    ->state(fn (Activity $record): string => collect(RiwayatPermohonan::perubahan($record))
                        ->map(fn (array $p) => $p['kolom'].': '.($record->event === 'created' ? '' : ($p['lama'] ?? '(kosong)').' → ').($p['baru'] ?? '(kosong)'))
                        ->implode('; ') ?: '—')
                    ->limit(200),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('log_name')->label('Data')
                    ->options(fn (): array => Activity::query()->distinct()->orderBy('log_name')->pluck('log_name', 'log_name')->all()),
                SelectFilter::make('causer_id')->label('Oleh')
                    ->relationship('causer', 'name')->searchable()->preload(),
                Filter::make('tanggal')
                    ->schema([DatePicker::make('dari')->label('Dari'), DatePicker::make('sampai')->label('Sampai')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['dari'] ?? null, fn (Builder $q, $t) => $q->whereDate('created_at', '>=', $t))
                        ->when($data['sampai'] ?? null, fn (Builder $q, $t) => $q->whereDate('created_at', '<=', $t))),
            ])
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => DaftarLogAktivitas::route('/'),
        ];
    }
}
