<?php

namespace App\Filament\Pages\Antrian;

use App\Enums\Tahap;

class AntrianCetak extends HalamanAntrian
{
    protected static ?string $slug = 'antrian/cetak';

    public static function tahap(): Tahap
    {
        return Tahap::Cetak;
    }

    protected function kolomTahap(): array
    {
        return ['noref_lengkap', 'nomor_seri_hc', 'tanggal_terbit_smkhp', 'status_hc_dicetak'];
    }
}
