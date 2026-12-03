<?php

namespace App\Support\Rekap;

use App\Enums\StatusHcDicetak;
use App\Enums\StatusPnbp;
use App\Enums\StatusVerifikasi;
use App\Models\Permohonan;
use Illuminate\Support\Carbon;

/**
 * Angka rekap bulanan (pengganti sheet "hitung SMKHP" + blok "SMKHP tercetak" di sheet bulanan).
 *
 * - OK/Tolak/Batal/Jangan Proses: bulan TANGGAL VERIFIKASI (keputusan 18).
 * - Belum verifikasi: status masih kosong, dikelompokkan per bulan tanggal permohonan
 *   (belum punya tanggal verifikasi). Rumus Excel lama selalu 0 karena mencari teks "BELUM VERIFIKASI".
 * - SMKHP tercetak belum/sudah bayar: bulan TANGGAL TERBIT (keputusan 17).
 */
final class RekapBulanan
{
    public const KOLOM_STATUS = [
        'ok' => StatusVerifikasi::Ok,
        'tolak' => StatusVerifikasi::Tolak,
        'batal' => StatusVerifikasi::Batal,
        'jangan_proses' => StatusVerifikasi::JanganProses,
    ];

    /**
     * 12 baris (Januari–Desember) + baris "Total".
     *
     * @return array<string, array<string, mixed>>
     */
    public static function tahun(int $tahun): array
    {
        $verifikasi = Permohonan::query()
            ->whereNotNull('status_verifikasi')
            ->whereYear('tanggal_verifikasi', $tahun)
            ->selectRaw('MONTH(tanggal_verifikasi) AS bulan, status_verifikasi, COUNT(*) AS jumlah')
            ->groupByRaw('MONTH(tanggal_verifikasi), status_verifikasi')
            ->toBase()->get();

        $belum = Permohonan::query()
            ->whereNull('status_verifikasi')
            ->whereYear('tanggal_permohonan', $tahun)
            ->selectRaw('MONTH(tanggal_permohonan) AS bulan, COUNT(*) AS jumlah')
            ->groupByRaw('MONTH(tanggal_permohonan)')
            ->toBase()->pluck('jumlah', 'bulan');

        $tercetak = Permohonan::query()
            ->where('status_hc_dicetak', StatusHcDicetak::SudahTercetak)
            ->whereYear('tanggal_terbit_smkhp', $tahun)
            ->selectRaw('MONTH(tanggal_terbit_smkhp) AS bulan, status_pnbp, COUNT(*) AS jumlah')
            ->groupByRaw('MONTH(tanggal_terbit_smkhp), status_pnbp')
            ->toBase()->get();

        $baris = [];
        foreach (range(1, 12) as $b) {
            $awal = Carbon::create($tahun, $b, 1);
            $hitung = fn (string $status) => (int) $verifikasi->where('bulan', $b)->where('status_verifikasi', $status)->sum('jumlah');
            $bayar = fn (string $status) => (int) $tercetak->where('bulan', $b)->where('status_pnbp', $status)->sum('jumlah');

            $data = [
                'bulan' => $awal->translatedFormat('F Y'),
                'dari' => $awal->copy(),
                'sampai' => $awal->copy()->endOfMonth()->startOfDay(),
                'belum' => (int) ($belum[$b] ?? 0),
            ];
            foreach (self::KOLOM_STATUS as $kunci => $status) {
                $data[$kunci] = $hitung($status->value);
            }
            $data['jumlah'] = $data['belum'] + array_sum(array_map(fn ($k) => $data[$k], array_keys(self::KOLOM_STATUS)));
            $data['tercetak_belum_bayar'] = $bayar(StatusPnbp::BelumTerbayar->value);
            $data['tercetak_sudah_bayar'] = $bayar(StatusPnbp::SudahTerbayar->value);
            $data['tercetak_total'] = (int) $tercetak->where('bulan', $b)->sum('jumlah');

            $baris[sprintf('%02d', $b)] = $data;
        }

        $total = ['bulan' => 'Total '.$tahun, 'dari' => null, 'sampai' => null];
        foreach (['belum', ...array_keys(self::KOLOM_STATUS), 'jumlah', 'tercetak_belum_bayar', 'tercetak_sudah_bayar', 'tercetak_total'] as $kunci) {
            $total[$kunci] = array_sum(array_column($baris, $kunci));
        }
        $baris['total'] = $total;

        return $baris;
    }

    /**
     * Rekap untuk rentang tanggal bebas (dipakai dashboard).
     *
     * @return array<string, int>
     */
    public static function rentang(Carbon $dari, Carbon $sampai): array
    {
        $status = Permohonan::query()
            ->whereNotNull('status_verifikasi')
            ->whereBetween('tanggal_verifikasi', [$dari->toDateString(), $sampai->toDateString()])
            ->selectRaw('status_verifikasi, COUNT(*) AS jumlah')->groupBy('status_verifikasi')
            ->toBase()->pluck('jumlah', 'status_verifikasi');

        $bayar = Permohonan::query()
            ->where('status_hc_dicetak', StatusHcDicetak::SudahTercetak)
            ->whereBetween('tanggal_terbit_smkhp', [$dari->toDateString(), $sampai->toDateString()])
            ->selectRaw('status_pnbp, COUNT(*) AS jumlah')->groupBy('status_pnbp')
            ->toBase()->pluck('jumlah', 'status_pnbp');

        $hasil = ['belum' => Permohonan::query()->whereNull('status_verifikasi')->count()];
        foreach (self::KOLOM_STATUS as $kunci => $s) {
            $hasil[$kunci] = (int) ($status[$s->value] ?? 0);
        }
        $hasil['tercetak_belum_bayar'] = (int) ($bayar[StatusPnbp::BelumTerbayar->value] ?? 0);
        $hasil['tercetak_sudah_bayar'] = (int) ($bayar[StatusPnbp::SudahTerbayar->value] ?? 0);

        return $hasil;
    }
}
