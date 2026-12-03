<?php

namespace App\Support\Ekspor;

use App\Enums\Tahap;
use App\Models\CetakUlang;
use App\Models\Permohonan;

/**
 * Susunan kolom ekspor permohonan = sheet bulanan "Nop26" (kolom A s.d. AY), supaya mudah
 * dibandingkan dengan file lama (keputusan 19). Kolom yang hanya ada di web ditaruh setelah AY.
 */
final class EksporPermohonan
{
    /** Relasi yang dimuat sekaligus agar ekspor ribuan baris tidak memicu query per baris. */
    public static function relasi(): array
    {
        return [
            'upi', 'negara', 'verifikator', 'lhu.labLhu', 'petugasScanning', 'pelabuhan', 'kodeBlanko',
            'pphc', 'penandatanganCoa', 'kodeArsip', 'boxArsip', 'cetakUlang.kodeBlanko', 'cetakUlang.dibuatOleh.pegawai',
            ...array_map(fn (Tahap $t) => $t->relasiOleh().'.pegawai', Tahap::cases()),
        ];
    }

    /** @return list<KolomEkspor> */
    public static function kolom(): array
    {
        $petugas = fn (Tahap $t, string $grup) => KolomEkspor::teks('PETUGAS', fn (Permohonan $p) => $p->namaPetugas($t), $grup);
        $cetakUlang = fn (callable $ambil) => fn (Permohonan $p) => $p->cetakUlang->map($ambil)->filter()->implode('; ') ?: null;

        return [
            KolomEkspor::teks('STATUS DOKUMEN', fn (Permohonan $p) => $p->status_dokumen, lebar: 22),
            KolomEkspor::bulat('NOMOR URUT', fn (Permohonan $p, int $nomor) => $nomor, 'Input 1'),
            KolomEkspor::tanggal('TANGGAL PERMOHONAN', fn (Permohonan $p) => $p->tanggal_permohonan, 'Input 1'),
            KolomEkspor::teks('NOMOR AJU', fn (Permohonan $p) => $p->nomor_aju, 'Input 1', 10),
            KolomEkspor::teks('NAMA UPI', fn (Permohonan $p) => $p->upi?->nama, 'Input 1', 35),
            KolomEkspor::teks('NEGARA TUJUAN', fn (Permohonan $p) => $p->negara?->nama, 'Input 1'),
            KolomEkspor::tanggal('TANGGAL KEBERANGKATAN', fn (Permohonan $p) => $p->tanggal_keberangkatan, 'Input 1'),
            $petugas(Tahap::Input1, 'Input 1'),
            KolomEkspor::teks('NAMA VERIFIKATOR', fn (Permohonan $p) => $p->verifikator?->nama, 'Input 1', 25),

            KolomEkspor::tanggal('TGL VERIFIKASI', fn (Permohonan $p) => $p->tanggal_verifikasi, 'Verifikator'),
            KolomEkspor::teks('STATUS', fn (Permohonan $p) => $p->status_verifikasi, 'Verifikator', 14),

            KolomEkspor::teks('LEMBAGA PENERBIT LHU/SUKET', fn (Permohonan $p) => $p->lhu?->labLhu?->nama, 'Terkait produk udang ke USA'),
            KolomEkspor::teks('NOMOR LHU/SUKET CESIUM', fn (Permohonan $p) => $p->lhu?->nomor_lhu, 'Terkait produk udang ke USA', 28),
            KolomEkspor::teks('NOMOR PO', fn (Permohonan $p) => $p->nomor_po, 'Terkait produk udang ke USA'),
            KolomEkspor::teks('CEK DRAFT SMKHP', fn (Permohonan $p) => $p->catatan_draft, 'Terkait produk udang ke USA', 25),

            KolomEkspor::teks('NAMA PETUGAS SCANNING', fn (Permohonan $p) => $p->petugasScanning->pluck('nama')->implode(', ') ?: null, 'Petugas scanning Cesium-137', 25),
            KolomEkspor::teks('STATUS', fn (Permohonan $p) => $p->status_cek_cesium, 'Petugas scanning Cesium-137', 12),
            KolomEkspor::teks('KETERANGAN', fn (Permohonan $p) => $p->keterangan_scanning, 'Petugas scanning Cesium-137'),
            KolomEkspor::tanggal('BATAS TANGGAL SUBMIT', fn (Permohonan $p) => $p->batas_submit, 'Otomatis'),

            KolomEkspor::teks('PELABUHAN TUJUAN', fn (Permohonan $p) => $p->pelabuhan?->label, 'Input 2', 25),
            KolomEkspor::teks('PRODUK', fn (Permohonan $p) => $p->produk, 'Input 2', 25),
            KolomEkspor::angka('VOLUME NETTO (Kg)', fn (Permohonan $p) => $p->volume_netto_kg, 'Input 2'),
            KolomEkspor::angka('NILAI (Rp)', fn (Permohonan $p) => $p->nilai_rp, 'Input 2'),
            $petugas(Tahap::Input2, 'Input 2'),

            KolomEkspor::teks('STATUS CETAK', fn (Permohonan $p) => $p->status_cetak, 'Input 3 + Verifikator Final', 12),
            KolomEkspor::teks('NO. REFERENSI HC', fn (Permohonan $p) => $p->noref_lengkap, 'Input 3 + Verifikator Final', 20),
            $petugas(Tahap::Input3, 'Input 3 + Verifikator Final'),

            KolomEkspor::teks('KODE BLANKO', fn (Permohonan $p) => $p->kodeBlanko?->label, 'Input 5'),
            KolomEkspor::teks('NOMOR SERI HC', fn (Permohonan $p) => $p->nomor_seri_hc, 'Input 5', 12),
            KolomEkspor::tanggal('TGL AMBIL BLANKO HC', fn (Permohonan $p) => $p->tanggal_ambil_blanko, 'Input 5'),
            $petugas(Tahap::Input5, 'Input 5'),

            KolomEkspor::teks('KODE', $cetakUlang(fn (CetakUlang $c) => $c->kodeBlanko?->label), 'HC cetak ulang'),
            KolomEkspor::teks('NOMOR SERI', $cetakUlang(fn (CetakUlang $c) => $c->nomor_seri_hc), 'HC cetak ulang'),
            KolomEkspor::teks('TGL AMBIL BLANKO HC', $cetakUlang(fn (CetakUlang $c) => $c->tanggal_ambil_blanko?->format('d/m/Y')), 'HC cetak ulang'),
            KolomEkspor::teks('PETUGAS', $cetakUlang(fn (CetakUlang $c) => $c->dibuatOleh?->pegawai?->nama ?? $c->dibuatOleh?->name), 'HC cetak ulang'),
            KolomEkspor::teks('KETERANGAN CETAK ULANG', $cetakUlang(fn (CetakUlang $c) => $c->keterangan), 'HC cetak ulang', 25),

            KolomEkspor::tanggal('TANGGAL TERBIT SMKHP', fn (Permohonan $p) => $p->tanggal_terbit_smkhp, 'Petugas cetak (Input 4)'),
            KolomEkspor::tanggal('TANGGAL CETAK SMKHP', fn (Permohonan $p) => $p->tanggal_cetak_smkhp, 'Petugas cetak (Input 4)'),
            KolomEkspor::teks('NAMA PPHC', fn (Permohonan $p) => $p->pphc?->nama, 'Petugas cetak (Input 4)', 25),
            KolomEkspor::teks('STATUS HC DICETAK', fn (Permohonan $p) => $p->status_hc_dicetak, 'Petugas cetak (Input 4)', 15),
            $petugas(Tahap::Cetak, 'Petugas cetak (Input 4)'),

            KolomEkspor::teks('PNBP', fn (Permohonan $p) => $p->status_pnbp, 'Bend. PNBP', 15),

            KolomEkspor::tanggal('TANGGAL COA', fn (Permohonan $p) => $p->tanggal_coa, 'Petugas front'),
            KolomEkspor::teks('PENANDATANGAN COA', fn (Permohonan $p) => $p->penandatanganCoa?->nama, 'Petugas front', 25),
            KolomEkspor::tanggal('TANGGAL AMBIL HC', fn (Permohonan $p) => $p->tanggal_ambil_hc, 'Petugas front'),
            $petugas(Tahap::Penyerahan, 'Petugas front'),

            KolomEkspor::tanggal('TANGGAL ARSIP', fn (Permohonan $p) => $p->tanggal_arsip, 'Petugas arsip'),
            KolomEkspor::teks('KODE HC', fn (Permohonan $p) => $p->kodeArsip?->label, 'Petugas arsip'),
            KolomEkspor::teks('NOMOR BOX', fn (Permohonan $p) => $p->boxArsip?->label, 'Petugas arsip', 10),
            $petugas(Tahap::Arsip, 'Petugas arsip'),
            KolomEkspor::teks('KETERANGAN', fn (Permohonan $p) => $p->keterangan_arsip, 'Petugas arsip', 25),

            KolomEkspor::teks('PERIODE', fn (Permohonan $p) => $p->periode?->translatedFormat('F Y'), 'Tambahan (web)'),
            KolomEkspor::teks('TAHUN AJU', fn (Permohonan $p) => $p->tahun_aju, 'Tambahan (web)', 10),
            KolomEkspor::teks('UDANG KE USA', fn (Permohonan $p) => $p->terkait_udang_usa, 'Tambahan (web)', 10),
            KolomEkspor::teks('NOMOR KONTAINER', fn (Permohonan $p) => $p->nomor_kontainer, 'Tambahan (web)'),
            KolomEkspor::teks('DIHAPUS', fn (Permohonan $p) => $p->deleted_at, 'Tambahan (web)', 16),
        ];
    }
}
