<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Hasil verifikasi (kolom K "STATUS"). Kosong = belum diverifikasi. */
enum StatusVerifikasi: string implements HasColor, HasLabel
{
    case Ok = 'OK';
    case Tolak = 'TOLAK';
    case Batal = 'BATAL';
    case JanganProses = 'JANGAN_PROSES';

    public function getLabel(): string
    {
        return match ($this) {
            self::Ok => 'OK',
            self::Tolak => 'Tolak',
            self::Batal => 'Batal',
            self::JanganProses => 'Jangan Proses',
        };
    }

    public function getColor(): string
    {
        return $this === self::Ok ? 'success' : 'gray';
    }

    /** Status yang menghentikan proses (permohonan tidak dilanjutkan). */
    public static function berhenti(): array
    {
        return [self::Tolak, self::Batal, self::JanganProses];
    }
}
