<?php

namespace App\Filament\Pages\Antrian;

use App\Enums\Tahap;

class AntrianArsip extends HalamanAntrian
{
    protected static ?string $slug = 'antrian/arsip';

    public static function tahap(): Tahap
    {
        return Tahap::Arsip;
    }

    protected function kolomTahap(): array
    {
        return ['nomor_seri_hc', 'tanggal_ambil_hc'];
    }
}
