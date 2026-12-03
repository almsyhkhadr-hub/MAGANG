<?php

namespace App\Filament\Widgets;

class NegaraTeratas extends TabelPeringkat
{
    protected static ?int $sort = 5;

    protected function kolom(): string
    {
        return 'negara_id';
    }

    protected function relasi(): string
    {
        return 'negara';
    }

    protected function judul(): string
    {
        return '10 negara tujuan teratas';
    }

    protected function labelNama(): string
    {
        return 'Negara';
    }
}
