<?php

namespace App\Services\Permohonan;

use App\Enums\Izin;
use App\Enums\StatusCesium;
use App\Enums\StatusCetak;
use App\Enums\StatusDokumen;
use App\Enums\StatusHcDicetak;
use App\Enums\StatusVerifikasi;
use App\Enums\Tahap;
use App\Models\CetakUlang;
use App\Models\Permohonan;
use App\Models\User;

/**
 * Aturan bisnis permohonan di SATU tempat. Dipakai oleh form (supaya pesan error muncul
 * di kolom yang salah) dan oleh SimpanTahap (penjaga terakhir sebelum data disimpan).
 */
class AturanTahap
{
    /** Alasan user TIDAK boleh mengisi tahap ini, atau null jika boleh. */
    public static function alasanDitolak(User $user, Permohonan $p, Tahap $tahap): ?string
    {
        if (! $user->can($tahap->izin()->value)) {
            return 'Anda tidak punya akses ke tahap '.$tahap->label().'.';
        }
        if ($p->trashed()) {
            return 'Permohonan ini sudah dihapus.';
        }
        if ($tahap->terkunciSaatSelesai()
            && $p->status_dokumen === StatusDokumen::Selesai
            && ! $user->can(Izin::PermohonanUbahSetelahSelesai->value)) {
            return 'Permohonan sudah Selesai; hanya Admin yang bisa mengubah tahap ini.';
        }

        return $tahap->alasanBelumTersedia($p);
    }

    public static function boleh(User $user, Permohonan $p, Tahap $tahap): bool
    {
        return self::alasanDitolak($user, $p, $tahap) === null;
    }

    // ------------------------------------------------------------------ aturan per kolom

    /** Nomor aju unik per tahun (keputusan 4). Permohonan yang dihapus tetap dihitung. */
    public static function cekNomorAju(?string $nomor, ?int $tahun, ?int $kecualiId = null): ?string
    {
        if (blank($nomor) || ! $tahun) {
            return null;
        }
        $nomor = str_pad(preg_replace('/\D/', '', $nomor), 5, '0', STR_PAD_LEFT);
        $ada = Permohonan::withTrashed()
            ->where('tahun_aju', $tahun)->where('nomor_aju', $nomor)
            ->when($kecualiId, fn ($q) => $q->whereKeyNot($kecualiId))
            ->first();

        if ($ada === null) {
            return null;
        }

        return $ada->trashed()
            ? "Nomor aju {$nomor} tahun {$tahun} dipakai permohonan yang sudah dihapus. Hubungi Admin untuk memulihkannya."
            : "Nomor aju {$nomor} sudah dipakai di tahun {$tahun} (UPI: {$ada->upi?->nama}).";
    }

    /**
     * Nomor PO ditolak jika dobel, KECUALI permohonan lama berstatus Batal/Tolak/Jangan Proses
     * (keputusan 5), supaya pengajuan ulang tetap bisa.
     */
    public static function cekNomorPo(?string $po, ?int $kecualiId = null): ?string
    {
        if (blank($po)) {
            return null;
        }
        $ada = Permohonan::query()
            ->where('nomor_po', mb_strtoupper(trim($po)))
            ->when($kecualiId, fn ($q) => $q->whereKeyNot($kecualiId))
            ->where(fn ($q) => $q->whereNull('status_verifikasi')
                ->orWhereNotIn('status_verifikasi', array_map(fn ($s) => $s->value, StatusVerifikasi::berhenti())))
            ->first();

        return $ada ? "Nomor PO ini sudah dipakai permohonan aju {$ada->nomor_aju}/{$ada->tahun_aju}." : null;
    }

    /** Udang ke USA: Siap Cetak hanya jika cek Cesium-137 OK (keputusan 9a). */
    public static function cekSiapCetak(Permohonan $p, StatusCetak|string|null $statusBaru): ?string
    {
        $statusBaru = is_string($statusBaru) ? StatusCetak::tryFrom($statusBaru) : $statusBaru;
        if ($statusBaru !== StatusCetak::SiapCetak || ! $p->terkait_udang_usa) {
            return null;
        }

        return $p->status_cek_cesium === StatusCesium::Ok
            ? null
            : 'Produk udang ke USA: Siap Cetak baru bisa setelah cek Cesium-137 berstatus OK (sekarang: '
                .($p->status_cek_cesium?->getLabel() ?? 'belum ada LHU').').';
    }

