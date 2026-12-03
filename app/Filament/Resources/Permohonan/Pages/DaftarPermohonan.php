<?php

namespace App\Filament\Resources\Permohonan\Pages;

use App\Filament\Resources\Permohonan\PermohonanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class DaftarPermohonan extends ListRecords
{
    protected static string $resource = PermohonanResource::class;

    protected ?string $heading = 'Semua Permohonan';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Buat permohonan'),
        ];
    }
}
