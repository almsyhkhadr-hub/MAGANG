<?php

namespace App\Enums;

use App\Models\Permohonan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Tahap pengisian permohonan (blok kolom di sheet bulanan). Setiap tahap punya:
 * izin yang dibutuhkan, kolom yang boleh diisi, pasangan kolom petugas (`*_oleh`, `*_pada`),
 * dan definisi antrian "menunggu saya".
 */
enum Tahap: string
{
    case Input1 = 'input1';
    case Verifikasi = 'verifikasi';
    case Scanning = 'scanning';
    case Input2 = 'input2';
    case Input3 = 'input3';
    case Input5 = 'input5';
    case Cetak = 'cetak';
    case Pnbp = 'pnbp';
    case Penyerahan = 'penyerahan';
    case Arsip = 'arsip';

    public function label(): string
    {
        return match ($this) {
            self::Input1 => 'Input 1 (Front)',
            self::Verifikasi => 'Verifikasi',
            self::Scanning => 'Scanning Cesium-137',
            self::Input2 => 'Input 2',
            self::Input3 => 'Input 3 / Verifikator Final',
            self::Input5 => 'Input 5 (Blanko HC)',
            self::Cetak => 'Cetak HC',
            self::Pnbp => 'PNBP',
            self::Penyerahan => 'Penyerahan HC',
            self::Arsip => 'Arsip',
        };
    }

    public function izin(): Izin
    {
        return match ($this) {
            self::Input1 => Izin::PermohonanBuat,
            self::Verifikasi => Izin::TahapVerifikasi,
            self::Scanning => Izin::TahapScanning,
            self::Input2 => Izin::TahapInput2,
            self::Input3 => Izin::TahapInput3,
            self::Input5 => Izin::TahapInput5,
            self::Cetak => Izin::TahapCetak,
            self::Pnbp => Izin::TahapPnbp,
            self::Penyerahan => Izin::TahapPenyerahan,
            self::Arsip => Izin::TahapArsip,
        };
    }

    /** Kolom yang diisi di tahap ini (petugas scanning disimpan terpisah di tabel pivot). */
    public function kolom(): array
    {
        return match ($this) {
            self::Input1 => ['tanggal_permohonan', 'nomor_aju', 'upi_id', 'negara_id', 'tanggal_keberangkatan', 'verifikator_id', 'periode'],
            self::Verifikasi => ['tanggal_verifikasi', 'status_verifikasi', 'terkait_udang_usa', 'lhu_id', 'nomor_po', 'nomor_kontainer', 'catatan_draft'],
            self::Scanning => ['status_cek_cesium', 'keterangan_scanning'],
            self::Input2 => ['pelabuhan_id', 'produk', 'volume_netto_kg', 'nilai_rp'],
            self::Input3 => ['status_cetak', 'nomor_referensi_hc', 'tahun_referensi'],
            self::Input5 => ['kode_blanko_id', 'nomor_seri_hc', 'tanggal_ambil_blanko'],
            self::Cetak => ['tanggal_terbit_smkhp', 'tanggal_cetak_smkhp', 'pphc_id', 'status_hc_dicetak'],
            self::Pnbp => ['status_pnbp'],
            self::Penyerahan => ['tanggal_coa', 'penandatangan_coa_id', 'tanggal_ambil_hc'],
            self::Arsip => ['tanggal_arsip', 'kode_arsip_id', 'box_arsip_id', 'keterangan_arsip'],
        };
    }

    public function kolomOleh(): string
    {
        return $this->value.'_oleh';
    }

    public function kolomPada(): string
    {
        return $this->value.'_pada';
    }

    /** Nama relasi di model Permohonan untuk user yang terakhir mengisi tahap ini. */
    public function relasiOleh(): string
    {
        return $this->value.'Oleh';
    }

    /**
     * Setelah status Selesai, tahap ini hanya boleh diubah Admin (keputusan 12):
     * Input 1 s.d. PNBP dikunci, penyerahan HC & arsip tetap terbuka.
     */
    public function terkunciSaatSelesai(): bool
    {
        return ! in_array($this, [self::Penyerahan, self::Arsip], true);
    }

    /**
     * Alasan tahap ini BELUM bisa diisi untuk permohonan tersebut, atau null jika bisa.
     * Alur "longgar" (keputusan 10): setelah verifikasi OK semua tahap terbuka.
     */
    public function alasanBelumTersedia(Permohonan $p): ?string
    {
        if (in_array($this, [self::Input1, self::Verifikasi], true)) {
            return null;
        }
        if ($p->status_verifikasi !== StatusVerifikasi::Ok) {
            return 'Status verifikasi belum OK.';
        }
        if ($this === self::Scanning && ! $p->terkait_udang_usa) {
            return 'Permohonan ini bukan produk udang ke USA.';
        }

        return null;
    }

    /** Antrian "menunggu saya" untuk tahap ini. */
    public function antrian(Builder $query, User $user, bool $hanyaMilikSaya = true): Builder
    {
        $ok = fn (Builder $q) => $q->where('status_verifikasi', StatusVerifikasi::Ok);

        return match ($this) {
            // Front: permohonan yang ia input hari ini.
            self::Input1 => $query->where('input1_oleh', $user->getKey())->where('input1_pada', '>=', today()),
            // Verifikator: belum diverifikasi; default hanya yang ditunjuk ke dia.
            self::Verifikasi => $query->whereNull('status_verifikasi')
                ->when($hanyaMilikSaya, fn (Builder $q) => $q->where('verifikator_id', $user->pegawai_id ?? 0)),
            self::Scanning => $ok($query)->where('terkait_udang_usa', true)->where('status_cek_cesium', StatusCesium::BelumDicek),
            self::Input2 => $ok($query)->where(fn (Builder $q) => $q
                ->whereNull('pelabuhan_id')->orWhereNull('produk')->orWhereNull('volume_netto_kg')->orWhereNull('nilai_rp')),
            self::Input3 => $ok($query)->where(fn (Builder $q) => $q
                ->whereNull('status_cetak')->orWhere('status_cetak', '!=', StatusCetak::SiapCetak)),
            self::Input5 => $ok($query)->where('status_cetak', StatusCetak::SiapCetak)->whereNull('nomor_seri_hc'),
            self::Cetak => $ok($query)->where('status_cetak', StatusCetak::SiapCetak)->where(fn (Builder $q) => $q
                ->whereNull('status_hc_dicetak')->orWhere('status_hc_dicetak', '!=', StatusHcDicetak::SudahTercetak)),
            self::Pnbp => $ok($query)->where('status_hc_dicetak', StatusHcDicetak::SudahTercetak)->where(fn (Builder $q) => $q
                ->whereNull('status_pnbp')->orWhere('status_pnbp', '!=', StatusPnbp::SudahTerbayar)),
            self::Penyerahan => $ok($query)->where('status_hc_dicetak', StatusHcDicetak::SudahTercetak)->whereNull('tanggal_ambil_hc'),
            self::Arsip => $ok($query)->where('status_hc_dicetak', StatusHcDicetak::SudahTercetak)->whereNull('tanggal_arsip'),
        };
    }
}
