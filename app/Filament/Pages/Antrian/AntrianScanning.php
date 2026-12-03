<?php

namespace App\Filament\Pages\Antrian;

use App\Enums\Tahap;

class AntrianScanning extends HalamanAntrian
{
    protected static ?string $slug = 'antrian/scanning';

    public static function tahap(): Tahap
    {
        return Tahap::Scanning;
    }

    protected function kolomTahap(): array
    {
        return ['lhu.nomor_lhu', 'nomor_po', 'batas_submit'];
    }
}
