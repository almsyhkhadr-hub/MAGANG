<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum JenisJadwal: string implements HasLabel
{
    case Verifikator = 'verifikator';
    case Pphc = 'pphc';

    public function getLabel(): string
    {
        return match ($this) {
            self::Verifikator => 'Verifikator',
            self::Pphc => 'PPHC',
        };
    }

    /** Jumlah slot seperti di sheet Excel. */
    public function jumlahSlot(): int
    {
        return match ($this) {
            self::Verifikator => 10,
            self::Pphc => 5,
        };
    }
}
