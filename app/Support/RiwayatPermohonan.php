<?php

namespace App\Support;

use App\Enums\StatusCesium;
use App\Enums\StatusCetak;
use App\Enums\StatusDokumen;
use App\Enums\StatusHcDicetak;
use App\Enums\StatusPnbp;
use App\Enums\StatusVerifikasi;
use App\Models\BoxArsip;
use App\Models\KodeBlanko;
use App\Models\Lhu;
use App\Models\Negara;
use App\Models\Pegawai;
use App\Models\Pelabuhan;
use App\Models\Upi;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;

/** Mengubah catatan activity_log menjadi kalimat yang bisa dibaca petugas. */
class RiwayatPermohonan
{
    /** Label kolom, sama dengan judul kolom di Excel. */
    public const LABEL = [
        'periode' => 'Periode', 'status_dokumen' => 'Status dokumen',
        'tanggal_permohonan' => 'Tanggal permohonan', 'nomor_aju' => 'Nomor aju', 'upi_id' => 'UPI',
        'negara_id' => 'Negara tujuan', 'tanggal_keberangkatan' => 'Tanggal keberangkatan', 'verifikator_id' => 'Verifikator',
        'tanggal_verifikasi' => 'Tanggal verifikasi', 'status_verifikasi' => 'Status verifikasi',
        'terkait_udang_usa' => 'Udang ke USA', 'lhu_id' => 'LHU/Suket Cesium', 'nomor_po' => 'Nomor PO',
        'nomor_kontainer' => 'Nomor kontainer', 'catatan_draft' => 'Cek draft SMKHP', 'batas_submit' => 'Batas submit',
        'status_cek_cesium' => 'Status cek Cesium', 'keterangan_scanning' => 'Keterangan scanning', 'petugas_scanning' => 'Petugas scanning',
        'pelabuhan_id' => 'Pelabuhan tujuan', 'produk' => 'Produk', 'volume_netto_kg' => 'Volume netto (kg)', 'nilai_rp' => 'Nilai (Rp)',
        'status_cetak' => 'Status cetak', 'nomor_referensi_hc' => 'No. referensi HC', 'tahun_referensi' => 'Tahun referensi',
        'kode_blanko_id' => 'Kode blanko', 'nomor_seri_hc' => 'Nomor seri HC', 'tanggal_ambil_blanko' => 'Tanggal ambil blanko',
        'tanggal_terbit_smkhp' => 'Tanggal terbit SMKHP', 'tanggal_cetak_smkhp' => 'Tanggal cetak SMKHP', 'pphc_id' => 'PPHC',
        'status_hc_dicetak' => 'Status HC dicetak', 'status_pnbp' => 'Status PNBP',
        'tanggal_coa' => 'Tanggal COA', 'penandatangan_coa_id' => 'Penandatangan COA', 'tanggal_ambil_hc' => 'Tanggal ambil HC',
        'tanggal_arsip' => 'Tanggal arsip', 'kode_arsip_id' => 'Kode arsip', 'box_arsip_id' => 'Box arsip', 'keterangan_arsip' => 'Keterangan arsip',
    ];

    private const ENUM = [
        'status_dokumen' => StatusDokumen::class, 'status_verifikasi' => StatusVerifikasi::class,
        'status_cek_cesium' => StatusCesium::class, 'status_cetak' => StatusCetak::class,
        'status_hc_dicetak' => StatusHcDicetak::class, 'status_pnbp' => StatusPnbp::class,
    ];

    /** kolom => [model, atribut label] */
    private const RELASI = [
        'upi_id' => [Upi::class, 'nama'], 'negara_id' => [Negara::class, 'nama'],
        'verifikator_id' => [Pegawai::class, 'nama'], 'pphc_id' => [Pegawai::class, 'nama'],
        'penandatangan_coa_id' => [Pegawai::class, 'nama'], 'lhu_id' => [Lhu::class, 'nomor_lhu'],
        'pelabuhan_id' => [Pelabuhan::class, 'label'], 'kode_blanko_id' => [KodeBlanko::class, 'label'],
        'kode_arsip_id' => [KodeBlanko::class, 'label'], 'box_arsip_id' => [BoxArsip::class, 'label'],
    ];

    /** @var array<string, string|null> */
    private static array $cacheNama = [];

    /** @return list<array{kolom: string, lama: ?string, baru: ?string}> */
    public static function perubahan(Activity $activity): array
    {
        $baru = (array) ($activity->properties['attributes'] ?? []);
        $lama = (array) ($activity->properties['old'] ?? []);

        $dibuat = ! isset($activity->properties['old']);
        $hasil = [];
        foreach ($baru as $kolom => $nilai) {
            // Saat dibuat, kolom yang masih kosong tidak perlu ditampilkan.
            if ($dibuat && ($nilai === null || $nilai === '' || $nilai === false)) {
                continue;
            }
            $hasil[] = [
                'kolom' => self::LABEL[$kolom] ?? $kolom,
                'lama' => self::tampil($kolom, $lama[$kolom] ?? null),
                'baru' => self::tampil($kolom, $nilai),
            ];
        }

        return $hasil;
    }

    public static function tampil(string $kolom, mixed $nilai): ?string
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }
        if (isset(self::ENUM[$kolom])) {
            return self::ENUM[$kolom]::tryFrom($nilai)?->getLabel() ?? (string) $nilai;
        }
        if (isset(self::RELASI[$kolom])) {
            [$model, $atribut] = self::RELASI[$kolom];

            return self::$cacheNama["{$model}#{$nilai}"] ??= $model::query()->whereKey($nilai)->value($atribut) ?? "#{$nilai}";
        }
        if ($kolom === 'terkait_udang_usa') {
            return $nilai ? 'Ya' : 'Tidak';
        }
        // Tanggal di log tersimpan sebagai waktu UTC ("2026-12-02T17:00:00Z" = 3 Des 00:00 WIB),
        // jadi wajib dikembalikan ke zona waktu aplikasi sebelum ditampilkan.
        if ($kolom === 'periode') {
            return self::tanggal($nilai)->translatedFormat('F Y');
        }
        if (str_starts_with($kolom, 'tanggal_') || $kolom === 'batas_submit') {
            return self::tanggal($nilai)->format('d/m/Y');
        }
        if (in_array($kolom, ['volume_netto_kg', 'nilai_rp'], true)) {
            return Angka::format($nilai);
        }

        return (string) $nilai;
    }

    private static function tanggal(string $nilai): Carbon
    {
        return Carbon::parse($nilai)->setTimezone(config('app.timezone'));
    }
}
