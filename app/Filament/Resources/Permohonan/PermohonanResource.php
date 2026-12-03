<?php

namespace App\Filament\Resources\Permohonan;

use App\Filament\Resources\Permohonan\Pages\BuatPermohonan;
use App\Filament\Resources\Permohonan\Pages\DaftarPermohonan;
use App\Filament\Resources\Permohonan\Pages\LihatPermohonan;
use App\Filament\Resources\Permohonan\RelationManagers\CetakUlangRelationManager;
use App\Filament\Resources\Permohonan\RelationManagers\PengembalianDraftRelationManager;
use App\Filament\Resources\Permohonan\RelationManagers\SeriUkRelationManager;
use App\Filament\Resources\Permohonan\Schemas\DetailPermohonan;
use App\Filament\Resources\Permohonan\Schemas\FormTahap;
use App\Filament\Resources\Permohonan\Tables\TabelPermohonan;
use App\Models\Permohonan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * Pengganti sheet bulanan: semua permohonan dalam satu tabel, difilter per periode.
 * Tidak ada halaman "ubah": data diisi lewat tombol per tahap di halaman detail/antrian.
 */
class PermohonanResource extends Resource
{
    protected static ?string $model = Permohonan::class;

    protected static ?string $slug = 'permohonan';

    protected static string|UnitEnum|null $navigationGroup = 'Permohonan';

    protected static ?string $navigationLabel = 'Semua Permohonan';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $modelLabel = 'permohonan';

    protected static ?string $pluralModelLabel = 'permohonan';

    public static function getRecordTitle(?Model $record): string
    {
        return $record ? "Aju {$record->nomor_aju}/{$record->tahun_aju} — {$record->upi?->nama}" : 'Permohonan';
    }

    /** Form "Buat Permohonan" = form tahap Input 1. */
    public static function form(Schema $schema): Schema
    {
        return $schema->components(FormTahap::input1())->columns(1);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DetailPermohonan::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(TabelPermohonan::RELASI))
            ->columns(TabelPermohonan::kolom())
            ->filters(TabelPermohonan::filter())
            ->filtersFormColumns(2)
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('tanggal_permohonan')->orderByDesc('nomor_aju'))
            ->paginated([25, 50, 100])
            ->recordUrl(fn (Permohonan $record): string => static::getUrl('view', ['record' => $record]))
            ->striped();
    }

    /** Halaman detail juga bisa membuka permohonan yang sudah dihapus (untuk dipulihkan). */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getRelations(): array
    {
        return [
            CetakUlangRelationManager::class,
            PengembalianDraftRelationManager::class,
            SeriUkRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => DaftarPermohonan::route('/'),
            'create' => BuatPermohonan::route('/buat'),
            'view' => LihatPermohonan::route('/{record}'),
        ];
    }
}
