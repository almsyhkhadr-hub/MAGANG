<?php

namespace App\Filament\Resources\Permohonan\Schemas;

use App\Enums\JenisJadwal;
use App\Enums\StatusCesium;
use App\Enums\StatusCetak;
use App\Enums\StatusHcDicetak;
use App\Enums\StatusPnbp;
use App\Enums\StatusVerifikasi;
use App\Enums\Tahap;
use App\Filament\Resources\MasterData\Pelabuhan\PelabuhanResource;
use App\Models\JadwalHarian;
use App\Models\Lhu;
use App\Models\Pegawai;
use App\Models\Pelabuhan;
use App\Models\Pengaturan;
use App\Models\Permohonan;
use App\Services\Permohonan\AturanTahap;
use App\Services\Permohonan\SimpanTahap;
use App\Support\Angka;
use BackedEnum;
use Closure;
use DateTimeInterface;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Form per tahap. Setiap form hanya berisi kolom tahap itu; kolom petugas & waktu
 * tidak ada di form karena diisi otomatis oleh SimpanTahap.
 */
class FormTahap
{
    /** @return list<Component> */
    public static function komponen(Tahap $tahap): array
    {
        return match ($tahap) {
            Tahap::Input1 => self::input1(),
            Tahap::Verifikasi => self::verifikasi(),
            Tahap::Scanning => self::scanning(),
            Tahap::Input2 => self::input2(),
            Tahap::Input3 => self::input3(),
            Tahap::Input5 => self::input5(),
            Tahap::Cetak => self::cetak(),
            Tahap::Pnbp => self::pnbp(),
            Tahap::Penyerahan => self::penyerahan(),
            Tahap::Arsip => self::arsip(),
        };
    }

    /**
     * Tombol "Isi <tahap>" yang membuka form tahap di jendela modal.
     * Dipakai di halaman detail permohonan dan di setiap halaman antrian.
     */
    public static function aksi(Tahap $tahap): Action
    {
        $alasan = fn (Permohonan $record): ?string => AturanTahap::alasanDitolak(auth()->user(), $record, $tahap);

        return Action::make('tahap_'.$tahap->value)
            ->label($tahap === Tahap::Input1 ? 'Ubah Input 1' : 'Isi '.$tahap->label())
            ->icon(self::ikon($tahap))
            ->visible(fn (): bool => (bool) auth()->user()?->can($tahap->izin()->value))
            ->disabled(fn (Permohonan $record): bool => $alasan($record) !== null)
            ->tooltip($alasan)
            ->modalHeading(fn (Permohonan $record): string => $tahap->label().' — Aju '.$record->nomor_aju.'/'.$record->tahun_aju)
            ->modalDescription(fn (Permohonan $record): string => $record->upi?->nama.' · '.$record->negara?->nama)
            ->modalWidth(Width::ThreeExtraLarge)
            ->modalSubmitActionLabel('Simpan')
            ->fillForm(fn (Permohonan $record): array => self::isiAwal($record, $tahap))
            ->schema(self::komponen($tahap))
            ->action(function (array $data, Permohonan $record, Action $action) use ($tahap): void {
                try {
                    app(SimpanTahap::class)->simpan($record, $tahap, $data, auth()->user());
                } catch (ValidationException|AuthorizationException $e) {
                    Notification::make()->danger()->title('Belum tersimpan')
                        ->body($e instanceof ValidationException ? collect($e->errors())->flatten()->implode(' ') : $e->getMessage())
                        ->send();
                    $action->halt();
                }

                Notification::make()->success()->title($tahap->label().' tersimpan.')->send();
            });
    }

