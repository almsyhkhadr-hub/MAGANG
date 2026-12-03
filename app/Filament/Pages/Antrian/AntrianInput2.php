<?php

namespace App\Filament\Pages\Antrian;

use App\Enums\Tahap;

class AntrianInput2 extends HalamanAntrian
{
    protected static ?string $slug = 'antrian/input2';

    public static function tahap(): Tahap
    {
        return Tahap::Input2;
    }

    protected function kolomTahap(): array
    {
        return ['pelabuhan.label', 'produk', 'volume_netto_kg', 'nilai_rp', 'status_cetak'];
    }
}
