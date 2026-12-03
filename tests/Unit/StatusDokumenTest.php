<?php

namespace Tests\Unit;

use App\Enums\StatusCetak;
use App\Enums\StatusDokumen;
use App\Enums\StatusHcDicetak;
use App\Enums\StatusPnbp;
use App\Enums\StatusVerifikasi;
use App\Models\Permohonan;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Status dokumen (kolom A) untuk setiap kombinasi isian. Aturannya dicek berurutan seperti
 * rumus Excel, jadi baris "menang atas" memastikan urutan itu tidak berubah.
 * Tidak memakai database: model hanya diisi lalu dihitung.
 */
class StatusDokumenTest extends TestCase
{
    public static function kasus(): array
    {
        $ok = ['status_verifikasi' => StatusVerifikasi::Ok];

        return [
            'baru, belum diverifikasi' => [[], StatusDokumen::ProsesVerifikasi],
            'ditolak' => [['status_verifikasi' => StatusVerifikasi::Tolak], StatusDokumen::Ditolak],
            'batal' => [['status_verifikasi' => StatusVerifikasi::Batal], StatusDokumen::Batal],
            'jangan proses' => [['status_verifikasi' => StatusVerifikasi::JanganProses], StatusDokumen::JanganProses],
            'OK, status cetak kosong' => [$ok, StatusDokumen::LanjutInput23],
            'OK, status cetak Belum' => [$ok + ['status_cetak' => StatusCetak::Belum], StatusDokumen::LanjutInput23],
            'Siap Cetak, HC belum tercetak' => [$ok + ['status_cetak' => StatusCetak::SiapCetak, 'status_hc_dicetak' => StatusHcDicetak::Belum], StatusDokumen::LanjutCetak],
            'Sudah Tercetak, PNBP belum terbayar' => [$ok + [
                'status_cetak' => StatusCetak::SiapCetak, 'status_hc_dicetak' => StatusHcDicetak::SudahTercetak, 'status_pnbp' => StatusPnbp::BelumTerbayar,
            ], StatusDokumen::LanjutBayar],
            'PNBP sudah terbayar' => [$ok + [
                'status_cetak' => StatusCetak::SiapCetak, 'status_hc_dicetak' => StatusHcDicetak::SudahTercetak, 'status_pnbp' => StatusPnbp::SudahTerbayar,
            ], StatusDokumen::Selesai],

            // Urutan aturan
            'ditolak menang atas isian tahap lanjutan' => [[
                'status_verifikasi' => StatusVerifikasi::Tolak, 'status_cetak' => StatusCetak::SiapCetak,
                'status_hc_dicetak' => StatusHcDicetak::SudahTercetak, 'status_pnbp' => StatusPnbp::SudahTerbayar,
            ], StatusDokumen::Ditolak],
            'sudah terbayar dianggap selesai sebelum melihat status cetak' => [$ok + ['status_pnbp' => StatusPnbp::SudahTerbayar], StatusDokumen::Selesai],
            'HC tercetak tetapi belum Siap Cetak tetap Lanjut Input 2 dan 3' => [$ok + [
                'status_cetak' => StatusCetak::Belum, 'status_hc_dicetak' => StatusHcDicetak::SudahTercetak,
            ], StatusDokumen::LanjutInput23],
        ];
    }

    #[DataProvider('kasus')]
    public function test_status_dokumen(array $isian, StatusDokumen $harapan): void
    {
        $permohonan = (new Permohonan)->forceFill($isian);

        $this->assertSame($harapan, StatusDokumen::hitung($permohonan));
    }
}