    /** Isi awal form: nilai yang sudah ada + nilai bawaan yang wajar (mis. tanggal hari ini). */
    public static function isiAwal(Permohonan $p, Tahap $tahap): array
    {
        $data = [];
        foreach ($tahap->kolom() as $kolom) {
            $nilai = $p->getAttribute($kolom);
            $data[$kolom] = match (true) {
                $nilai instanceof BackedEnum => $nilai->value,
                $nilai instanceof DateTimeInterface => $nilai->format('Y-m-d'),
                in_array($kolom, ['volume_netto_kg', 'nilai_rp'], true) => Angka::format($nilai),
                default => $nilai,
            };
        }

        $hariIni = today()->format('Y-m-d');
        switch ($tahap) {
            case Tahap::Verifikasi:
                $data['tanggal_verifikasi'] ??= $hariIni;
                break;
            case Tahap::Scanning:
                $data['petugas_scanning'] = $p->petugasScanning()->pluck('pegawai.id')->all()
                    ?: array_filter([auth()->user()?->pegawai_id]);
                break;
            case Tahap::Input3:
                $data['tahun_referensi'] ??= (int) today()->format('Y');
                break;
            case Tahap::Input5:
                $data['tanggal_ambil_blanko'] ??= $hariIni;
                break;
            case Tahap::Arsip:
                $data['tanggal_arsip'] ??= $hariIni;
                $data['kode_arsip_id'] ??= $p->kode_blanko_id;
                break;
            default:
                break;
        }

        return $data;
    }

    // ------------------------------------------------------------------ form per tahap

    /** @return list<Component> */
    public static function input1(): array
    {
        return [
            Grid::make(['md' => 2])->schema([
                DatePicker::make('tanggal_permohonan')->label('Tanggal permohonan')
                    ->required()->default(now())->live(),
                TextInput::make('nomor_aju')->label('Nomor aju')
                    ->helperText('Maksimal 5 angka; nol di depan ditambahkan otomatis (9801 → 09801).')
                    ->required()->regex('/^\d{1,5}$/')
                    ->validationMessages(['regex' => 'Nomor aju berisi 1–5 angka.'])
                    ->rules([fn (Get $get, ?Permohonan $record): Closure => function (string $attribute, $value, Closure $fail) use ($get, $record): void {
                        $tahun = filled($get('tanggal_permohonan')) ? Carbon::parse($get('tanggal_permohonan'))->year : null;
                        if ($pesan = AturanTahap::cekNomorAju($value, $tahun, $record?->getKey())) {
                            $fail($pesan);
                        }
                    }]),
                Select::make('upi_id')->label('UPI')
                    ->relationship('upi', 'nama', fn (Builder $query, ?Permohonan $record) => self::aktifAtau($query, $record?->upi_id))
                    ->searchable()->preload()->required(),
                Select::make('negara_id')->label('Negara tujuan')
                    ->relationship('negara', 'nama', fn (Builder $query, ?Permohonan $record) => self::aktifAtau($query, $record?->negara_id))
                    ->searchable()->preload()->required(),
                DatePicker::make('tanggal_keberangkatan')->label('Tanggal keberangkatan')->required(),
                Select::make('verifikator_id')->label('Verifikator yang ditunjuk')
                    ->relationship('verifikator', 'nama', fn (Builder $query, ?Permohonan $record) => self::urutJadwal(
                        self::aktifAtau($query->where('is_verifikator', true), $record?->verifikator_id), JenisJadwal::Verifikator))
                    ->getOptionLabelFromRecordUsing(self::labelJadwal(JenisJadwal::Verifikator))
                    ->searchable()->preload()->required(),
                Select::make('periode')->label('Periode laporan')
                    ->options(fn (?Permohonan $record): array => self::opsiPeriode($record?->periode))
                    ->placeholder('Ikut bulan tanggal permohonan')
                    ->helperText('Bulan laporan tempat permohonan ini dihitung. Ubah hanya jika berbeda dengan bulan tanggal permohonan.'),
            ]),
        ];
    }

