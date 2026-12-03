<?php

namespace App\Filament\Resources\MasterData\BoxArsip\Pages;

use App\Filament\Resources\MasterData\BoxArsip\BoxArsipResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class KelolaBoxArsip extends ManageRecords
{
    protected static string $resource = BoxArsipResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
