<?php

namespace Tests\Unit;

use App\Support\Angka;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AngkaTest extends TestCase
{
    public static function contoh(): array
    {
        return [
            'gaya Indonesia' => ['13.940,50', 13940.5],
            'ribuan tanpa desimal' => ['13.940', 13940.0],
            'jutaan' => ['1.234.567', 1234567.0],
            'koma desimal saja' => ['2624,5', 2624.5],
            'titik desimal' => ['13940.50', 13940.5],
            'bilangan bulat' => ['500', 500.0],
            'spasi' => [' 1.000 ', 1000.0],
            'teks satuan' => ['25000 KGS', null],
            'koma ganda' => ['2624,,00', null],
            'titik aneh' => ['4.838.40', null],
            'kosong' => ['', null],
        ];
    }

    #[DataProvider('contoh')]
    public function test_urai(string $teks, ?float $harapan): void
    {
        $this->assertSame($harapan, Angka::urai($teks));
    }

    public function test_format_dan_desimal(): void
    {
        $this->assertSame('13.940,50', Angka::format(13940.5));
        $this->assertSame('500.000', Angka::format(500000, 0));
        $this->assertNull(Angka::format(null));
        $this->assertSame(3, Angka::jumlahDesimal('1,234'));
        $this->assertSame(2, Angka::jumlahDesimal('1.000,25'));
    }
}
