<?php

namespace App\Support;

/**
 * Helper merapikan teks hasil ketikan/Excel: spasi ganda, spasi tak terlihat
 * (non-breaking space), tab, dan baris baru.
 */
class Teks
{
    /** Rapikan spasi: "  PT.  Java\nFish " → "PT. Java Fish". */
    public static function rapikan(?string $teks): ?string
    {
        if ($teks === null) {
            return null;
        }

        $teks = str_replace(["\u{00A0}", "\u{200B}", "\u{FEFF}"], ' ', $teks);
        $teks = preg_replace('/\s+/u', ' ', $teks) ?? $teks;
        $teks = trim($teks, " \"'");

        return $teks === '' ? null : $teks;
    }

    /** Kunci pencocokan: rapikan + huruf kecil, dipakai untuk mencegah data dobel. */
    public static function kunci(?string $teks): ?string
    {
        $rapi = self::rapikan($teks);

        return $rapi === null ? null : mb_strtolower($rapi);
    }
}
