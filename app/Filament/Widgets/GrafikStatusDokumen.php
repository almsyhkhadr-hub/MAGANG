<?php

namespace App\Filament\Widgets;

use App\Enums\StatusDokumen;
use App\Models\Permohonan;

/** Posisi permohonan saat ini (status dokumen), untuk permohonan yang diajukan dalam rentang. */
class GrafikStatusDokumen extends GrafikBatang
{
    protected static ?int $sort = 4;

    protected ?string $heading = 'Status dokumen';

    /** Urutan alur kerja, lalu yang berhenti. */
    private const URUTAN = [
        StatusDokumen::ProsesVerifikasi, StatusDokumen::LanjutInput23, StatusDokumen::LanjutCetak,
        StatusDokumen::LanjutBayar, StatusDokumen::Selesai,
        StatusDokumen::Ditolak, StatusDokumen::Batal, StatusDokumen::JanganProses,
    ];

    public function getDescription(): string
    {
        return 'Permohonan bertanggal '.$this->labelRentang().', menurut status saat ini.';
    }

    protected function mendatar(): bool
    {
        return true;
    }

    protected function nilai(): array
    {
        [$dari, $sampai] = $this->rentang();

        $jumlah = Permohonan::query()
            ->whereBetween('tanggal_permohonan', [$dari->toDateString(), $sampai->toDateString()])
            ->selectRaw('status_dokumen, COUNT(*) AS jumlah')->groupBy('status_dokumen')
            ->toBase()->pluck('jumlah', 'status_dokumen');

        return collect(self::URUTAN)
            ->mapWithKeys(fn (StatusDokumen $s) => [$s->getLabel() => (int) ($jumlah[$s->value] ?? 0)])
            ->all();
    }
}
