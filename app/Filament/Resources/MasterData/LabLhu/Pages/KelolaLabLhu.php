<?php

namespace App\Filament\Resources\MasterData\LabLhu\Pages;

use App\Filament\Resources\MasterData\LabLhu\LabLhuResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class KelolaLabLhu extends ManageRecords
{
    protected static string $resource = LabLhuResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
