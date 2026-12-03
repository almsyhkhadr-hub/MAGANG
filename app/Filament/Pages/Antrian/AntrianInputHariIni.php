<?php

namespace App\Filament\Pages\Antrian;

use App\Enums\Tahap;

class AntrianInputHariIni extends HalamanAntrian
{
    protected static ?string $slug = 'antrian/input-hari-ini';

    public static function tahap(): Tahap
    {
        return Tahap::Input1;
    }

    public static function getNavigationLabel(): string
    {
        return 'Input Saya Hari Ini';
    }

    public function getTitle(): string
    {
        return 'Permohonan yang Saya Input Hari Ini';
    }

    protected function kolomTahap(): array
    {
        return ['verifikator.nama', 'status_verifikasi'];
    }
}
