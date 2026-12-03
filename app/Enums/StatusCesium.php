<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Hasil cek Cesium-137 untuk produk udang ke USA (kolom Q). */
enum StatusCesium: string implements HasColor, HasLabel
{
    case BelumDicek = 'BELUM_DICEK';
    case Ok = 'OK';
    case Tolak = 'TOLAK';

    public function getLabel(): string
    {
        return match ($this) {
            self::BelumDicek => 'Belum Dicek',
            self::Ok => 'OK',
            self::Tolak => 'Tolak',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::BelumDicek => 'warning',
            self::Ok => 'success',
            self::Tolak => 'danger',
        };
    }
}
