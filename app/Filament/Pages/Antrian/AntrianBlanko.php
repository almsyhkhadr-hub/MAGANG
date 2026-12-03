<?php

namespace App\Filament\Pages\Antrian;

use App\Enums\Tahap;

class AntrianBlanko extends HalamanAntrian
{
    protected static ?string $slug = 'antrian/blanko';

    public static function tahap(): Tahap
    {
        return Tahap::Input5;
    }

    protected function kolomTahap(): array
    {
        return ['noref_lengkap', 'nomor_seri_hc'];
    }
}
