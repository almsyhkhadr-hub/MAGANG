<?php

namespace App\Filament\Widgets;

use App\Models\Permohonan;

/** Jumlah permohonan per periode (bulan sheet), 12 bulan sampai bulan "Sampai tanggal". */
class GrafikPermohonanBulanan extends GrafikBatang
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Permohonan per bulan';

    public function getDescription(): string
    {
        [, $sampai] = $this->rentang();

        return '12 bulan sampai '.$sampai->translatedFormat('F Y').', menurut periode permohonan.';
    }

    protected function nilai(): array
    {
        [, $sampai] = $this->rentang();
        $akhir = $sampai->copy()->startOfMonth();
        $awal = $akhir->copy()->subMonths(11);

        $jumlah = Permohonan::query()
            ->whereBetween('periode', [$awal->toDateString(), $akhir->toDateString()])
            ->selectRaw('periode, COUNT(*) AS jumlah')->groupBy('periode')
            ->toBase()->pluck('jumlah', 'periode')
            ->mapWithKeys(fn ($n, $periode) => [substr((string) $periode, 0, 7) => (int) $n]);

        $hasil = [];
        for ($bulan = $awal->copy(); $bulan->lte($akhir); $bulan->addMonth()) {
            $hasil[$bulan->translatedFormat('M Y')] = $jumlah[$bulan->format('Y-m')] ?? 0;
        }

        return $hasil;
    }
}
