<?php

namespace App\Filament\Resources\PengembalianDraft;

use App\Filament\Resources\PengembalianDraft\Pages\DaftarPengembalianDraft;
use App\Filament\Resources\Permohonan\PermohonanResource;
use App\Filament\Support\PilihPermohonan;
use App\Models\PengembalianDraft;
use App\Models\Permohonan;
use App\Support\Ekspor\KolomEkspor;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use UnitEnum;

/** Pengembalian draft SMKHP (pengganti sheet "Pengembalian Draft"). */
class PengembalianDraftResource extends Resource
{
    protected static ?string $model = PengembalianDraft::class;

    protected static ?string $slug = 'pengembalian-draft';

    protected static string|UnitEnum|null $navigationGroup = 'Modul';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnLeft;

    protected static ?string $navigationLabel = 'Pengembalian Draft';

    protected static ?string $modelLabel = 'pengembalian draft';

    protected static ?string $pluralModelLabel = 'Pengembalian Draft';

    /** Isian yang paling sering di Excel (±800 dari 1.200 baris adalah "Revisi ETD"). */
    private const PERUBAHAN_UMUM = [
        'Revisi ETD', 'Revisi Kode Produksi dan ETD', 'Revisi ETD dan Nama Kapal', 'Revisi nama kapal',
        'Revisi Perubahan Alamat Consignee', 'Revisi no seal dan kontainer',
    ];

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components(self::isian(pilihPermohonan: true));
    }

    /**
     * @return list<Component>
     */
    public static function isian(bool $pilihPermohonan): array
    {
        return array_values(array_filter([
            $pilihPermohonan
                ? PilihPermohonan::make()->required()->live()
                    ->afterStateUpdated(fn (Set $set, $state) => $set('nomor_seri_blanko', Permohonan::query()->find($state)?->nomor_seri_hc))
                    ->columnSpanFull()
                : null,
            DatePicker::make('tanggal_pengembalian')->label('Tanggal pengembalian')->required()->default(now()),
            TextInput::make('nomor_seri_blanko')->label('No. seri blanko SMKHP')
                ->maxLength(20)
                ->helperText('Terisi otomatis dari permohonan bila sudah ada; boleh "Traces".'),
            TextInput::make('perubahan_data')->label('Perubahan data')
                ->required()->maxLength(255)
                ->datalist(fn (): array => self::saranPerubahan())
                ->columnSpanFull(),
            Textarea::make('keterangan')->label('Keterangan')->rows(2)
                ->placeholder('Mis. "Jangan disubmit USFDA dulu" atau "Bisa submit, sudah dikonfirmasi …"')
                ->columnSpanFull(),
        ]));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['permohonan.upi', 'dibuatOleh.pegawai']))
            ->columns([
                TextColumn::make('tanggal_pengembalian')->label('Tanggal')->date()->sortable(),
                TextColumn::make('permohonan.nomor_aju')->label('No aju')->searchable()
                    ->description(fn (PengembalianDraft $record): string => (string) $record->permohonan?->tahun_aju)
                    ->url(fn (PengembalianDraft $record): ?string => $record->permohonan
                        ? PermohonanResource::getUrl('view', ['record' => $record->permohonan]) : null),
                TextColumn::make('permohonan.upi.nama')->label('UPI')->searchable()->wrap()->limit(35),
                TextColumn::make('nomor_seri_blanko')->label('No seri blanko')->searchable()->placeholder('—'),
                TextColumn::make('perubahan_data')->label('Perubahan data')->searchable()->wrap(),
                TextColumn::make('keterangan')->label('Keterangan')->wrap()->limit(60)->placeholder('—'),
                TextColumn::make('dibuatOleh.name')->label('Petugas')
                    ->formatStateUsing(fn ($state, PengembalianDraft $record) => $record->dibuatOleh?->pegawai?->nama ?? $state)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('tanggal_pengembalian', 'desc')
            ->filters([
                SelectFilter::make('bulan')->label('Bulan')
                    ->options(fn (): array => self::opsiBulan())
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereBetween('tanggal_pengembalian', [
                            Carbon::parse($data['value'])->startOfMonth()->toDateString(),
                            Carbon::parse($data['value'])->endOfMonth()->toDateString(),
                        ])
                        : $query),
                Filter::make('ada_keterangan')->label('Hanya yang ada keterangan')->toggle()
                    ->query(fn (Builder $query) => $query->whereNotNull('keterangan')->where('keterangan', '!=', '')),
            ])
            ->recordActions([
                EditAction::make()->hiddenLabel()->tooltip('Ubah'),
                DeleteAction::make()->hiddenLabel()->tooltip('Hapus'),
            ]);
    }

    /** Kolom ekspor mengikuti sheet "Pengembalian Draft". @return list<KolomEkspor> */
    public static function kolomEkspor(): array
    {
        return [
            KolomEkspor::bulat('NO.', fn (PengembalianDraft $d, int $n) => $n),
            KolomEkspor::teks('NAMA UPI', fn (PengembalianDraft $d) => $d->permohonan?->upi?->nama, lebar: 35),
            KolomEkspor::tanggal('TANGGAL PENGEMBALIAN DRAFT', fn (PengembalianDraft $d) => $d->tanggal_pengembalian),
            KolomEkspor::teks('NO. AJU', fn (PengembalianDraft $d) => $d->permohonan?->nomor_aju, lebar: 10),
            KolomEkspor::teks('TAHUN AJU', fn (PengembalianDraft $d) => $d->permohonan?->tahun_aju, lebar: 10),
            KolomEkspor::teks('NO. SERI BLANKO SMKHP', fn (PengembalianDraft $d) => $d->nomor_seri_blanko, lebar: 14),
            KolomEkspor::teks('PERUBAHAN DATA', fn (PengembalianDraft $d) => $d->perubahan_data, lebar: 40),
            KolomEkspor::teks('KETERANGAN', fn (PengembalianDraft $d) => $d->keterangan, lebar: 40),
            KolomEkspor::teks('PETUGAS', fn (PengembalianDraft $d) => $d->dibuatOleh?->pegawai?->nama ?? $d->dibuatOleh?->name, lebar: 25),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => DaftarPengembalianDraft::route('/'),
        ];
    }

    /** @return list<string> */
    private static function saranPerubahan(): array
    {
        return PengembalianDraft::query()
            ->select('perubahan_data')->groupBy('perubahan_data')
            ->orderByRaw('COUNT(*) DESC')->limit(15)->pluck('perubahan_data')
            ->merge(self::PERUBAHAN_UMUM)->unique()->values()->all();
    }

    /** @return array<string, string> */
    private static function opsiBulan(): array
    {
        return PengembalianDraft::query()
            ->selectRaw("DISTINCT DATE_FORMAT(tanggal_pengembalian, '%Y-%m-01') AS bulan")->toBase()->pluck('bulan')
            ->push(today()->startOfMonth()->toDateString())->unique()->sortDesc()
            ->mapWithKeys(fn (string $b) => [$b => Carbon::parse($b)->translatedFormat('F Y')])->all();
    }
}
