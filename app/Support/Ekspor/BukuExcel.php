<?php

namespace App\Support\Ekspor;

use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menulis file .xlsx dengan OpenSpout lalu mengirimkannya ke browser.
 *
 * Kenapa tanpa queue: di shared hosting tidak ada queue worker. OpenSpout menulis baris demi
 * baris (streaming) sehingga ribuan baris tetap ringan, cukup dikerjakan langsung saat tombol ditekan.
 */
final class BukuExcel
{
    /**
     * @param  list<KolomEkspor>  $kolom
     * @param  iterable<mixed>  $baris  data (model Eloquent atau array), dibaca satu per satu
     * @param  list<string>  $keterangan  baris info di atas tabel, mis. judul & filter aktif
     */
    public static function unduh(string $namaFile, string $judulSheet, array $kolom, iterable $baris, array $keterangan = []): StreamedResponse
    {
        $path = self::tulis($judulSheet, $kolom, $baris, $keterangan);

        return response()->streamDownload(function () use ($path): void {
            readfile($path);
            @unlink($path);
        }, $namaFile, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * Tulis ke file sementara dan kembalikan path-nya (dipakai juga oleh test).
     *
     * @param  list<KolomEkspor>  $kolom
     * @param  iterable<mixed>  $baris
     * @param  list<string>  $keterangan
     */
    public static function tulis(string $judulSheet, array $kolom, iterable $baris, array $keterangan = []): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'simbulan-'.Str::uuid().'.xlsx';
        $adaGrup = collect($kolom)->contains(fn (KolomEkspor $k) => $k->grup !== null);
        $barisJudul = count($keterangan) + ($keterangan ? 1 : 0) + ($adaGrup ? 1 : 0) + 1;

        $options = new Options;
        foreach ($kolom as $i => $k) {
            $options->setColumnWidth($k->lebar, $i + 1);
        }
        if ($adaGrup) {
            foreach (self::rentangGrup($kolom) as [$awal, $akhir]) {
                if ($akhir > $awal) {
                    $options->mergeCells($awal, $barisJudul - 1, $akhir, $barisJudul - 1);
                }
            }
        }

        $writer = new Writer($options);
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName(mb_substr($judulSheet, 0, 31));
        $writer->getCurrentSheet()->setSheetView((new SheetView)->setFreezeRow($barisJudul + 1));

        $tebal = (new Style)->setFontBold();
        foreach ($keterangan as $i => $teks) {
            $writer->addRow(Row::fromValues([$teks], $i === 0 ? $tebal : null));
        }
        if ($keterangan) {
            $writer->addRow(Row::fromValues([]));
        }

        $judul = (new Style)->setFontBold()->setBackgroundColor('DDEBF7')->setShouldWrapText();
        if ($adaGrup) {
            $writer->addRow(Row::fromValues(self::barisGrup($kolom), $judul));
        }
        $writer->addRow(Row::fromValues(array_map(fn (KolomEkspor $k) => $k->judul, $kolom), $judul));

        $gayaKolom = [];
        foreach ($kolom as $i => $k) {
            $gayaKolom[$i] = match ($k->jenis) {
                KolomEkspor::TANGGAL => (new Style)->setFormat('dd/mm/yyyy'),
                KolomEkspor::ANGKA => (new Style)->setFormat('#,##0.00'),
                KolomEkspor::BULAT => (new Style)->setFormat('0'),
                default => null,
            };
        }

        $nomor = 0;
        foreach ($baris as $data) {
            $nomor++;
            $writer->addRow(Row::fromValuesWithStyles(
                array_map(fn (KolomEkspor $k) => $k->ambil($data, $nomor), $kolom),
                null,
                array_filter($gayaKolom),
            ));
        }

        $writer->close();

        return $path;
    }

    /** @param  list<KolomEkspor>  $kolom */
    private static function barisGrup(array $kolom): array
    {
        $hasil = [];
        $sebelumnya = null;
        foreach ($kolom as $k) {
            $hasil[] = $k->grup !== $sebelumnya ? $k->grup : null;
            $sebelumnya = $k->grup;
        }

        return $hasil;
    }

    /**
     * Rentang kolom (indeks 0) yang punya grup sama berurutan, untuk digabung (merge).
     *
     * @param  list<KolomEkspor>  $kolom
     * @return list<array{int, int}>
     */
    private static function rentangGrup(array $kolom): array
    {
        $rentang = [];
        foreach ($kolom as $i => $k) {
            $terakhir = array_key_last($rentang);
            if ($k->grup !== null && $terakhir !== null && $kolom[$rentang[$terakhir][1]]->grup === $k->grup && $rentang[$terakhir][1] === $i - 1) {
                $rentang[$terakhir][1] = $i;
            } elseif ($k->grup !== null) {
                $rentang[] = [$i, $i];
            }
        }

        return $rentang;
    }
}
