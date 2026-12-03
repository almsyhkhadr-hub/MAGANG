<?php

namespace App\Filament\Pages\Antrian;

use App\Enums\Tahap;

class AntrianInput3 extends HalamanAntrian
{
    protected static ?string $slug = 'antrian/input3';

    public static function tahap(): Tahap
    {
        return Tahap::Input3;
    }

    protected function kolomTahap(): array
    {
        return ['status_cetak', 'noref_lengkap', 'status_cek_cesium', 'batas_submit'];
    }
}
