<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Status cetak dari Input 3 / Verifikator Final (kolom Y). */
enum StatusCetak: string implements HasColor, HasLabel
{
    case Belum = 'BELUM';
    case SiapCetak = 'SIAP_CETAK';

    public function getLabel(): string
    {
        return $this === self::Belum ? 'Belum' : 'Siap Cetak';
    }

    public function getColor(): string
    {
        return $this === self::Belum ? 'warning' : 'success';
    }
}
