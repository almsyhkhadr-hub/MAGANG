<?php

namespace App\Filament\Resources\MasterData\KodeBlanko\Pages;

use App\Filament\Resources\MasterData\KodeBlanko\KodeBlankoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class KelolaKodeBlanko extends ManageRecords
{
    protected static string $resource = KodeBlankoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
