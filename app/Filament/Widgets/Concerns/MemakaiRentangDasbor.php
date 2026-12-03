<?php

namespace App\Filament\Widgets\Concerns;

use App\Filament\Pages\Dasbor;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Carbon;

/**
 * Untuk widget dasbor: membaca rentang tanggal dari filter halaman.
 * $pageFilters bersifat "reactive": begitu filter diubah, widget dirender ulang otomatis.
 */
trait MemakaiRentangDasbor
{
    use InteractsWithPageFilters;

    /** @return array{Carbon, Carbon} */
    protected function rentang(): array
    {
        return Dasbor::rentangDari($this->pageFilters);
    }

    protected function labelRentang(): string
    {
        return Dasbor::labelRentang(...$this->rentang());
    }

    protected static function angka(int $n): string
    {
        return number_format($n, 0, ',', '.');
    }
}
