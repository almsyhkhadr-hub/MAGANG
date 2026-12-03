<?php

namespace App\Filament\Resources\MasterData\Upi\Pages;

use App\Filament\Resources\MasterData\Upi\UpiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class KelolaUpi extends ManageRecords
{
    protected static string $resource = UpiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
