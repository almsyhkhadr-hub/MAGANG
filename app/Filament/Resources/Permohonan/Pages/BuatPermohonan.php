<?php

namespace App\Filament\Resources\Permohonan\Pages;

use App\Filament\Resources\Permohonan\PermohonanResource;
use App\Services\Permohonan\SimpanTahap;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/** Input 1 (Front): membuat permohonan baru. Petugas & waktu diisi otomatis. */
class BuatPermohonan extends CreateRecord
{
    protected static string $resource = PermohonanResource::class;

    protected static ?string $title = 'Buat Permohonan';

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(SimpanTahap::class)->buat($data, auth()->user());
        } catch (ValidationException $e) {
            Notification::make()->danger()->title('Belum tersimpan')
                ->body(collect($e->errors())->flatten()->implode(' '))->send();
            $this->halt();

            throw $e;
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Permohonan tersimpan.';
    }

    /** Front biasanya mengetik banyak permohonan berturut-turut: kembali ke form kosong. */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('create');
    }
}