    /** @return list<Component> */
    private static function verifikasi(): array
    {
        return [
            Grid::make(['md' => 2])->schema([
                DatePicker::make('tanggal_verifikasi')->label('Tanggal verifikasi')->required(),
                Select::make('status_verifikasi')->label('Status')->options(StatusVerifikasi::class)->required(),
            ]),
            Toggle::make('terkait_udang_usa')->label('Terkait produk udang ke USA')->live(),
            Section::make('Produk udang ke USA')
                ->visible(fn (Get $get): bool => (bool) $get('terkait_udang_usa'))
                ->columns(['md' => 2])
                ->schema([
                    Select::make('lhu_id')->label('Nomor LHU/Suket Cesium')
                        ->helperText('Cari nomor LHU, nama UPI, atau kode sampel. LHU milik UPI ini tampil paling atas.')
                        ->searchable()->live()
                        ->getSearchResultsUsing(fn (string $search, ?Permohonan $record): array => Lhu::query()
                            ->with(['labLhu', 'upi'])->denganPemakaian()
                            ->whereNotNull('nomor_lhu')
                            ->where(fn (Builder $q) => $q->where('nomor_lhu', 'like', "%{$search}%")
                                ->orWhereHas('upi', fn (Builder $u) => $u->where('nama', 'like', "%{$search}%"))
                                ->orWhereHas('sampel', fn (Builder $s) => $s->where('kode_sampel', 'like', "%{$search}%")))
                            ->when($record?->upi_id, fn (Builder $q, $upi) => $q->orderByRaw('upi_id = ? DESC', [$upi]))
                            ->latest('id')->limit(50)->get()
                            ->mapWithKeys(fn (Lhu $l) => [$l->id => self::labelLhu($l)])->all())
                        ->getOptionLabelUsing(fn ($value): ?string => ($l = Lhu::query()->with(['labLhu', 'upi'])->find($value)) ? self::labelLhu($l) : null)
                        // Keputusan 14: kuota "Jumlah PO" hanya peringatan, tidak memblokir.
                        ->hint(fn (Get $get, ?Permohonan $record): ?string => self::peringatanKuota($get('lhu_id'), $record))
                        ->hintColor('warning')
                        ->hintIcon(fn (Get $get, ?Permohonan $record) => self::peringatanKuota($get('lhu_id'), $record) ? Heroicon::ExclamationTriangle : null),
                    TextInput::make('nomor_po')->label('Nomor PO')->maxLength(60)
                        ->rules([fn (?Permohonan $record): Closure => function (string $attribute, $value, Closure $fail) use ($record): void {
                            if ($pesan = AturanTahap::cekNomorPo($value, $record?->getKey())) {
                                $fail($pesan);
                            }
                        }]),
                    TextInput::make('nomor_kontainer')->label('Nomor kontainer')->maxLength(60),
                    Textarea::make('catatan_draft')->label('Cek draft SMKHP')
                        ->helperText('Isi jika ada kekurangan.')->rows(2)->columnSpanFull(),
                ]),
        ];
    }

    /** @return list<Component> */
    private static function scanning(): array
    {
        return [
            TextEntry::make('info_lhu')->label('LHU')
                ->state(fn (?Permohonan $record): string => $record?->lhu?->label ?? '—'),
            Select::make('petugas_scanning')->label('Petugas scanning')
                ->helperText('Boleh lebih dari satu orang.')
                ->multiple()->searchable()->required()
                ->options(fn (): array => Pegawai::query()->aktif()->orderBy('nama')->pluck('nama', 'id')->all()),
            Select::make('status_cek_cesium')->label('Status cek kesesuaian & kelengkapan')
                ->options(StatusCesium::class)->required(),
            Textarea::make('keterangan_scanning')->label('Keterangan')->rows(2),
        ];
    }

    /** @return list<Component> */
    private static function input2(): array
    {
        return [
            Toggle::make('semua_negara')->label('Tampilkan pelabuhan semua negara')
                ->helperText('Bawaan: hanya pelabuhan di negara tujuan permohonan ini.')
                ->dehydrated(false)->live(),
            Select::make('pelabuhan_id')->label('Pelabuhan tujuan')
                ->relationship('pelabuhan', 'label', fn (Builder $query, Get $get, ?Permohonan $record) => self::aktifAtau($query, $record?->pelabuhan_id)
                    ->when(! $get('semua_negara') && $record?->negara_id, fn (Builder $q) => $q->where('negara_id', $record->negara_id))
                    ->orderBy('label'))
                ->searchable()->preload()->required()
                ->createOptionForm([PelabuhanResource::fieldLabel()])
                ->createOptionUsing(fn (array $data): int => Pelabuhan::query()->create(['label' => $data['label'], 'aktif' => true])->getKey())
                ->createOptionAction(fn (Action $action) => $action
                    ->modalHeading('Tambah pelabuhan')
                    ->visible(fn (): bool => (bool) auth()->user()?->can('create', Pelabuhan::class))),
            TextInput::make('produk')->label('Produk (nama dagang)')->required()->maxLength(255),
            Grid::make(['md' => 2])->schema([
                self::fieldAngka('volume_netto_kg', 'Volume netto (kg)', 1e13),
                self::fieldAngka('nilai_rp', 'Nilai (Rp)', 1e16),
            ]),
            Checkbox::make('konfirmasi_angka')
                ->label('Angka sudah saya cek dan memang benar')
                ->helperText(fn (Get $get): ?string => self::alasanKonfirmasi($get('volume_netto_kg'), $get('nilai_rp')))
                ->visible(fn (Get $get): bool => self::alasanKonfirmasi($get('volume_netto_kg'), $get('nilai_rp')) !== null)
                ->accepted()
                ->validationMessages(['accepted' => 'Centang dulu setelah angka dicek.'])
                ->dehydrated(false),
        ];
    }

