<?php

namespace App\Filament\Resources\Permohonan\Tables;

use App\Enums\Izin;
use App\Enums\StatusCetak;
use App\Enums\StatusDokumen;
use App\Enums\StatusVerifikasi;
use App\Models\Permohonan;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Grid;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/** Kolom & filter tabel permohonan, dipakai di "Semua Permohonan" dan halaman antrian. */
class TabelPermohonan
{
    /** Relasi yang selalu dimuat bersama tabel (menghindari query per baris). */
    public const RELASI = ['upi', 'negara', 'verifikator', 'pelabuhan', 'lhu.labLhu', 'kodeBlanko', 'boxArsip'];

    /** @return list<Column> */
    public static function kolom(): array
    {
        return [
            TextColumn::make('status_dokumen')->label('Status dokumen')->badge()->sortable(),
            TextColumn::make('periode')->label('Periode')->date('M Y')->sortable()->toggleable(),
            TextColumn::make('tanggal_permohonan')->label('Tgl permohonan')->date()->sortable(),
            TextColumn::make('nomor_aju')->label('No aju')->searchable()->sortable()
                ->description(fn (Permohonan $record): string => (string) $record->tahun_aju),
            TextColumn::make('upi.nama')->label('UPI')->searchable()->wrap()->limit(40),
            TextColumn::make('negara.nama')->label('Negara')->searchable()->toggleable(),
            TextColumn::make('tanggal_keberangkatan')->label('Tgl berangkat')->date()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('verifikator.nama')->label('Verifikator')->toggleable(),
            TextColumn::make('tanggal_verifikasi')->label('Tgl verifikasi')->date()->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('status_verifikasi')->label('Status verifikasi')->badge()->placeholder('Belum'),
            IconColumn::make('terkait_udang_usa')->label('Udang USA')->boolean()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('lhu.nomor_lhu')->label('No LHU')->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('nomor_po')->label('No PO')->searchable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('batas_submit')->label('Batas submit')->date()->sortable()
                ->color(fn (Permohonan $record): ?string => $record->lewat_batas_submit ? 'danger' : null)
                ->icon(fn (Permohonan $record) => $record->lewat_batas_submit ? 'heroicon-m-exclamation-triangle' : null)
                ->tooltip(fn (Permohonan $record): ?string => $record->lewat_batas_submit ? 'Lewat batas submit dan belum Siap Cetak' : null)
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('status_cek_cesium')->label('Cek Cesium')->badge()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('pelabuhan.label')->label('Pelabuhan')->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('produk')->label('Produk')->limit(30)->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('volume_netto_kg')->label('Volume (kg)')->numeric(2)->alignEnd()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('nilai_rp')->label('Nilai (Rp)')->numeric(2)->alignEnd()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('status_cetak')->label('Status cetak')->badge(),
            TextColumn::make('noref_lengkap')->label('No referensi HC')->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('nomor_seri_hc')->label('No seri HC')->searchable()->toggleable(isToggledHiddenByDefault: true)
                ->description(fn (Permohonan $record): ?string => $record->kodeBlanko?->label),
            TextColumn::make('tanggal_terbit_smkhp')->label('Tgl terbit')->date()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('tanggal_cetak_smkhp')->label('Tgl cetak')->date()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('status_hc_dicetak')->label('HC dicetak')->badge(),
            TextColumn::make('status_pnbp')->label('PNBP')->badge(),
            TextColumn::make('tanggal_ambil_hc')->label('Tgl ambil HC')->date()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('tanggal_arsip')->label('Tgl arsip')->date()->toggleable(isToggledHiddenByDefault: true)
                ->description(fn (Permohonan $record): ?string => $record->boxArsip ? 'Box '.$record->boxArsip->label : null),
        ];
    }

    /**
     * Ambil sebagian kolom (untuk halaman antrian), selalu tampil.
     *
     * @param  list<string>  $nama
     * @return list<Column>
     */
    public static function pilih(array $nama): array
    {
        $semua = collect(self::kolom())->keyBy(fn ($k) => $k->getName());

        return collect($nama)->map(fn (string $n) => $semua[$n]->toggleable(false))->all();
    }

