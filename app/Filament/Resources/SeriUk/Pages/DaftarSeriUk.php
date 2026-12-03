<?php

namespace App\Filament\Resources\SeriUk\Pages;

use App\Filament\Resources\SeriUk\AksiSeriUk;
use App\Filament\Resources\SeriUk\SeriUkResource;
use Filament\Resources\Pages\ManageRecords;

class DaftarSeriUk extends ManageRecords
{
    protected static string $resource = SeriUkResource::class;

    protected function getHeaderActions(): array
    {
        return [
            AksiSeriUk::ambil(),
        ];
    }
}
