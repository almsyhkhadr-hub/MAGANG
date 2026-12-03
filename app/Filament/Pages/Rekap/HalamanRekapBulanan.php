<?php

namespace App\Filament\Pages\Rekap;

use App\Filament\Support\AksiEkspor;
use App\Models\Permohonan;
use App\Support\Ekspor\BukuExcel;
use App\Support\Ekspor\KolomEkspor;
use App\Support\Rekap\RekapBulanan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Rekap Bulanan — pengganti sheet "hitung SMKHP". Angkanya dihitung langsung dari tabel
 * permohonan setiap kali halaman dibuka, jadi tidak ada rumus per sheet yang bisa salah.
 * Tabel ini memakai data "custom" (array), bukan query Eloquent, karena barisnya adalah bulan.
 */
class HalamanRekapBulanan extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|UnitEnum|null $navigationGroup = 'Rekap';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?string $navigationLabel = 'Rekap Bulanan';

    protected static ?string $title = 'Rekap Bulanan';

    protected static ?string $slug = 'rekap/bulanan';

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        $angka = fn (string $nama, string $label) => TextColumn::make($nama)->label($label)->numeric()->alignEnd()
            ->weight(fn (array $record) => ($record['__key'] ?? null) === 'total' ? 'bold' : null);

        return $table
            ->records(fn (?array $filters): array => RekapBulanan::tahun(self::tahunDari($filters)))
            ->description('OK/Tolak/Batal/Jangan Proses dihitung menurut tanggal verifikasi; belum verifikasi menurut tanggal permohonan; '
                .'SMKHP tercetak menurut tanggal terbit.')
            ->columns([
                TextColumn::make('bulan')->label('Bulan')
                    ->weight(fn (array $record) => ($record['__key'] ?? null) === 'total' ? 'bold' : null),
                TextColumn::make('rentang')->label('Rentang tanggal')
                    ->state(fn (array $record): ?string => $record['dari'] ? $record['dari']->format('d/m/Y').' – '.$record['sampai']->format('d/m/Y') : null),
                ColumnGroup::make('Status verifikasi', [
                    $angka('belum', 'Belum verifikasi'),
                    $angka('ok', 'OK'),
                    $angka('tolak', 'Tolak'),
                    $angka('batal', 'Batal'),
                    $angka('jangan_proses', 'Jangan proses'),
                    $angka('jumlah', 'Jumlah'),
                ]),
                ColumnGroup::make('SMKHP tercetak', [
                    $angka('tercetak_belum_bayar', 'Belum bayar'),
                    $angka('tercetak_sudah_bayar', 'Sudah bayar'),
                    $angka('tercetak_total', 'Total'),
                ]),
            ])
            ->filters([
                SelectFilter::make('tahun')->label('Tahun')
                    ->options(fn (): array => self::opsiTahun())
                    ->default((string) now()->year)
                    ->selectablePlaceholder(false),
            ], layout: FiltersLayout::AboveContent)
            ->paginated(false);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ekspor_excel')->label('Ekspor Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->action(fn (): StreamedResponse => $this->ekspor()),
        ];
    }

    public function ekspor(): StreamedResponse
    {
        $tahun = self::tahunDari($this->tableFilters);
        $judul = "Rekap Bulanan {$tahun}";

        return BukuExcel::unduh(AksiEkspor::namaFile($judul), $judul, self::kolomEkspor(), RekapBulanan::tahun($tahun), AksiEkspor::keterangan($judul));
    }

    /** Kolom seperti sheet "hitung SMKHP" + blok SMKHP tercetak. @return list<KolomEkspor> */
    public static function kolomEkspor(): array
    {
        $angka = fn (string $kunci, string $judul, ?string $grup) => KolomEkspor::bulat($judul, fn (array $r) => $r[$kunci], $grup);

        return [
            KolomEkspor::teks('BULAN', fn (array $r) => $r['bulan'], lebar: 16),
            KolomEkspor::tanggal('DARI', fn (array $r) => $r['dari'], 'Rentang tanggal'),
            KolomEkspor::tanggal('SAMPAI', fn (array $r) => $r['sampai'], 'Rentang tanggal'),
            $angka('belum', 'BELUM VERIFIKASI', 'Status verifikasi'),
            $angka('ok', 'OK', 'Status verifikasi'),
            $angka('tolak', 'TOLAK', 'Status verifikasi'),
            $angka('batal', 'BATAL', 'Status verifikasi'),
            $angka('jangan_proses', 'JANGAN PROSES', 'Status verifikasi'),
            $angka('jumlah', 'JUMLAH', 'Status verifikasi'),
            $angka('tercetak_belum_bayar', 'TERCETAK BELUM BAYAR', 'SMKHP tercetak (tanggal terbit)'),
            $angka('tercetak_sudah_bayar', 'SUDAH BAYAR', 'SMKHP tercetak (tanggal terbit)'),
            $angka('tercetak_total', 'TOTAL', 'SMKHP tercetak (tanggal terbit)'),
        ];
    }

    private static function tahunDari(?array $filters): int
    {
        return (int) ($filters['tahun']['value'] ?? null) ?: now()->year;
    }

    /** @return array<string, string> */
    private static function opsiTahun(): array
    {
        return Permohonan::query()->selectRaw('DISTINCT YEAR(tanggal_permohonan) AS tahun')->toBase()->pluck('tahun')
            ->push(now()->year)->filter()->map(fn ($t) => (string) $t)->unique()->sortDesc()
            ->mapWithKeys(fn (string $t) => [$t => $t])->all();
    }
}
