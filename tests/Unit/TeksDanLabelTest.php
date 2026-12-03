<?php

namespace Tests\Unit;

use App\Models\BoxArsip;
use App\Models\KodeBlanko;
use App\Models\Pelabuhan;
use App\Services\ImportMaster\BacaExcel;
use App\Support\Teks;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Fungsi murni (tanpa database): merapikan teks dan mengurai label dari Excel. */
class TeksDanLabelTest extends TestCase
{
    public function test_rapikan_membuang_spasi_berlebih_dan_spasi_tak_terlihat(): void
    {
        $this->assertSame('PT. Java Fish', Teks::rapikan("  PT.\u{00A0} Java\n\tFish  "));
        $this->assertSame('CV Dua', Teks::rapikan('"CV Dua"'));
        $this->assertNull(Teks::rapikan("   \u{200B} "));
        $this->assertNull(Teks::rapikan(null));
        $this->assertSame('pt. java fish', Teks::kunci(' PT.  JAVA Fish '));
    }

    public static function labelPelabuhan(): array
    {
        return [
            'normal' => ['USSAV-SAVANNAH,US', ['kode' => 'USSAV', 'nama' => 'SAVANNAH,US']],
            'spasi & huruf kecil' => [' jptyo -  tokyo ', ['kode' => 'JPTYO', 'nama' => 'TOKYO']],
            'kode dengan angka' => ['US2GA-GARDEN CITY', ['kode' => 'US2GA', 'nama' => 'GARDEN CITY']],
            'tanpa kode' => ['SAVANNAH,GA,USA', null],
            'kode 4 huruf' => ['JPKB-KOBE', null],
            'nama kosong' => ['JPUKB-', null],
            'kosong' => ['', null],
        ];
    }

    #[DataProvider('labelPelabuhan')]
    public function test_urai_label_pelabuhan(string $teks, ?array $harapan): void
    {
        $this->assertSame($harapan, Pelabuhan::uraiLabel($teks));
    }

    public function test_urai_label_kode_blanko_dan_box(): void
    {
        $this->assertSame(['kode' => 'XA', 'keterangan' => 'Jerman'], KodeBlanko::uraiLabel('XA  ( Jerman)'));
        $this->assertNull(KodeBlanko::uraiLabel('XA Jerman'));

        $this->assertSame(['tahun' => 2026, 'nomor' => 10], BoxArsip::uraiLabel('2026.10'));
        $this->assertNull(BoxArsip::uraiLabel('26.1'));
        $this->assertNull(BoxArsip::uraiLabel('2026'));
    }

    public function test_huruf_kolom_excel_ke_indeks(): void
    {
        $this->assertSame(0, BacaExcel::kolom('A'));
        $this->assertSame(25, BacaExcel::kolom('Z'));
        $this->assertSame(26, BacaExcel::kolom('AA'));
        $this->assertSame(28, BacaExcel::kolom('ac'));
    }
}
