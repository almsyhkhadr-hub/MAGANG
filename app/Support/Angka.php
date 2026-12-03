<?php

namespace App\Support;

/**
 * Membaca angka yang diketik gaya Indonesia ("13.940,50") maupun gaya komputer ("13940.50").
 * Di Excel lama banyak volume tersimpan sebagai teks ("25000 KGS", "2624,,00"); di web
 * isian seperti itu ditolak, bukan ditebak.
 */
class Angka
{
    /** @return float|null null jika teks bukan angka yang jelas */
    public static function urai(mixed $nilai): ?float
    {
        if (is_int($nilai) || is_float($nilai)) {
            return (float) $nilai;
        }
        $teks = str_replace([' ', "\u{00A0}"], '', (string) $nilai);
        if ($teks === '') {
            return null;
        }

        // 13.940,50  |  13940,5  → koma = desimal, titik = pemisah ribuan
        if (preg_match('/^\d{1,3}(\.\d{3})*(,\d+)?$/', $teks) || preg_match('/^\d+(,\d+)?$/', $teks)) {
            return (float) str_replace(['.', ','], ['', '.'], $teks);
        }
        // 13940.50 → titik = desimal (hanya jika bukan pola ribuan "13.940")
        if (preg_match('/^\d+\.\d+$/', $teks) && ! preg_match('/^\d{1,3}\.\d{3}$/', $teks)) {
            return (float) $teks;
        }

        return null;
    }

    /** Jumlah angka di belakang koma/titik desimal pada teks yang diketik. */
    public static function jumlahDesimal(mixed $nilai): int
    {
        $angka = self::urai($nilai);
        if ($angka === null) {
            return 0;
        }
        $teks = rtrim(rtrim(number_format($angka, 6, '.', ''), '0'), '.');

        return str_contains($teks, '.') ? strlen(substr($teks, strpos($teks, '.') + 1)) : 0;
    }

    /** Format tampilan Indonesia: 13940.5 → "13.940,50". */
    public static function format(int|float|string|null $nilai, int $desimal = 2): ?string
    {
        return $nilai === null || $nilai === '' ? null : number_format((float) $nilai, $desimal, ',', '.');
    }
}
