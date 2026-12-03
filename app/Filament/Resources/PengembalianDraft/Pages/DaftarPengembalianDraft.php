<?php

namespace App\Filament\Resources\PengembalianDraft\Pages;

use App\Filament\Resources\PengembalianDraft\PengembalianDraftResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class DaftarPengembalianDraft extends ManageRecords
{
    protected static string $resource = PengembalianDraftResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Catat pengembalian draft')
                ->mutateDataUsing(fn (array $data): array => $data + ['dibuat_oleh' => auth()->id()]),
        ];
    }
}
