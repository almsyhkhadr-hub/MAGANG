<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StatusSeriUk: string implements HasColor, HasLabel
{
    case Draft = 'draft';
    case Final = 'final';
    case Batal = 'batal';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Final => 'Final',
            self::Batal => 'Batal (hangus)',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'warning',
            self::Final => 'success',
            self::Batal => 'gray',
        };
    }
}
