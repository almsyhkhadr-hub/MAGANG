<?php

namespace App\Filament\Resources\Lhu\Pages;

use App\Filament\Resources\Lhu\LhuResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

/** Detail LHU: data, pemakaian per bulan, dan daftar permohonan yang memakainya. */
class LihatLhu extends ViewRecord
{
    protected static string $resource = LhuResource::class;

    public function getTitle(): string
    {
        return LhuResource::getRecordTitle($this->getRecord());
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->label('Ubah'),
            DeleteAction::make()->label('Hapus'),
        ];
    }
}
