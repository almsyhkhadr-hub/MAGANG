<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Status HC dicetak dari Petugas Cetak (kolom AN). */
enum StatusHcDicetak: string implements HasColor, HasLabel
{
    case Belum = 'BELUM';
    case SudahTercetak = 'SUDAH_TERCETAK';

    public function getLabel(): string
    {
        return $this === self::Belum ? 'Belum' : 'Sudah Tercetak';
    }

    public function getColor(): string
    {
        return $this === self::Belum ? 'warning' : 'success';
    }
}
