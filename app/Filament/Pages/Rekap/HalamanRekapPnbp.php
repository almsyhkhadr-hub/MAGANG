<?php

namespace App\Filament\Pages\Rekap;

use App\Enums\StatusHcDicetak;
use App\Enums\StatusPnbp;
use App\Enums\Tahap;
use App\Filament\Resources\Permohonan\PermohonanResource;
use App\Filament\Resources\Permohonan\Schemas\FormTahap;
use App\Filament\Resources\Permohonan\Tables\TabelPermohonan;
use App\Filament\Support\AksiEkspor;
use App\Models\Permohonan;
use App\Support\Ekspor\KolomEkspor;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use UnitEnum;

/**
 * Rekap PNBP — pengganti blok "SMKHP tercetak belum/sudah bayar" di sheet bulanan.
 * Isinya SMKHP yang sudah tercetak, disaring menurut TANGGAL TERBIT (keputusan 17).
 */
class HalamanRekapPnbp extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|UnitEnum|null $navigationGroup = 'Rekap';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'Rekap PNBP';

    protected static ?string $title = 'Rekap PNBP SMKHP Tercetak';

    protected static ?string $slug = 'rekap/pnbp';

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Permohonan::query()->where('status_hc_dicetak', StatusHcDicetak::SudahTercetak))
            ->modifyQueryUsing(fn (Builder $query) => $query->with(TabelPermohonan::RELASI))
            ->description(fn (): string => $this->ringkasan())
            ->columns(TabelPermohonan::pilih([
                'tanggal_terbit_smkhp', 'nomor_aju', 'upi.nama', 'negara.nama',
                'nomor_seri_hc', 'noref_lengkap', 'status_pnbp', 'tanggal_cetak_smkhp',
            ]))
            ->filters([
                Filter::make('tanggal_terbit')
                    ->schema([
                        Grid::make(2)->schema([
                            DatePicker::make('dari')->label('Tgl terbit dari')->default(fn (): string => today()->startOfMonth()->toDateString()),
                            DatePicker::make('sampai')->label('sampai')->default(fn (): string => today()->toDateString()),
                        ]),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['dari'] ?? null, fn (Builder $q, $tgl) => $q->whereDate('tanggal_terbit_smkhp', '>=', $tgl))
                        ->when($data['sampai'] ?? null, fn (Builder $q, $tgl) => $q->whereDate('tanggal_terbit_smkhp', '<=', $tgl)))
                    ->indicateUsing(function (array $data): ?string {
                        $dari = filled($data['dari'] ?? null) ? Carbon::parse($data['dari'])->format('d/m/Y') : null;
                        $sampai = filled($data['sampai'] ?? null) ? Carbon::parse($data['sampai'])->format('d/m/Y') : null;

                        return ($dari || $sampai) ? 'Tgl terbit: '.($dari ?? '…').' – '.($sampai ?? '…') : null;
                    })
                    ->columnSpan(2),
                // PNBP otomatis "Belum Terbayar" begitu HC Sudah Tercetak, jadi tidak ada yang kosong.
                SelectFilter::make('status_pnbp')->label('Status PNBP')->options(StatusPnbp::class),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->defaultSort(fn (Builder $query) => $query->orderBy('tanggal_terbit_smkhp')->orderBy('nomor_seri_hc'))
            ->recordActions([
                FormTahap::aksi(Tahap::Pnbp)->button(),
                Action::make('lihat')->label('Detail')->icon(Heroicon::OutlinedEye)->color('gray')
                    ->url(fn (Permohonan $record): string => PermohonanResource::getUrl('view', ['record' => $record])),
            ])
            ->paginated([25, 50, 100])
            ->emptyStateHeading('Tidak ada SMKHP tercetak')
            ->emptyStateDescription('Belum ada SMKHP tercetak dengan tanggal terbit di rentang ini.');
    }

    protected function getHeaderActions(): array
    {
        return [
            AksiEkspor::make('Rekap PNBP SMKHP Tercetak', self::kolomEkspor(...), ['upi', 'negara']),
        ];
    }

    /** "Belum terbayar 3 · Sudah terbayar 10 · Total 13" untuk data yang sedang disaring. */
    public function ringkasan(): string
    {
        $jumlah = $this->getFilteredTableQuery()->reorder()->toBase()
            ->selectRaw('status_pnbp, COUNT(*) AS jumlah')->groupBy('status_pnbp')
            ->pluck('jumlah', 'status_pnbp');

        $bagian = [
            'Belum terbayar '.(int) ($jumlah[StatusPnbp::BelumTerbayar->value] ?? 0),
            'Sudah terbayar '.(int) ($jumlah[StatusPnbp::SudahTerbayar->value] ?? 0),
        ];
        $kosong = (int) $jumlah->filter(fn ($n, $status) => blank($status))->sum();
        if ($kosong > 0) {
            $bagian[] = 'Status PNBP belum diisi '.$kosong;
        }
        $bagian[] = 'Total '.(int) $jumlah->sum();

        return implode(' · ', $bagian);
    }

    /** @return list<KolomEkspor> */
    public static function kolomEkspor(): array
    {
        return [
            KolomEkspor::bulat('NO', fn (Permohonan $p, int $nomor) => $nomor),
            KolomEkspor::tanggal('TGL TERBIT', fn (Permohonan $p) => $p->tanggal_terbit_smkhp),
            KolomEkspor::teks('NO AJU', fn (Permohonan $p) => $p->nomor_aju.'/'.$p->tahun_aju, lebar: 12),
            KolomEkspor::teks('NAMA UPI', fn (Permohonan $p) => $p->upi?->nama, lebar: 40),
            KolomEkspor::teks('NEGARA TUJUAN', fn (Permohonan $p) => $p->negara?->nama),
            KolomEkspor::teks('NO SERI HC', fn (Permohonan $p) => $p->nomor_seri_hc, lebar: 12),
            KolomEkspor::teks('NO REFERENSI HC', fn (Permohonan $p) => $p->noref_lengkap, lebar: 24),
            KolomEkspor::teks('STATUS PNBP', fn (Permohonan $p) => $p->status_pnbp, lebar: 16),
            KolomEkspor::tanggal('TGL CETAK', fn (Permohonan $p) => $p->tanggal_cetak_smkhp),
        ];
    }
}
