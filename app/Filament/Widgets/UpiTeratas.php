<?php

namespace App\Filament\Widgets;

class UpiTeratas extends TabelPeringkat
{
    protected static ?int $sort = 6;

    protected function kolom(): string
    {
        return 'upi_id';
    }

    protected function relasi(): string
    {
        return 'upi';
    }

    protected function judul(): string
    {
        return '10 UPI teratas';
    }

    protected function labelNama(): string
    {
        return 'UPI';
    }
}
