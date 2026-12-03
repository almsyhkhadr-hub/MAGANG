<?php

namespace App\Filament\Pages\Antrian;

use App\Enums\Tahap;

class AntrianPnbp extends HalamanAntrian
{
    protected static ?string $slug = 'antrian/pnbp';

    public static function tahap(): Tahap
    {
        return Tahap::Pnbp;
    }

    protected function kolomTahap(): array
    {
        return ['nomor_seri_hc', 'tanggal_terbit_smkhp', 'status_pnbp'];
    }
}
