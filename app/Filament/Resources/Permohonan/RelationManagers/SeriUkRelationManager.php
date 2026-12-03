<?php

namespace App\Filament\Resources\Permohonan\RelationManagers;

use App\Filament\Resources\SeriUk\AksiSeriUk;
use App\Filament\Resources\SeriUk\SeriUkResource;
use App\Models\Permohonan;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Tab Seri UK di detail permohonan (hanya tampil untuk tujuan United Kingdom). */
class SeriUkRelationManager extends RelationManager
{
    protected static string $relationship = 'seriUk';

    protected static ?string $title = 'Seri UK';

    protected static ?string $modelLabel = 'nomor seri UK';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return SeriUkResource::kolom($table, denganPermohonan: false)
            ->modifyQueryUsing(fn ($query) => $query->with(['permohonan', 'dibuatOleh.pegawai']))
            ->defaultSort('id', 'desc')
            ->headerActions([
                AksiSeriUk::ambil(fn (): Permohonan => $this->getOwnerRecord()),
            ])
            ->recordActions([
                AksiSeriUk::finalkan(),
                AksiSeriUk::batalkan(),
            ]);
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        /** @var Permohonan $ownerRecord */
        return $ownerRecord->keInggris() || $ownerRecord->seriUk()->exists();
    }
}
