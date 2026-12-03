<?php

namespace App\Services\ImportMaster;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use RuntimeException;
use ZipArchive;

/**
 * Pembaca file .xlsx berbasis OpenSpout (streaming): baris dibaca satu per satu,
 * jadi file SI-MBULAN 25 MB tidak dimuat utuh ke memori.
 */
class BacaExcel
{
    /**
     * Iterasi semua sheet: callback menerima (nama sheet, generator baris).
     * Setiap baris berupa [nomorBaris (mulai 1), array nilai per kolom (indeks mulai 0)].
     *
     * @param  callable(string, \Generator<int, array{int, array<int, mixed>}>): void  $perSheet
     */
    public static function tiapSheet(string $path, callable $perSheet): void
    {
        if (! is_file($path)) {
            throw new RuntimeException("File tidak ditemukan: {$path}");
        }

        $salinan = self::salinanTanpaFormatTanggal($path);

        $options = new Options;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true; // nomor baris tetap sama dengan di Excel

        $reader = new Reader($options);
        $reader->open($salinan);

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $perSheet($sheet->getName(), self::baris($sheet->getRowIterator()));
            }
        } finally {
            $reader->close();
            @unlink($salinan);
        }
    }

    /**
     * File SI-MBULAN berisi sel bertanggal rusak (mis. serial 6693727 di Okt26) yang membuat
     * OpenSpout berhenti dengan error. Import master tidak butuh tanggal, jadi kita baca dari
     * SALINAN sementara yang semua format angkanya dijadikan "General": tanggal terbaca sebagai
     * angka biasa dan tidak ada yang divalidasi. File asli tidak diubah.
     */
    private static function salinanTanpaFormatTanggal(string $path): string
    {
        $salinan = tempnam(sys_get_temp_dir(), 'simbulan_').'.xlsx';
        if (! copy($path, $salinan)) {
            throw new RuntimeException('Gagal membuat salinan sementara file Excel.');
        }

        $zip = new ZipArchive;
        if ($zip->open($salinan) !== true) {
            @unlink($salinan);
            throw new RuntimeException('File bukan .xlsx yang valid.');
        }

        $styles = $zip->getFromName('xl/styles.xml');
        if ($styles !== false) {
            $styles = preg_replace_callback(
                '#<cellXfs\b.*?</cellXfs>#s',
                fn ($m) => preg_replace('/\bnumFmtId="\d+"/', 'numFmtId="0"', $m[0]),
                $styles,
            );
            $zip->addFromString('xl/styles.xml', $styles);
        }
        $zip->close();

        return $salinan;
    }

    /** @return \Generator<int, array{int, array<int, mixed>}> */
    private static function baris(iterable $rows): \Generator
    {
        $nomor = 0;
        /** @var Row $row */
        foreach ($rows as $row) {
            $nomor++;
            yield [$nomor, array_map(self::nilai(...), $row->getCells())];
        }
    }

    /** Nilai sel; untuk sel berumus diambil hasil hitungan yang tersimpan di file. */
    private static function nilai(Cell $cell): mixed
    {
        return $cell instanceof FormulaCell ? $cell->getComputedValue() : $cell->getValue();
    }

    /** Ubah huruf kolom Excel ("AA") menjadi indeks mulai 0 (26). */
    public static function kolom(string $huruf): int
    {
        $indeks = 0;
        foreach (str_split(strtoupper($huruf)) as $c) {
            $indeks = $indeks * 26 + (ord($c) - 64);
        }

        return $indeks - 1;
    }
}
