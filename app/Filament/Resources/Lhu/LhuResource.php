<?php

namespace App\Filament\Resources\Lhu;

use App\Filament\Pages\Modul\RekapPemakaianLhu;
use App\Filament\Resources\Lhu\Pages\DaftarLhu;
use App\Filament\Resources\Lhu\Pages\LihatLhu;
use App\Filament\Resources\Lhu\RelationManagers\PemakaianRelationManager;
use App\Models\LabLhu;
use App\Models\Lhu;
use App\Models\Permohonan;
use App\Support\Ekspor\KolomEkspor;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use UnitEnum;

/** Register LHU / Suket Cesium-137 (pengganti sheet "LHU Cesium-137"). */
class LhuResource extends Resource
{
    protected static ?string $model = Lhu::class;

    protected static ?string $slug = 'lhu';

    protected static string|UnitEnum|null $navigationGroup = 'Modul';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static ?string $navigationLabel = 'LHU Cesium-137';

    protected static ?string $modelLabel = 'LHU';

    protected static ?string $pluralModelLabel = 'LHU Cesium-137';

    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof Lhu ? ($record->nomor_lhu ?? 'LHU belum bernomor').' — '.$record->upi?->nama : 'LHU';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('nomor_lhu')->label('Nomor LHU/Suket')
                ->maxLength(60)->unique(ignoreRecord: true)
                ->requiredWith('tanggal_terbit')
                ->validationMessages(['required_with' => 'Nomor LHU wajib diisi bila tanggal terbit diisi.'])
                ->helperText('Kosongkan bila sampel sudah dikirim tetapi LHU belum terbit.'),
            Select::make('lab_lhu_id')->label('Lab penerbit')
                ->relationship('labLhu', 'nama', fn (Builder $query, ?Lhu $record) => self::aktifAtau($query, $record?->lab_lhu_id))
                ->preload()->required(),
            Select::make('upi_id')->label('UPI')
                ->relationship('upi', 'nama', fn (Builder $query, ?Lhu $record) => self::aktifAtau($query, $record?->upi_id))
                ->searchable()->preload()->required(),
            TextInput::make('asal_bahan_baku')->label('Asal bahan baku')
                ->maxLength(60)
                ->datalist(fn (): array => Lhu::query()->whereNotNull('asal_bahan_baku')->distinct()->orderBy('asal_bahan_baku')->pluck('asal_bahan_baku')->all())
                ->helperText('Mis. BWI (Banyuwangi), TRK (Tarakan).'),
            DatePicker::make('tanggal_pengantar')->label('Tanggal pengantar')->required()->default(now()),
            DatePicker::make('tanggal_terbit')->label('Tanggal terbit LHU')
                ->afterOrEqual('tanggal_pengantar')
                ->validationMessages(['after_or_equal' => 'Tanggal terbit tidak boleh sebelum tanggal pengantar.']),
            TextInput::make('jumlah_po')->label('Jumlah PO (kuota)')
                ->integer()->minValue(1)->maxValue(999)
                ->helperText('Rencana jumlah PO yang memakai LHU ini. Bila terlampaui, muncul peringatan (tidak memblokir).'),
            Repeater::make('sampel')->label('Kode sampel')
                ->relationship()
                ->simple(TextInput::make('kode_sampel')->required()->maxLength(150)->distinct())
                ->minItems(1)->defaultItems(1)->reorderable(false)
                ->addActionLabel('Tambah kode sampel')
                ->columnSpanFull(),
            Textarea::make('keterangan')->label('Keterangan')->rows(2)
                ->placeholder('Mis. "Memakai LHU BRIN RS-13"')
                ->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Data LHU')->columns(['md' => 3])->columnSpanFull()->schema([
                TextEntry::make('nomor_lhu')->label('Nomor LHU/Suket')->placeholder('Belum terbit'),
                TextEntry::make('labLhu.nama')->label('Lab penerbit'),
                TextEntry::make('upi.nama')->label('UPI'),
                TextEntry::make('tanggal_pengantar')->label('Tanggal pengantar')->date(),
                TextEntry::make('tanggal_terbit')->label('Tanggal terbit')->date()->placeholder('—'),
                TextEntry::make('asal_bahan_baku')->label('Asal bahan baku')->placeholder('—'),
                TextEntry::make('ringkasan_pemakaian')->label('Pemakaian / jumlah PO')
                    ->state(fn (Lhu $record): string => $record->ringkasanPemakaian())
                    ->color(fn (Lhu $record): ?string => $record->lewatKuota() ? 'danger' : null)
                    ->icon(fn (Lhu $record) => $record->lewatKuota() ? Heroicon::ExclamationTriangle : null),
                TextEntry::make('sampel.kode_sampel')->label('Kode sampel')->listWithLineBreaks()->bulleted()->columnSpan(['md' => 2]),
                TextEntry::make('keterangan')->label('Keterangan')->placeholder('—')->columnSpanFull(),
            ]),
            Section::make('Pemakaian per bulan')
                ->description('Dihitung dari periode permohonan. Permohonan Tolak/Batal/Jangan Proses tidak dihitung.')
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('per_bulan')->hiddenLabel()
                        ->state(fn (Lhu $record): HtmlString => self::tabelPerBulan($record)),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['labLhu', 'upi', 'sampel'])->denganPemakaian())
            ->columns([
                TextColumn::make('nomor_lhu')->label('Nomor LHU')->searchable()->sortable()->wrap()
                    ->placeholder('Belum terbit'),
                TextColumn::make('labLhu.nama')->label('Lab'),
                TextColumn::make('upi.nama')->label('UPI')->searchable()->wrap()->limit(40),
                TextColumn::make('sampel.kode_sampel')->label('Kode sampel')->searchable()
                    ->listWithLineBreaks()->limitList(2)->expandableLimitedList()->wrap(),
                TextColumn::make('asal_bahan_baku')->label('Asal')->toggleable(),
                TextColumn::make('tanggal_pengantar')->label('Tgl pengantar')->date()->sortable(),
                TextColumn::make('tanggal_terbit')->label('Tgl terbit')->date()->sortable()->placeholder('—'),
                TextColumn::make('pemakaian_count')->label('Pemakaian')
                    ->state(fn (Lhu $record): string => $record->ringkasanPemakaian())
                    ->color(fn (Lhu $record): ?string => $record->lewatKuota() ? 'danger' : null)
                    ->icon(fn (Lhu $record) => $record->lewatKuota() ? Heroicon::ExclamationTriangle : null)
                    ->tooltip(fn (Lhu $record): ?string => $record->lewatKuota() ? 'Pemakaian melebihi jumlah PO' : null)
                    ->sortable(query: fn (Builder $query, string $direction) => $query->orderBy('pemakaian_count', $direction)),
                TextColumn::make('keterangan')->label('Keterangan')->limit(40)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('lab_lhu_id')->label('Lab')->options(fn (): array => LabLhu::query()->orderBy('nama')->pluck('nama', 'id')->all()),
                SelectFilter::make('upi_id')->label('UPI')->relationship('upi', 'nama')->searchable()->preload(),
                TernaryFilter::make('terbit')->label('Status LHU')
                    ->trueLabel('Sudah terbit (bernomor)')->falseLabel('Belum terbit')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('nomor_lhu'),
                        false: fn (Builder $query) => $query->whereNull('nomor_lhu'),
                    ),
                Filter::make('lewat_kuota')->label('Pemakaian melebihi jumlah PO')->toggle()
                    ->query(fn (Builder $query) => $query->whereNotNull('jumlah_po')
                        ->has('permohonanTerhitung', '>', DB::raw('lhu.jumlah_po'))),
            ])
            ->recordUrl(fn (Lhu $record): string => static::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make()->hiddenLabel()->tooltip('Detail'),
                EditAction::make()->hiddenLabel()->tooltip('Ubah'),
                DeleteAction::make()->hiddenLabel()->tooltip('Hapus'),
            ]);
    }

    /**
     * Kolom ekspor mengikuti sheet "LHU Cesium-137"; 12 slot aju/kontainer/PO diganti daftar
     * permohonan yang memakai LHU (dipisah titik koma).
     *
     * @return list<KolomEkspor>
     */
    public static function kolomEkspor(): array
    {
        $pemakai = fn (string $kolom) => fn (Lhu $l) => $l->permohonanTerhitung->pluck($kolom)->filter()->implode('; ') ?: null;

        return [
            KolomEkspor::bulat('NO.URUT', fn (Lhu $l, int $n) => $n),
            KolomEkspor::teks('NOMOR LHU', fn (Lhu $l) => $l->nomor_lhu, lebar: 32),
            KolomEkspor::tanggal('TGL PENGANTAR', fn (Lhu $l) => $l->tanggal_pengantar),
            KolomEkspor::tanggal('TGL TERBIT LHU', fn (Lhu $l) => $l->tanggal_terbit),
            KolomEkspor::teks('NAMA UPI', fn (Lhu $l) => $l->upi?->nama, lebar: 35),
            KolomEkspor::teks('LAB', fn (Lhu $l) => $l->labLhu?->nama, lebar: 10),
            KolomEkspor::teks('KODE SAMPEL', fn (Lhu $l) => $l->sampel->pluck('kode_sampel')->implode('; '), lebar: 40),
            KolomEkspor::teks('ASAL BAHAN BAKU', fn (Lhu $l) => $l->asal_bahan_baku, lebar: 12),
            KolomEkspor::bulat('JUMLAH PO', fn (Lhu $l) => $l->jumlah_po),
            KolomEkspor::bulat('PEMAKAIAN', fn (Lhu $l) => $l->permohonanTerhitung->count()),
            KolomEkspor::teks('NO. AJU SMKHP', $pemakai('nomor_aju'), lebar: 30),
            KolomEkspor::teks('NO. KONTAINER', $pemakai('nomor_kontainer'), lebar: 30),
            KolomEkspor::teks('NO. PO', $pemakai('nomor_po'), lebar: 30),
            KolomEkspor::teks('KETERANGAN', fn (Lhu $l) => $l->keterangan, lebar: 30),
        ];
    }

    public static function getRelations(): array
    {
        return [
            PemakaianRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => DaftarLhu::route('/'),
            'view' => LihatLhu::route('/{record}'),
        ];
    }

    /** Tautan ke rekap pemakaian per bulan (dipakai tombol di daftar LHU). */
    public static function urlRekap(): string
    {
        return RekapPemakaianLhu::getUrl();
    }

    private static function aktifAtau(Builder $query, ?int $idTerpilih): Builder
    {
        $tabel = $query->getModel()->getTable();

        return $query->where(fn (Builder $q) => $q->where("{$tabel}.aktif", true)
            ->when($idTerpilih, fn (Builder $q) => $q->orWhere("{$tabel}.id", $idTerpilih)));
    }

    /** Tabel kecil Tahun × Jan–Des untuk satu LHU (pengganti kolom AU–BF di Excel). */
    private static function tabelPerBulan(Lhu $lhu): HtmlString
    {
        $baris = Permohonan::query()->terhitungPemakaianLhu()->where('lhu_id', $lhu->getKey())
            ->selectRaw('YEAR(periode) AS tahun, MONTH(periode) AS bulan, COUNT(*) AS jumlah')
            ->groupByRaw('YEAR(periode), MONTH(periode)')
            ->toBase()->get();

        if ($baris->isEmpty()) {
            return new HtmlString('<em>Belum dipakai permohonan mana pun.</em>');
        }

        $sel = 'padding:.25rem .5rem;border:1px solid rgba(127,127,127,.25);text-align:center';
        $kepala = '<th style="'.$sel.'">Tahun</th>';
        foreach (range(1, 12) as $b) {
            $kepala .= '<th style="'.$sel.'">'.e(Carbon::create(2000, $b, 1)->translatedFormat('M')).'</th>';
        }
        $kepala .= '<th style="'.$sel.'">Total</th>';

        $isi = $baris->groupBy('tahun')->sortKeys()->map(function ($perTahun, $tahun) use ($sel): string {
            $perBulan = $perTahun->pluck('jumlah', 'bulan');
            $sel2 = collect(range(1, 12))->map(fn (int $b) => '<td style="'.$sel.'">'.($perBulan[$b] ?? '·').'</td>')->implode('');

            return '<tr><td style="'.$sel.'"><strong>'.e((string) $tahun).'</strong></td>'.$sel2
                .'<td style="'.$sel.'"><strong>'.$perBulan->sum().'</strong></td></tr>';
        })->implode('');

        return new HtmlString('<div style="overflow-x:auto"><table style="border-collapse:collapse;font-size:.875rem">'
            .'<thead><tr>'.$kepala.'</tr></thead><tbody>'.$isi.'</tbody></table></div>');
    }
}
