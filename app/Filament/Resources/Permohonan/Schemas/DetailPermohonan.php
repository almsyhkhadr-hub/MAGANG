<?php

namespace App\Filament\Resources\Permohonan\Schemas;

use App\Enums\Tahap;
use App\Models\Permohonan;
use App\Support\RiwayatPermohonan;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

/** Halaman detail: semua tahap dalam satu layar + riwayat perubahan. */
class DetailPermohonan
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(['lg' => 2])->components([
            Section::make('Ringkasan')->columnSpanFull()->columns(['md' => 4])->schema([
                TextEntry::make('status_dokumen')->label('Status dokumen')->badge(),
                TextEntry::make('periode')->label('Periode')->date('F Y'),
                TextEntry::make('batas_submit')->label('Batas submit')->date()->placeholder('—')
                    ->color(fn (Permohonan $record): ?string => $record->lewat_batas_submit ? 'danger' : null),
                TextEntry::make('deleted_at')->label('Dihapus pada')->dateTime()
                    ->visible(fn (Permohonan $record): bool => $record->trashed())->color('danger'),
            ]),

            self::tahap(Tahap::Input1, [
                TextEntry::make('tanggal_permohonan')->label('Tanggal permohonan')->date(),
                TextEntry::make('nomor_aju')->label('Nomor aju')->suffix(fn (Permohonan $record) => ' / '.$record->tahun_aju),
                TextEntry::make('upi.nama')->label('UPI'),
                TextEntry::make('negara.nama')->label('Negara tujuan'),
                TextEntry::make('tanggal_keberangkatan')->label('Tanggal keberangkatan')->date()->placeholder('—'),
                TextEntry::make('verifikator.nama')->label('Verifikator yang ditunjuk')->placeholder('—'),
            ]),

            self::tahap(Tahap::Verifikasi, [
                TextEntry::make('tanggal_verifikasi')->label('Tanggal verifikasi')->date()->placeholder('—'),
                TextEntry::make('status_verifikasi')->label('Status')->badge()->placeholder('Belum verifikasi'),
                IconEntry::make('terkait_udang_usa')->label('Udang ke USA')->boolean(),
                TextEntry::make('lhu.label')->label('LHU/Suket Cesium')->placeholder('—')
                    ->visible(fn (Permohonan $record): bool => $record->terkait_udang_usa),
                TextEntry::make('nomor_po')->label('Nomor PO')->placeholder('—')
                    ->visible(fn (Permohonan $record): bool => $record->terkait_udang_usa),
                TextEntry::make('nomor_kontainer')->label('Nomor kontainer')->placeholder('—')
                    ->visible(fn (Permohonan $record): bool => $record->terkait_udang_usa),
                TextEntry::make('catatan_draft')->label('Cek draft SMKHP')->placeholder('—')->columnSpanFull()
                    ->visible(fn (Permohonan $record): bool => $record->terkait_udang_usa),
            ]),

            self::tahap(Tahap::Scanning, [
                TextEntry::make('status_cek_cesium')->label('Status cek Cesium')->badge()->placeholder('—'),
                TextEntry::make('petugasScanning.nama')->label('Petugas scanning')->listWithLineBreaks()->placeholder('—'),
                TextEntry::make('keterangan_scanning')->label('Keterangan')->placeholder('—'),
            ])->visible(fn (Permohonan $record): bool => $record->terkait_udang_usa),

            self::tahap(Tahap::Input2, [
                TextEntry::make('pelabuhan.label')->label('Pelabuhan tujuan')->placeholder('—'),
                TextEntry::make('produk')->label('Produk')->placeholder('—'),
                TextEntry::make('volume_netto_kg')->label('Volume netto (kg)')->numeric(2)->placeholder('—'),
                TextEntry::make('nilai_rp')->label('Nilai (Rp)')->numeric(2)->placeholder('—'),
            ]),

            self::tahap(Tahap::Input3, [
                TextEntry::make('status_cetak')->label('Status cetak')->badge()->placeholder('—'),
                TextEntry::make('noref_lengkap')->label('No. referensi HC')->placeholder('—'),
            ]),

            self::tahap(Tahap::Input5, [
                TextEntry::make('kodeBlanko.label')->label('Kode blanko')->placeholder('—'),
                TextEntry::make('nomor_seri_hc')->label('Nomor seri HC')->placeholder('—'),
                TextEntry::make('tanggal_ambil_blanko')->label('Tanggal ambil blanko')->date()->placeholder('—'),
            ]),

            self::tahap(Tahap::Cetak, [
                TextEntry::make('tanggal_terbit_smkhp')->label('Tanggal terbit SMKHP')->date()->placeholder('—'),
                TextEntry::make('tanggal_cetak_smkhp')->label('Tanggal cetak SMKHP')->date()->placeholder('—'),
                TextEntry::make('pphc.nama')->label('PPHC')->placeholder('—'),
                TextEntry::make('status_hc_dicetak')->label('Status HC dicetak')->badge()->placeholder('—'),
            ]),

            self::tahap(Tahap::Pnbp, [
                TextEntry::make('status_pnbp')->label('Status PNBP')->badge()->placeholder('—'),
            ]),

            self::tahap(Tahap::Penyerahan, [
                TextEntry::make('tanggal_coa')->label('Tanggal COA')->date()->placeholder('—'),
                TextEntry::make('penandatanganCoa.nama')->label('Penandatangan COA')->placeholder('—'),
                TextEntry::make('tanggal_ambil_hc')->label('Tanggal ambil HC')->date()->placeholder('—'),
            ]),

            self::tahap(Tahap::Arsip, [
                TextEntry::make('tanggal_arsip')->label('Tanggal arsip')->date()->placeholder('—'),
                TextEntry::make('kodeArsip.label')->label('Kode arsip')->placeholder('—'),
                TextEntry::make('boxArsip.label')->label('Nomor box')->placeholder('—'),
                TextEntry::make('keterangan_arsip')->label('Keterangan')->placeholder('—'),
            ]),

            Section::make('Riwayat perubahan')
                ->description('Siapa mengubah apa dan kapan. Tidak bisa diubah atau dihapus.')
                ->columnSpanFull()->collapsible()
                ->schema([
                    TextEntry::make('riwayat')->hiddenLabel()
                        ->state(fn (Permohonan $record): HtmlString => self::riwayatHtml($record)),
                ]),
        ]);
    }

    private static function tahap(Tahap $tahap, array $entri): Section
    {
        return Section::make($tahap->label())
            ->description(function (Permohonan $record) use ($tahap): string {
                $nama = $record->namaPetugas($tahap);

                return $nama
                    ? 'Petugas: '.$nama.' · '.$record->{$tahap->kolomPada()}?->format('d/m/Y H:i')
                    : 'Belum diisi';
            })
            ->columns(['md' => 2])
            ->compact()
            ->schema($entri);
    }

    private static function riwayatHtml(Permohonan $record): HtmlString
    {
        $aktivitas = $record->activities()->with('causer.pegawai')->latest('id')->limit(200)->get();
        if ($aktivitas->isEmpty()) {
            return new HtmlString('<em>Belum ada riwayat.</em>');
        }

        $baris = $aktivitas->map(function ($a): string {
            $oleh = $a->causer ? ($a->causer->pegawai?->nama ?? $a->causer->name) : 'sistem';
            $judul = match ($a->event) {
                'created' => 'Permohonan dibuat',
                'deleted' => 'Permohonan dihapus',
                'restored' => 'Permohonan dipulihkan',
                default => $a->description === 'updated' ? 'Diubah' : $a->description,
            };
            $rincian = collect(RiwayatPermohonan::perubahan($a))
                ->map(fn (array $p): string => '<li><strong>'.e($p['kolom']).'</strong>: '
                    .($a->event === 'created' ? '' : '<span style="text-decoration:line-through;opacity:.6">'.e($p['lama'] ?? '(kosong)').'</span> → ')
                    .e($p['baru'] ?? '(kosong)').'</li>')
                ->implode('');

            return '<div style="padding:.5rem 0;border-bottom:1px solid rgba(127,127,127,.2)">'
                .'<div><strong>'.e($a->created_at->format('d/m/Y H:i')).'</strong> · '.e($judul).' · oleh '.e($oleh).'</div>'
                .($rincian ? '<ul style="margin:.25rem 0 0 1.25rem;list-style:disc">'.$rincian.'</ul>' : '')
                .'</div>';
        })->implode('');

        return new HtmlString($baris);
    }
}
