<?php

namespace App\Filament\Widgets;

use App\Enums\StatusVerifikasi;
use App\Filament\Widgets\Concerns\MemakaiRentangDasbor;
use App\Support\Rekap\RekapBulanan;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Kartu angka status verifikasi (dasar sama dengan Rekap Bulanan). */
class StatistikVerifikasi extends StatsOverviewWidget
{
    use MemakaiRentangDasbor;

    protected static ?int $sort = 1;

    /** Tidak memuat ulang otomatis tiap 5 detik — hemat beban server hosting. */
    protected ?string $pollingInterval = null;

    protected function getHeading(): ?string
    {
        return 'Status verifikasi';
    }

    protected function getDescription(): ?string
    {
        return 'Belum verifikasi = semua yang masih menunggu saat ini. Lainnya = diverifikasi '.$this->labelRentang().'.';
    }

    protected function getColumns(): int|array
    {
        return ['md' => 3, 'xl' => 5];
    }

    protected function getStats(): array
    {
        $r = RekapBulanan::rentang(...$this->rentang());

        $stat = [
            Stat::make('Belum verifikasi', self::angka($r['belum']))
                ->icon(Heroicon::OutlinedClock)
                ->description('menunggu verifikator'),
        ];
        $ikon = [
            'ok' => Heroicon::OutlinedCheckCircle,
            'tolak' => Heroicon::OutlinedXCircle,
            'batal' => Heroicon::OutlinedMinusCircle,
            'jangan_proses' => Heroicon::OutlinedNoSymbol,
        ];
        foreach (RekapBulanan::KOLOM_STATUS as $kunci => $status) {
            /** @var StatusVerifikasi $status */
            $stat[] = Stat::make($status->getLabel(), self::angka($r[$kunci]))
                ->icon($ikon[$kunci])
                ->description('menurut tgl verifikasi');
        }

        return $stat;
    }
}
