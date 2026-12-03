<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\MemakaiRentangDasbor;
use Filament\Widgets\ChartWidget;

/**
 * Dasar grafik batang satu seri di dasbor (Chart.js di balik ChartWidget Filament).
 * Satu warna biru (kontras ≥ 3:1 di mode terang & gelap), batang tipis dengan ujung membulat,
 * tanpa legenda (judul widget sudah menyebut isinya), tooltip saat diarahkan kursor.
 * Abstract → tidak ikut ditemukan otomatis sebagai widget.
 */
abstract class GrafikBatang extends ChartWidget
{
    use MemakaiRentangDasbor;

    private const WARNA = '#257de0';

    private const WARNA_HOVER = '#1b64be';

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '300px';

    /** @return array<string, int> label => jumlah */
    abstract protected function nilai(): array;

    protected function mendatar(): bool
    {
        return false;
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $nilai = $this->nilai();

        return [
            'labels' => array_keys($nilai),
            'datasets' => [[
                'label' => 'Permohonan',
                'data' => array_values($nilai),
                'backgroundColor' => self::WARNA,
                'hoverBackgroundColor' => self::WARNA_HOVER,
                'borderWidth' => 0,
                'borderRadius' => 4,
                'maxBarThickness' => 32,
            ]],
        ];
    }

    protected function getOptions(): array
    {
        $sumbuNilai = ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'border' => ['display' => false]];
        $sumbuLabel = ['grid' => ['display' => false]];

        return [
            'indexAxis' => $this->mendatar() ? 'y' : 'x',
            'plugins' => ['legend' => ['display' => false]],
            'interaction' => ['mode' => 'index', 'intersect' => false],
            'scales' => $this->mendatar()
                ? ['x' => $sumbuNilai, 'y' => $sumbuLabel]
                : ['x' => $sumbuLabel, 'y' => $sumbuNilai],
        ];
    }

    /** Teks untuk pembaca layar: angka grafik dalam bentuk daftar. */
    public function getChartAssistiveContent(): string
    {
        return collect($this->nilai())->map(fn (int $n, string $label) => "{$label}: {$n}")->implode('; ');
    }
}
