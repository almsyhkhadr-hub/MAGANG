<?php

namespace App\Filament\Resources\MasterData\Negara\Pages;

use App\Filament\Resources\MasterData\Negara\NegaraResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class KelolaNegara extends ManageRecords
{
    protected static string $resource = NegaraResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