    /** @return list<BaseFilter> */
    public static function filter(bool $denganPeriode = true): array
    {
        $filter = [];

        if ($denganPeriode) {
            // Pengganti "buka sheet bulan X": bawaannya bulan ini.
            $filter[] = SelectFilter::make('periode')->label('Periode (bulan)')
                ->options(fn (): array => self::opsiPeriodeTerpakai())
                ->default(today()->startOfMonth()->format('Y-m-d'));
        }

        $filter[] = SelectFilter::make('status_dokumen')->label('Status dokumen')->options(StatusDokumen::class)->multiple();
        $filter[] = SelectFilter::make('status_verifikasi')->label('Status verifikasi')
            ->options(['BELUM' => 'Belum verifikasi'] + collect(StatusVerifikasi::cases())->mapWithKeys(fn ($s) => [$s->value => $s->getLabel()])->all())
            ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                null, '' => $query,
                'BELUM' => $query->whereNull('status_verifikasi'),
                default => $query->where('status_verifikasi', $data['value']),
            });
        $filter[] = SelectFilter::make('upi_id')->label('UPI')->relationship('upi', 'nama')->searchable()->preload();
        $filter[] = SelectFilter::make('negara_id')->label('Negara')->relationship('negara', 'nama')->searchable()->preload();
        $filter[] = SelectFilter::make('verifikator_id')->label('Verifikator')
            ->relationship('verifikator', 'nama', fn (Builder $q) => $q->where('is_verifikator', true))->searchable()->preload();
        $filter[] = TernaryFilter::make('terkait_udang_usa')->label('Udang ke USA');
        $filter[] = Filter::make('lewat_batas_submit')->label('Lewat batas submit (belum Siap Cetak)')->toggle()
            ->query(fn (Builder $query) => $query->whereNotNull('batas_submit')->where('batas_submit', '<', today())
                ->where(fn (Builder $q) => $q->whereNull('status_cetak')->orWhere('status_cetak', '!=', StatusCetak::SiapCetak)));
        $filter[] = Filter::make('tanggal_permohonan')
            ->schema([
                Grid::make(2)->schema([
                    DatePicker::make('dari')->label('Tgl permohonan dari'),
                    DatePicker::make('sampai')->label('sampai'),
                ]),
            ])
            ->query(fn (Builder $query, array $data) => $query
                ->when($data['dari'] ?? null, fn (Builder $q, $tgl) => $q->whereDate('tanggal_permohonan', '>=', $tgl))
                ->when($data['sampai'] ?? null, fn (Builder $q, $tgl) => $q->whereDate('tanggal_permohonan', '<=', $tgl)))
            ->indicateUsing(function (array $data): ?string {
                $dari = filled($data['dari'] ?? null) ? Carbon::parse($data['dari'])->format('d/m/Y') : null;
                $sampai = filled($data['sampai'] ?? null) ? Carbon::parse($data['sampai'])->format('d/m/Y') : null;

                return ($dari || $sampai) ? 'Tgl permohonan: '.($dari ?? '…').' – '.($sampai ?? '…') : null;
            });
        $filter[] = TrashedFilter::make()->label('Permohonan dihapus')
            ->visible(fn (): bool => (bool) auth()->user()?->can(Izin::PermohonanHapus->value));

        return $filter;
    }

    /** Periode yang ada datanya + bulan ini, terbaru di atas. */
    public static function opsiPeriodeTerpakai(): array
    {
        return Permohonan::withTrashed()->select('periode')->distinct()->pluck('periode')
            ->push(today()->startOfMonth())
            ->map(fn ($p) => Carbon::parse($p)->startOfMonth())
            ->unique(fn (Carbon $p) => $p->format('Y-m'))
            ->sortDesc()
            ->mapWithKeys(fn (Carbon $p) => [$p->format('Y-m-d') => $p->translatedFormat('F Y')])
            ->all();
    }
}
