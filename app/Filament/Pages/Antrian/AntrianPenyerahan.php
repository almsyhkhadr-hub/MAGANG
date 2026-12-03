<?php

namespace App\Filament\Pages\Antrian;

use App\Enums\Tahap;

class AntrianPenyerahan extends HalamanAntrian
{
    protected static ?string $slug = 'antrian/penyerahan';

    public static function tahap(): Tahap
    {
        return Tahap::Penyerahan;
    }

    protected function kolomTahap(): array
    {
        return ['nomor_seri_hc', 'tanggal_terbit_smkhp', 'status_pnbp'];
    }
}
