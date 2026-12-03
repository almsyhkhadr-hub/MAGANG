<?php

namespace App\Filament\Resources\Permohonan\RelationManagers;

use App\Enums\Izin;
use App\Filament\Resources\PengembalianDraft\PengembalianDraftResource;
use App\Models\PengembalianDraft;
use App\Models\Permohonan;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Pengembalian draft milik satu permohonan (permohonan sudah pasti, tidak perlu dipilih). */
class PengembalianDraftRelationManager extends RelationManager
{
    protected static string $relationship = 'pengembalianDraft';

    protected static ?string $title = 'Pengembalian Draft';

    protected static ?string $modelLabel = 'pengembalian draft';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components(PengembalianDraftResource::isian(pilihPermohonan: false));
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tanggal_pengembalian')->label('Tanggal')->date(),
                TextColumn::make('nomor_seri_blanko')->label('No seri blanko')->placeholder('—'),
                TextColumn::make('perubahan_data')->label('Perubahan data')->wrap(),
                TextColumn::make('keterangan')->label('Keterangan')->wrap()->placeholder('—'),
                TextColumn::make('dibuatOleh.name')->label('Petugas')
                    ->formatStateUsing(fn ($state, PengembalianDraft $record) => $record->dibuatOleh?->pegawai?->nama ?? $state),
            ])
            ->defaultSort('tanggal_pengembalian', 'desc')
            ->headerActions([
                CreateAction::make()->label('Catat pengembalian draft')
                    ->fillForm(fn (): array => [
                        'tanggal_pengembalian' => now()->toDateString(),
                        'nomor_seri_blanko' => $this->getOwnerRecord()->nomor_seri_hc,
                    ])
                    ->mutateDataUsing(fn (array $data): array => $data + ['dibuat_oleh' => auth()->id()]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        /** @var Permohonan $ownerRecord */
        return $ownerRecord->pengembalianDraft()->exists()
            || (bool) auth()->user()?->can(Izin::PengembalianDraftKelola->value);
    }
}
