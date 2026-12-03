<?php

namespace App\Filament\Resources\Permohonan\Pages;

use App\Enums\Tahap;
use App\Filament\Resources\Permohonan\PermohonanResource;
use App\Filament\Resources\Permohonan\Schemas\FormTahap;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/** Detail permohonan: semua tahap + tombol isi tahap (sesuai peran) + riwayat. */
class LihatPermohonan extends ViewRecord
{
    protected static string $resource = PermohonanResource::class;

    public function getTitle(): string
    {
        return PermohonanResource::getRecordTitle($this->getRecord());
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make(array_map(FormTahap::aksi(...), Tahap::cases()))
                ->label('Isi / ubah tahap')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->button(),
            DeleteAction::make()->label('Hapus')
                ->modalDescription('Permohonan dipindahkan ke "dihapus" dan masih bisa dipulihkan Admin.'),
            RestoreAction::make()->label('Pulihkan'),
        ];
    }
}
