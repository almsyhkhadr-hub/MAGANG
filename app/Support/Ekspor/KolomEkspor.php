<?php

namespace App\Support\Ekspor;

use BackedEnum;
use Closure;
use DateTimeInterface;
use Filament\Support\Contracts\HasLabel;

/**
 * Satu kolom di file Excel hasil ekspor: judul + cara mengambil nilainya dari satu baris data.
 * Jenis menentukan format sel: tanggal tampil dd/mm/yyyy, angka tetap angka (bisa dijumlah di Excel).
 */
final class KolomEkspor
{
    public const TEKS = 'teks';

    public const TANGGAL = 'tanggal';

    public const ANGKA = 'angka';

    public const BULAT = 'bulat';

    private function __construct(
        public readonly string $judul,
        public readonly Closure $nilai,
        public readonly string $jenis,
        public readonly ?string $grup,
        public readonly float $lebar,
    ) {}

    public static function teks(string $judul, Closure $nilai, ?string $grup = null, float $lebar = 18): self
    {
        return new self($judul, $nilai, self::TEKS, $grup, $lebar);
    }

    public static function tanggal(string $judul, Closure $nilai, ?string $grup = null): self
    {
        return new self($judul, $nilai, self::TANGGAL, $grup, 12);
    }

    public static function angka(string $judul, Closure $nilai, ?string $grup = null): self
    {
        return new self($judul, $nilai, self::ANGKA, $grup, 16);
    }

    public static function bulat(string $judul, Closure $nilai, ?string $grup = null): self
    {
        return new self($judul, $nilai, self::BULAT, $grup, 10);
    }

    /** Nilai siap tulis: enum → label, tanggal → DateTime, angka → float/int, sisanya teks. */
    public function ambil(mixed $baris, int $nomor): string|int|float|DateTimeInterface|null
    {
        $nilai = ($this->nilai)($baris, $nomor);

        return match (true) {
            $nilai === null || $nilai === '' => null,
            $nilai instanceof DateTimeInterface => $this->jenis === self::TANGGAL ? $nilai : $nilai->format('d/m/Y H:i'),
            $nilai instanceof HasLabel => (string) $nilai->getLabel(),
            $nilai instanceof BackedEnum => (string) $nilai->value,
            is_bool($nilai) => $nilai ? 'Ya' : 'Tidak',
            $this->jenis === self::ANGKA => (float) $nilai,
            $this->jenis === self::BULAT => (int) $nilai,
            default => (string) $nilai,
        };
    }
}
