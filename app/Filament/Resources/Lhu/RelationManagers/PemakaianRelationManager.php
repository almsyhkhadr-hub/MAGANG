<?php

namespace App\Filament\Resources\Lhu\RelationManagers;

use App\Enums\StatusVerifikasi;
use App\Filament\Resources\Permohonan\PermohonanResource;
use App\Models\Permohonan;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Permohonan yang memakai LHU ini — pengganti 12 slot "no aju / no kontainer / no PO"
 * yang dulu diketik ulang di sheet LHU. Hanya-baca: diisi dari tahap verifikasi.
 */
class PemakaianRelationManager extends RelationManager
{
    protected static string $relationship = 'permohonan';

    protected static ?string $title = 'Permohonan yang memakai LHU ini';

    protected static ?string $modelLabel = 'permohonan';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('upi'))
            ->columns([
                TextColumn::make('nomor_aju')->label('No aju')
                    ->description(fn (Permohonan $record): string => (string) $record->tahun_aju),
                TextColumn::make('tanggal_permohonan')->label('Tgl permohonan')->date()->sortable(),
                TextColumn::make('periode')->label('Periode')->date('M Y')->sortable(),
                TextColumn::make('upi.nama')->label('UPI')->wrap()->limit(35),
                TextColumn::make('nomor_kontainer')->label('No kontainer')->placeholder('—'),
                TextColumn::make('nomor_po')->label('No PO')->placeholder('—'),
                TextColumn::make('status_verifikasi')->label('Status verifikasi')->badge()->placeholder('Belum'),
                IconColumn::make('dihitung')->label('Dihitung')
                    ->state(fn (Permohonan $record): bool => ! in_array($record->status_verifikasi, StatusVerifikasi::berhenti(), true))
                    ->boolean()
                    ->tooltip(fn (Permohonan $record): ?string => in_array($record->status_verifikasi, StatusVerifikasi::berhenti(), true)
                        ? 'Tidak dihitung sebagai pemakaian (Tolak/Batal/Jangan Proses)' : null),
                TextColumn::make('status_dokumen')->label('Status dokumen')->badge(),
            ])
            ->defaultSort('tanggal_permohonan', 'desc')
            ->recordUrl(fn (Permohonan $record): string => PermohonanResource::getUrl('view', ['record' => $record]));
    }
}