    /** @return list<Component> */
    private static function input3(): array
    {
        return [
            Select::make('status_cetak')->label('Status cetak')
                ->options(StatusCetak::class)->required()
                ->helperText(fn (?Permohonan $record): ?string => $record && ! $record->input2Lengkap()
                    ? 'Catatan: data Input 2 belum lengkap (tidak menghalangi Siap Cetak).' : null)
                ->rules([fn (?Permohonan $record): Closure => function (string $attribute, $value, Closure $fail) use ($record): void {
                    if ($record && ($pesan = AturanTahap::cekSiapCetak($record, self::nilai($value)))) {
                        $fail($pesan);
                    }
                }]),
            Grid::make(['md' => 2])->schema([
                TextInput::make('nomor_referensi_hc')->label('No. referensi HC')
                    ->helperText('5 angka, mis. 12431 dari 04.0-S-12431-2026.')
                    ->regex('/^\d{5}$/')->validationMessages(['regex' => 'No. referensi HC harus 5 angka.'])
                    ->live(onBlur: true)
                    ->rules([fn (Get $get, ?Permohonan $record): Closure => function (string $attribute, $value, Closure $fail) use ($get, $record): void {
                        if ($pesan = AturanTahap::cekNoref($value, (int) $get('tahun_referensi') ?: null, $record?->getKey())) {
                            $fail($pesan);
                        }
                    }]),
                TextInput::make('tahun_referensi')->label('Tahun referensi')
                    ->integer()->minValue(2020)->maxValue(2100)->live(onBlur: true)
                    ->requiredWith('nomor_referensi_hc'),
            ]),
            TextEntry::make('noref_lengkap')->label('No. referensi lengkap')
                ->state(fn (Get $get): string => filled($get('nomor_referensi_hc'))
                    ? Pengaturan::nilai('prefix_noref').'-'.$get('nomor_referensi_hc').'-'.$get('tahun_referensi')
                    : '—'),
        ];
    }

    /** @return list<Component> */
    private static function input5(): array
    {
        return [
            Grid::make(['md' => 2])->schema([
                Select::make('kode_blanko_id')->label('Kode blanko')
                    ->relationship('kodeBlanko', 'label', fn (Builder $query, ?Permohonan $record) => self::aktifAtau($query, $record?->kode_blanko_id)->orderBy('urutan'))
                    ->preload()->required(),
                TextInput::make('nomor_seri_hc')->label('Nomor seri HC')
                    ->required()->regex('/^\d{9}$/')
                    ->validationMessages(['regex' => 'Nomor seri HC harus 9 angka.'])
                    ->rules([fn (?Permohonan $record): Closure => function (string $attribute, $value, Closure $fail) use ($record): void {
                        if ($pesan = AturanTahap::cekNomorSeri($value, $record?->getKey())) {
                            $fail($pesan);
                        }
                    }]),
                DatePicker::make('tanggal_ambil_blanko')->label('Tanggal ambil blanko HC')->required(),
            ]),
        ];
    }

    /** @return list<Component> */
    private static function cetak(): array
    {
        $sudahTercetak = fn (Get $get): bool => self::nilai($get('status_hc_dicetak')) === StatusHcDicetak::SudahTercetak->value;

        return [
            Grid::make(['md' => 2])->schema([
                DatePicker::make('tanggal_terbit_smkhp')->label('Tanggal terbit SMKHP')->required($sudahTercetak),
                DatePicker::make('tanggal_cetak_smkhp')->label('Tanggal cetak SMKHP'),
                Select::make('pphc_id')->label('Nama PPHC')
                    ->relationship('pphc', 'nama', fn (Builder $query, ?Permohonan $record) => self::urutJadwal(
                        self::aktifAtau($query->where('is_pphc', true), $record?->pphc_id), JenisJadwal::Pphc))
                    ->getOptionLabelFromRecordUsing(self::labelJadwal(JenisJadwal::Pphc))
                    ->searchable()->preload()->required($sudahTercetak),
                Select::make('status_hc_dicetak')->label('Status HC dicetak')
                    ->options(StatusHcDicetak::class)->required()->live()
                    ->rules([fn (?Permohonan $record): Closure => function (string $attribute, $value, Closure $fail) use ($record): void {
                        if ($record && ($pesan = AturanTahap::cekSudahTercetak($record, self::nilai($value)))) {
                            $fail($pesan);
                        }
                    }]),
            ]),
        ];
    }

