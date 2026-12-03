<?php

namespace App\Enums;

/**
 * Daftar izin (permission spatie). Melihat data tidak butuh izin khusus:
 * semua user aktif yang punya peran boleh melihat. Izin di sini untuk MENGUBAH.
 */
enum Izin: string
{
    case PermohonanBuat = 'permohonan.buat';
    case PermohonanHapus = 'permohonan.hapus';
    case PermohonanUbahSetelahSelesai = 'permohonan.ubah_selesai';

    case TahapVerifikasi = 'tahap.verifikasi';
    case TahapScanning = 'tahap.scanning';
    case TahapInput2 = 'tahap.input2';
    case TahapInput3 = 'tahap.input3';
    case TahapInput5 = 'tahap.input5';
    case TahapCetak = 'tahap.cetak';
    case TahapPnbp = 'tahap.pnbp';
    case TahapPenyerahan = 'tahap.penyerahan';
    case TahapArsip = 'tahap.arsip';

    case LhuKelola = 'lhu.kelola';
    case PengembalianDraftKelola = 'pengembalian_draft.kelola';
    case SeriUkKelola = 'seri_uk.kelola';
    case JadwalKelola = 'jadwal.kelola';

    case MasterKelola = 'master.kelola';
    case PelabuhanTambah = 'pelabuhan.tambah';
    case PenggunaKelola = 'pengguna.kelola';
    case PengaturanKelola = 'pengaturan.kelola';
    case LogAktivitasLihat = 'log_aktivitas.lihat';

    public function label(): string
    {
        return match ($this) {
            self::PermohonanBuat => 'Buat permohonan (Input 1) & ubah periode',
            self::PermohonanHapus => 'Hapus permohonan',
            self::PermohonanUbahSetelahSelesai => 'Ubah permohonan yang sudah Selesai',
            self::TahapVerifikasi => 'Tahap verifikasi + data udang USA',
            self::TahapScanning => 'Tahap scanning Cesium-137',
            self::TahapInput2 => 'Tahap Input 2',
            self::TahapInput3 => 'Tahap Input 3 (status cetak, noref)',
            self::TahapInput5 => 'Tahap Input 5 (blanko) + cetak ulang',
            self::TahapCetak => 'Tahap cetak (Input 4)',
            self::TahapPnbp => 'Tahap PNBP',
            self::TahapPenyerahan => 'Tahap penyerahan (COA, ambil HC)',
            self::TahapArsip => 'Tahap arsip',
            self::LhuKelola => 'Tambah/ubah LHU Cesium-137',
            self::PengembalianDraftKelola => 'Kelola pengembalian draft',
            self::SeriUkKelola => 'Kelola penomoran seri UK',
            self::JadwalKelola => 'Kelola jadwal harian',
            self::MasterKelola => 'Kelola master data',
            self::PelabuhanTambah => 'Tambah pelabuhan',
            self::PenggunaKelola => 'Kelola pengguna & peran',
            self::PengaturanKelola => 'Ubah pengaturan aplikasi',
            self::LogAktivitasLihat => 'Lihat log aktivitas global',
        };
    }
}