    /** HC "Sudah Tercetak" hanya jika status cetak sudah Siap Cetak (keputusan 10). */
    public static function cekSudahTercetak(Permohonan $p, StatusHcDicetak|string|null $statusBaru): ?string
    {
        $statusBaru = is_string($statusBaru) ? StatusHcDicetak::tryFrom($statusBaru) : $statusBaru;
        if ($statusBaru !== StatusHcDicetak::SudahTercetak || $p->status_cetak === StatusCetak::SiapCetak) {
            return null;
        }

        return 'HC belum bisa ditandai Sudah Tercetak: status cetak dari Input 3 belum Siap Cetak.';
    }

    /** No. referensi HC unik per tahun. */
    public static function cekNoref(?string $nomor, ?int $tahun, ?int $kecualiId = null): ?string
    {
        if (blank($nomor) || ! $tahun) {
            return null;
        }
        $nomor = str_pad(preg_replace('/\D/', '', $nomor), 5, '0', STR_PAD_LEFT);
        $ada = Permohonan::withTrashed()
            ->where('tahun_referensi', $tahun)->where('nomor_referensi_hc', $nomor)
            ->when($kecualiId, fn ($q) => $q->whereKeyNot($kecualiId))
            ->first();

        return $ada ? "No. referensi {$nomor}-{$tahun} sudah dipakai permohonan aju {$ada->nomor_aju}/{$ada->tahun_aju}." : null;
    }

    /** Nomor seri HC unik, termasuk terhadap nomor seri cetak ulang. */
    public static function cekNomorSeri(?string $seri, ?int $kecualiPermohonanId = null, ?int $kecualiCetakUlangId = null): ?string
    {
        if (blank($seri)) {
            return null;
        }
        $ada = Permohonan::withTrashed()->where('nomor_seri_hc', $seri)
            ->when($kecualiPermohonanId, fn ($q) => $q->whereKeyNot($kecualiPermohonanId))
            ->first();
        if ($ada) {
            return "Nomor seri {$seri} sudah dipakai permohonan aju {$ada->nomor_aju}/{$ada->tahun_aju}.";
        }

        $ulang = CetakUlang::query()->where('nomor_seri_hc', $seri)
            ->when($kecualiCetakUlangId, fn ($q) => $q->whereKeyNot($kecualiCetakUlangId))
            ->first();

        return $ulang ? "Nomor seri {$seri} sudah dipakai untuk cetak ulang (aju {$ulang->permohonan?->nomor_aju})." : null;
    }

    /**
     * Periksa semua aturan untuk kolom yang BERUBAH pada model yang sudah di-fill (belum disimpan).
     *
     * @return array<string, string> kolom => pesan
     */
    public static function periksa(Permohonan $p): array
    {
        $id = $p->getKey();
        $tahunAju = $p->tanggal_permohonan?->year;

        $cek = [
            'nomor_aju' => $p->isDirty(['nomor_aju', 'tanggal_permohonan']) ? self::cekNomorAju($p->nomor_aju, $tahunAju, $id) : null,
            'nomor_po' => $p->isDirty('nomor_po') ? self::cekNomorPo($p->nomor_po, $id) : null,
            'status_cetak' => $p->isDirty('status_cetak') ? self::cekSiapCetak($p, $p->status_cetak) : null,
            'status_hc_dicetak' => $p->isDirty('status_hc_dicetak') ? self::cekSudahTercetak($p, $p->status_hc_dicetak) : null,
            'nomor_referensi_hc' => $p->isDirty(['nomor_referensi_hc', 'tahun_referensi']) ? self::cekNoref($p->nomor_referensi_hc, $p->tahun_referensi, $id) : null,
            'nomor_seri_hc' => $p->isDirty('nomor_seri_hc') ? self::cekNomorSeri($p->nomor_seri_hc, $id) : null,
        ];

        return array_filter($cek);
    }
}
