<?php

namespace App\Filament\Resources\Lhu\Pages;

use App\Filament\Resources\Lhu\LhuResource;
use App\Filament\Support\AksiEkspor;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/** Daftar LHU; tambah/ubah lewat modal (form ada di LhuResource::form). */
class DaftarLhu extends ManageRecords
{
    protected static string $resource = LhuResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('rekap')->label('Pemakaian per bulan')
                ->icon(Heroicon::OutlinedTableCells)->color('gray')
                ->url(LhuResource::urlRekap()),
            AksiEkspor::make('Register LHU Cesium-137', LhuResource::kolomEkspor(...), ['labLhu', 'upi', 'sampel', 'permohonanTerhitung']),
            CreateAction::make()->label('Tambah LHU')
                ->mutateDataUsing(fn (array $data): array => $data + ['dibuat_oleh' => auth()->id()]),
        ];
    }
}
