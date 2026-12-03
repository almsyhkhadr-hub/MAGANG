<?php

namespace App\Filament\Resources\SeriUk\Pages;

use App\Filament\Resources\SeriUk\AksiSeriUk;
use App\Filament\Resources\SeriUk\SeriUkResource;
use App\Filament\Support\AksiEkspor;
use Filament\Resources\Pages\ManageRecords;

class DaftarSeriUk extends ManageRecords
{
    protected static string $resource = SeriUkResource::class;

    protected function getHeaderActions(): array
    {
        return [
            AksiEkspor::make('Penomoran Seri UK', SeriUkResource::kolomEkspor(...), ['permohonan.upi', 'dibuatOleh.pegawai']),
            AksiSeriUk::ambil(),
        ];
    }
}
