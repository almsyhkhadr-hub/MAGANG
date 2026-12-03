<?php

namespace App\Filament\Resources\MasterData\Pegawai\Pages;

use App\Filament\Resources\MasterData\Pegawai\PegawaiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class KelolaPegawai extends ManageRecords
{
    protected static string $resource = PegawaiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