    /** @return list<Component> */
    private static function pnbp(): array
    {
        return [
            Select::make('status_pnbp')->label('Status PNBP')->options(StatusPnbp::class)->required(),
        ];
    }

    /** @return list<Component> */
    private static function penyerahan(): array
    {
        return [
            Grid::make(['md' => 2])->schema([
                DatePicker::make('tanggal_coa')->label('Tanggal COA'),
                Select::make('penandatangan_coa_id')->label('Penandatangan COA')
                    ->relationship('penandatanganCoa', 'nama', fn (Builder $query, ?Permohonan $record) => self::aktifAtau($query->where('is_pphc', true), $record?->penandatangan_coa_id))
                    ->searchable()->preload(),
                DatePicker::make('tanggal_ambil_hc')->label('Tanggal ambil HC'),
            ]),
        ];
    }

    /** @return list<Component> */
    private static function arsip(): array
    {
        return [
            Grid::make(['md' => 2])->schema([
                DatePicker::make('tanggal_arsip')->label('Tanggal arsip')->required(),
                Select::make('kode_arsip_id')->label('Kode arsip (kode HC)')
                    ->relationship('kodeArsip', 'label', fn (Builder $query, ?Permohonan $record) => self::aktifAtau($query, $record?->kode_arsip_id)->orderBy('urutan'))
                    ->preload()->required(),
                Select::make('box_arsip_id')->label('Nomor box')
                    ->relationship('boxArsip', 'label', fn (Builder $query, ?Permohonan $record) => self::aktifAtau($query, $record?->box_arsip_id)
                        ->orderByDesc('tahun')->orderByDesc('nomor'))
                    ->searchable()->preload()->required(),
            ]),
            Textarea::make('keterangan_arsip')->label('Keterangan')->rows(2),
        ];
    }

    // ------------------------------------------------------------------ bantuan

    /** Master yang nonaktif tidak muncul di pilihan, kecuali yang sudah terpilih di permohonan ini. */
    /** "B-12/LHU/2026 (BUSPM) · PT. Contoh · 3 / 5 PO". */
    private static function labelLhu(Lhu $lhu): string
    {
        return $lhu->label.' · '.$lhu->upi?->nama.' · '.$lhu->ringkasanPemakaian();
    }

    private static function peringatanKuota(mixed $lhuId, ?Permohonan $record): ?string
    {
        $lhu = filled($lhuId) ? Lhu::query()->denganPemakaian()->find($lhuId) : null;
        if (! $lhu) {
            return null;
        }

        // Bila permohonan ini sudah terhitung memakai LHU yang sama, jangan dihitung dua kali.
        $sudahTerhitung = $record && (int) $record->lhu_id === $lhu->id
            && ! in_array($record->status_verifikasi, StatusVerifikasi::berhenti(), true);
        $tambahan = $sudahTerhitung ? 0 : 1;

        return $lhu->lewatKuota($tambahan)
            ? 'Melebihi jumlah PO: pemakaian menjadi '.($lhu->jumlahPemakaian() + $tambahan)." dari {$lhu->jumlah_po}. Tetap bisa disimpan."
            : null;
    }

    /** Pegawai yang terjadwal hari ini ditaruh paling atas (sisanya urut nama). */
    private static function urutJadwal(Builder $query, JenisJadwal $jenis): Builder
    {
        $ids = JadwalHarian::hariIni($jenis);
        if ($ids !== []) {
            $query->orderByRaw('CASE WHEN pegawai.id IN ('.implode(',', $ids).') THEN 0 ELSE 1 END');
        }

        return $query->orderBy('pegawai.nama');
    }

