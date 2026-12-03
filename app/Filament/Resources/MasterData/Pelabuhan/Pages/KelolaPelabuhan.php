<?php

namespace App\Filament\Resources\MasterData\Pelabuhan\Pages;

use App\Filament\Resources\MasterData\Pelabuhan\PelabuhanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class KelolaPelabuhan extends ManageRecords
{
    protected static string $resource = PelabuhanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
