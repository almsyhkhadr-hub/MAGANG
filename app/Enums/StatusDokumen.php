<?php

namespace App\Enums;

use App\Models\Permohonan;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Status dokumen (kolom A "STATUS DOKUMEN (OTOMATIS)"). Tidak pernah diisi manual:
 * dihitung dari isian tahap setiap kali permohonan disimpan (lihat Permohonan::booted).
 */
enum StatusDokumen: string implements HasColor, HasLabel
{
    case Ditolak = 'DITOLAK';
    case Batal = 'BATAL';
    case JanganProses = 'JANGAN_PROSES';
    case ProsesVerifikasi = 'PROSES_VERIFIKASI';
    case LanjutInput23 = 'LANJUT_INPUT_2_3';
    case LanjutCetak = 'LANJUT_CETAK';
    case LanjutBayar = 'LANJUT_BAYAR';
    case Selesai = 'SELESAI';

    /** Aturan dicek berurutan, sama seperti rumus kolom A di Excel. */
    public static function hitung(Permohonan $p): self
    {
        return match (true) {
            $p->status_verifikasi === StatusVerifikasi::Tolak => self::Ditolak,
            $p->status_verifikasi === StatusVerifikasi::Batal => self::Batal,
            $p->status_verifikasi === StatusVerifikasi::JanganProses => self::JanganProses,
            $p->status_verifikasi === null => self::ProsesVerifikasi,
            $p->status_pnbp === StatusPnbp::SudahTerbayar => self::Selesai,
            $p->status_cetak !== StatusCetak::SiapCetak => self::LanjutInput23,
            $p->status_hc_dicetak !== StatusHcDicetak::SudahTercetak => self::LanjutCetak,
            default => self::LanjutBayar,
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Ditolak => 'Ditolak',
            self::Batal => 'Batal',
            self::JanganProses => 'Jangan Proses',
            self::ProsesVerifikasi => 'Proses Verifikasi',
            self::LanjutInput23 => 'Lanjut Input 2 dan 3',
            self::LanjutCetak => 'Lanjut Proses Cetak',
            self::LanjutBayar => 'Lanjut Proses Bayar',
            self::Selesai => 'Selesai',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Ditolak, self::Batal, self::JanganProses => 'gray',
            self::ProsesVerifikasi => 'warning',
            self::LanjutInput23 => 'info',
            self::LanjutCetak => 'purple',
            self::LanjutBayar => 'orange',
            self::Selesai => 'success',
        };
    }
}