    /** Label pilihan pegawai, ditandai bila terjadwal hari ini. Jadwal dibaca sekali per form. */
    private static function labelJadwal(JenisJadwal $jenis): Closure
    {
        $ids = null;

        return function (Pegawai $pegawai) use (&$ids, $jenis): string {
            $ids ??= JadwalHarian::hariIni($jenis);

            return $pegawai->nama.(in_array($pegawai->id, $ids, true) ? ' · jadwal hari ini' : '');
        };
    }

    private static function aktifAtau(Builder $query, ?int $idTerpilih): Builder
    {
        $tabel = $query->getModel()->getTable();

        return $query->where(fn (Builder $q) => $q->where("{$tabel}.aktif", true)
            ->when($idTerpilih, fn (Builder $q) => $q->orWhere("{$tabel}.id", $idTerpilih)));
    }

    /** Input angka gaya Indonesia ("13.940,50"), disimpan sebagai angka. */
    private static function fieldAngka(string $nama, string $label, float $batas): TextInput
    {
        return TextInput::make($nama)->label($label)
            ->placeholder('13.940,50')
            ->helperText('Desimal pakai koma.')
            ->required()->live(onBlur: true)
            ->dehydrateStateUsing(fn ($state): ?float => Angka::urai($state))
            ->rules([fn (): Closure => function (string $attribute, $value, Closure $fail) use ($batas): void {
                $angka = Angka::urai($value);
                if ($angka === null) {
                    $fail('Isi dengan angka, mis. 13.940,50.');
                } elseif ($angka <= 0) {
                    $fail('Harus lebih dari 0.');
                } elseif (Angka::jumlahDesimal($value) > 2) {
                    $fail('Maksimal 2 angka di belakang koma.');
                } elseif ($angka >= $batas) {
                    $fail('Angka terlalu besar.');
                }
            }]);
    }

    /** Peringatan yang perlu dikonfirmasi: volume sangat besar, atau volume sama dengan nilai Rp. */
    public static function alasanKonfirmasi(mixed $volume, mixed $nilai): ?string
    {
        $v = Angka::urai($volume);
        $n = Angka::urai($nilai);
        if ($v === null) {
            return null;
        }
        $ambang = Pengaturan::angka('ambang_volume_kg');
        if ($v > $ambang) {
            return 'Volume lebih dari '.Angka::format($ambang, 0).' kg. Pastikan tidak salah ketik.';
        }
        if ($n !== null && abs($v - $n) < 0.005) {
            return 'Volume sama dengan nilai Rp. Pastikan kolomnya tidak tertukar.';
        }

        return null;
    }

    /** Pilihan periode: 24 bulan ke belakang s.d. 2 bulan ke depan (+ periode yang sedang terisi). */
    public static function opsiPeriode(?Carbon $terpilih = null): array
    {
        $opsi = [];
        $bulan = today()->startOfMonth()->addMonths(2);
        for ($i = 0; $i < 27; $i++) {
            $opsi[$bulan->format('Y-m-d')] = $bulan->translatedFormat('F Y');
            $bulan = $bulan->copy()->subMonth();
        }
        if ($terpilih) {
            $opsi[$terpilih->format('Y-m-01')] ??= $terpilih->translatedFormat('F Y');
        }

        return $opsi;
    }

    /** State Select bisa berupa enum atau string; samakan jadi string. */
    private static function nilai(mixed $state): mixed
    {
        return $state instanceof BackedEnum ? $state->value : $state;
    }

    public static function ikon(Tahap $tahap): Heroicon
    {
        return match ($tahap) {
            Tahap::Input1 => Heroicon::OutlinedPencilSquare,
            Tahap::Verifikasi => Heroicon::OutlinedClipboardDocumentCheck,
            Tahap::Scanning => Heroicon::OutlinedShieldCheck,
            Tahap::Input2 => Heroicon::OutlinedGlobeAlt,
            Tahap::Input3 => Heroicon::OutlinedCheckBadge,
            Tahap::Input5 => Heroicon::OutlinedDocumentDuplicate,
            Tahap::Cetak => Heroicon::OutlinedPrinter,
            Tahap::Pnbp => Heroicon::OutlinedBanknotes,
            Tahap::Penyerahan => Heroicon::OutlinedHandRaised,
            Tahap::Arsip => Heroicon::OutlinedArchiveBox,
        };
    }
}
