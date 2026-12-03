<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Status pembayaran PNBP dari Bendahara (kolom AP). */
enum StatusPnbp: string implements HasColor, HasLabel
{
    case BelumTerbayar = 'BELUM_TERBAYAR';
    case SudahTerbayar = 'SUDAH_TERBAYAR';

    public function getLabel(): string
    {
        return $this === self::BelumTerbayar ? 'Belum Terbayar' : 'Sudah Terbayar';
    }

    public function getColor(): string
    {
        return $this === self::BelumTerbayar ? 'warning' : 'success';
    }
}
