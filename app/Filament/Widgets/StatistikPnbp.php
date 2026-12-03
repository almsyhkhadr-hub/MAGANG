<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Rekap\HalamanRekapPnbp;
use App\Filament\Widgets\Concerns\MemakaiRentangDasbor;
use App\Support\Rekap\RekapBulanan;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** SMKHP tercetak belum/sudah bayar menurut tanggal terbit (keputusan 17). */
class StatistikPnbp extends StatsOverviewWidget
{
    use MemakaiRentangDasbor;

    protected static ?int $sort = 2;

    protected ?string $pollingInterval = null;

    protected function getHeading(): ?string
    {
        return 'SMKHP tercetak & PNBP';
    }

    protected function getDescription(): ?string
    {
        return 'SMKHP dengan tanggal terbit '.$this->labelRentang().'.';
    }

    protected function getColumns(): int|array
    {
        return ['md' => 3];
    }

    protected function getStats(): array
    {
        $r = RekapBulanan::rentang(...$this->rentang());
        $url = HalamanRekapPnbp::getUrl();

        return [
            Stat::make('SMKHP tercetak', self::angka($r['tercetak_belum_bayar'] + $r['tercetak_sudah_bayar']))
                ->icon(Heroicon::OutlinedPrinter)
                ->description('lihat Rekap PNBP')->url($url),
            Stat::make('Belum terbayar', self::angka($r['tercetak_belum_bayar']))
                ->icon(Heroicon::OutlinedExclamationCircle)
                ->description('PNBP belum dibayar'),
            Stat::make('Sudah terbayar', self::angka($r['tercetak_sudah_bayar']))
                ->icon(Heroicon::OutlinedBanknotes)
                ->description('PNBP lunas'),
        ];
    }
}
