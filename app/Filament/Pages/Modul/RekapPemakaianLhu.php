<?php

namespace App\Filament\Pages\Modul;

use App\Filament\Resources\Lhu\LhuResource;
use App\Filament\Support\AksiEkspor;
use App\Models\Lhu;
use App\Models\Permohonan;
use App\Support\Ekspor\KolomEkspor;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use UnitEnum;

/**
 * Rekap pemakaian LHU Januari–Desember untuk satu tahun (pengganti kolom AU–BF sheet LHU,
 * yang rumusnya dulu membaca sheet bulan yang salah). Angka dihitung langsung dari permohonan.
 */
class RekapPemakaianLhu extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|UnitEnum|null $navigationGroup = 'Modul';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static ?string $navigationLabel = 'Pemakaian LHU per Bulan';

    protected static ?string $title = 'Pemakaian LHU per Bulan';

    protected static ?string $slug = 'lhu-pemakaian';

    protected function getHeaderActions(): array
    {
        return [
            AksiEkspor::make('Pemakaian LHU per Bulan', fn (): array => $this->kolomEkspor(), ['labLhu', 'upi']),
        ];
    }

    /** @return list<KolomEkspor> */
    private function kolomEkspor(): array
    {
        $tahun = (string) $this->tahunTerpilih();
        $bulan = collect(range(1, 12))->map(fn (int $b) => KolomEkspor::bulat(
            strtoupper(Carbon::create(2000, $b, 1)->translatedFormat('F')), fn (Lhu $l) => $l->{"bulan_{$b}"}, "Jumlah pemakaian {$tahun}"))->all();

        return [
            KolomEkspor::teks('NOMOR LHU', fn (Lhu $l) => $l->nomor_lhu, lebar: 32),
            KolomEkspor::teks('LAB', fn (Lhu $l) => $l->labLhu?->nama, lebar: 10),
            KolomEkspor::teks('NAMA UPI', fn (Lhu $l) => $l->upi?->nama, lebar: 35),
            ...$bulan,
            KolomEkspor::bulat('TOTAL', fn (Lhu $l) => $l->total_tahun, "Jumlah pemakaian {$tahun}"),
            KolomEkspor::bulat('JUMLAH PO', fn (Lhu $l) => $l->jumlah_po),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        $kolomBulan = collect(range(1, 12))->map(fn (int $b) => TextColumn::make("bulan_{$b}")
            ->label(Carbon::create(2000, $b, 1)->translatedFormat('M'))
            ->alignCenter()->sortable()
            ->formatStateUsing(fn ($state): string => $state ? (string) $state : '·'))->all();

        return $table
            ->query(Lhu::query()->with(['labLhu', 'upi']))
            ->modifyQueryUsing(fn (Builder $query) => $this->tambahHitungan($query))
            ->columns([
                TextColumn::make('nomor_lhu')->label('Nomor LHU')->searchable()->wrap()->placeholder('Belum terbit'),
                TextColumn::make('labLhu.nama')->label('Lab'),
                TextColumn::make('upi.nama')->label('UPI')->searchable()->wrap()->limit(30),
                ...$kolomBulan,
                TextColumn::make('total_tahun')->label('Total')->alignCenter()->sortable()->weight('bold'),
                TextColumn::make('jumlah_po')->label('Jumlah PO')->alignCenter()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('tahun')->label('Tahun (periode permohonan)')
                    ->options(fn (): array => $this->opsiTahun())
                    ->default((string) now()->year)
                    ->selectablePlaceholder(false)
                    ->query(fn (Builder $query, array $data) => $query->whereHas('permohonanTerhitung',
                        fn (Builder $p) => $p->whereYear('periode', (int) ($data['value'] ?: now()->year)))),
            ], layout: FiltersLayout::AboveContent)
            ->defaultSort('total_tahun', 'desc')
            ->recordUrl(fn (Lhu $record): string => LhuResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('Belum ada pemakaian LHU pada tahun ini');
    }

    private function tahunTerpilih(): int
    {
        return (int) ($this->getTableFilterState('tahun')['value'] ?? null) ?: now()->year;
    }

    /** 13 subquery hitung (Jan–Des + total) untuk tahun terpilih; tetap satu query ke database. */
    private function tambahHitungan(Builder $query): Builder
    {
        $tahun = $this->tahunTerpilih();
        $hitung = ['permohonanTerhitung as total_tahun' => fn (Builder $p) => $p->whereYear('periode', $tahun)];
        foreach (range(1, 12) as $b) {
            $hitung["permohonanTerhitung as bulan_{$b}"] = fn (Builder $p) => $p->whereYear('periode', $tahun)->whereMonth('periode', $b);
        }

        return $query->withCount($hitung);
    }

    /** @return array<string, string> */
    private function opsiTahun(): array
    {
        return Permohonan::query()->whereNotNull('lhu_id')
            ->selectRaw('DISTINCT YEAR(periode) AS tahun')->toBase()->pluck('tahun')
            ->push(now()->year)->map(fn ($t) => (string) $t)->unique()->sortDesc()
            ->mapWithKeys(fn (string $t) => [$t => $t])->all();
    }
}
