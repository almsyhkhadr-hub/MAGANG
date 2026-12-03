<?php

namespace Tests\Feature\Permohonan;

use App\Enums\StatusCesium;
use App\Enums\StatusCetak;
use App\Enums\StatusDokumen;
use App\Enums\StatusHcDicetak;
use App\Enums\StatusPnbp;
use App\Enums\StatusVerifikasi;
use App\Models\Lhu;
use App\Models\Pengaturan;
use App\Models\Permohonan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Kolom turunan yang meniru rumus Excel (RENCANA.md §5). */
class AturanOtomatisTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_nomor_aju_tahun_dan_periode_diisi_otomatis(): void
    {
        $p = Permohonan::factory()->create(['tanggal_permohonan' => '2026-11-28', 'nomor_aju' => '9801']);

        $this->assertSame('09801', $p->nomor_aju);
        $this->assertSame(2026, $p->tahun_aju);
        $this->assertSame('2026-11-01', $p->periode->format('Y-m-d'));
        $this->assertSame(StatusDokumen::ProsesVerifikasi, $p->status_dokumen);
    }

    public function test_periode_ikut_tanggal_kecuali_sudah_diubah_manual(): void
    {
        $p = Permohonan::factory()->create(['tanggal_permohonan' => '2026-11-28']);

        $p->update(['tanggal_permohonan' => '2026-12-02']);
        $this->assertSame('2026-12-01', $p->periode->format('Y-m-d'), 'belum diubah manual → ikut tanggal');

        $p->update(['periode' => '2026-11-15']);
        $this->assertSame('2026-11-01', $p->periode->format('Y-m-d'), 'periode selalu tanggal 1');

        $p->update(['tanggal_permohonan' => '2026-12-05']);
        $this->assertSame('2026-11-01', $p->periode->format('Y-m-d'), 'sudah manual → tidak bergeser');
    }

    public function test_status_ok_memicu_status_cetak_belum_dan_batal_menghapusnya(): void
    {
        $p = Permohonan::factory()->ok()->create();
        $this->assertSame(StatusCetak::Belum, $p->status_cetak);
        $this->assertSame(StatusDokumen::LanjutInput23, $p->status_dokumen);

        $p->update(['status_verifikasi' => StatusVerifikasi::Batal]);
        $this->assertNull($p->status_cetak);
        $this->assertSame(StatusDokumen::Batal, $p->status_dokumen);
    }

    public function test_udang_dengan_lhu_memicu_cek_cesium_dan_batas_submit(): void
    {
        Carbon::setTestNow('2026-12-03 09:00');
        $p = Permohonan::factory()->udang()->create(['tanggal_verifikasi' => '2026-12-01']);

        $this->assertSame(StatusCesium::BelumDicek, $p->status_cek_cesium);
        $this->assertSame('2026-12-08', $p->batas_submit->format('Y-m-d')); // +7 hari
        $this->assertFalse($p->lewat_batas_submit);

        // Mengubah pengaturan tidak mengubah batas submit yang sudah tersimpan…
        Pengaturan::simpan('batas_submit_hari', '9');
        $p->update(['produk' => 'Udang beku']);
        $this->assertSame('2026-12-08', $p->fresh()->batas_submit->format('Y-m-d'));

        // …tapi berlaku jika tanggal verifikasinya diubah.
        $p->update(['tanggal_verifikasi' => '2026-12-02']);
        $this->assertSame('2026-12-11', $p->batas_submit->format('Y-m-d'));

        Carbon::setTestNow('2026-12-20');
        $this->assertTrue($p->fresh()->lewat_batas_submit);
    }

    public function test_hapus_centang_udang_mengosongkan_data_udang(): void
    {
        $p = Permohonan::factory()->udang()->create();
        $p->update(['terkait_udang_usa' => false]);

        $this->assertNull($p->lhu_id);
        $this->assertNull($p->nomor_po);
        $this->assertNull($p->batas_submit);
        $this->assertNull($p->status_cek_cesium);
    }

    public function test_tanpa_lhu_cek_cesium_belum_dimulai(): void
    {
        $p = Permohonan::factory()->ok()->create(['terkait_udang_usa' => true]);

        $this->assertNull($p->status_cek_cesium);
        $this->assertNull($p->batas_submit);

        $p->update(['lhu_id' => Lhu::factory()->create()->id]);
        $this->assertSame(StatusCesium::BelumDicek, $p->status_cek_cesium);
    }

    public function test_rantai_status_sampai_selesai(): void
    {
        $p = Permohonan::factory()->ok()->create();

        $p->update(['status_cetak' => StatusCetak::SiapCetak]);
        $this->assertSame(StatusHcDicetak::Belum, $p->status_hc_dicetak);
        $this->assertSame(StatusDokumen::LanjutCetak, $p->status_dokumen);

        $p->update(['status_hc_dicetak' => StatusHcDicetak::SudahTercetak]);
        $this->assertSame(StatusPnbp::BelumTerbayar, $p->status_pnbp);
        $this->assertSame(StatusDokumen::LanjutBayar, $p->status_dokumen);

        $p->update(['status_pnbp' => StatusPnbp::SudahTerbayar]);
        $this->assertSame(StatusDokumen::Selesai, $p->status_dokumen);
    }

    public function test_status_turunan_dikosongkan_lagi_saat_syaratnya_dibatalkan(): void
    {
        $p = Permohonan::factory()->ok()->create();
        $p->update(['status_cetak' => StatusCetak::SiapCetak]);
        $p->update(['status_hc_dicetak' => StatusHcDicetak::SudahTercetak]);
        $this->assertSame(StatusPnbp::BelumTerbayar, $p->status_pnbp);

        $p->update(['status_hc_dicetak' => StatusHcDicetak::Belum]);
        $this->assertNull($p->status_pnbp, 'PNBP "Belum Terbayar" hilang saat HC batal tercetak');
        $this->assertSame(StatusDokumen::LanjutCetak, $p->status_dokumen);

        $p->update(['status_cetak' => StatusCetak::Belum]);
        $this->assertNull($p->status_hc_dicetak, 'HC "Belum" hilang saat tidak lagi Siap Cetak');
        $this->assertSame(StatusDokumen::LanjutInput23, $p->status_dokumen);

        $p->update(['status_verifikasi' => StatusVerifikasi::Tolak]);
        $this->assertNull($p->status_cetak);
        $this->assertSame(StatusDokumen::Ditolak, $p->status_dokumen);

        $udang = Permohonan::factory()->udang()->create();
        $udang->update(['status_verifikasi' => StatusVerifikasi::Batal]);
        $this->assertNull($udang->status_cek_cesium, 'cek Cesium "Belum Dicek" hilang saat tidak OK');
        $this->assertNull($udang->batas_submit);
    }

    public function test_status_yang_sudah_diisi_petugas_tidak_ditimpa_aturan_otomatis(): void
    {
        $p = Permohonan::factory()->udang()->create();
        $p->update(['status_cek_cesium' => StatusCesium::Ok]);
        $p->update(['produk' => 'Udang beku']);
        $this->assertSame(StatusCesium::Ok, $p->fresh()->status_cek_cesium);

        $p->update(['status_cetak' => StatusCetak::SiapCetak, 'status_hc_dicetak' => StatusHcDicetak::SudahTercetak, 'status_pnbp' => StatusPnbp::SudahTerbayar]);
        $p->update(['tanggal_ambil_hc' => '2026-12-03']);
        $this->assertSame(StatusPnbp::SudahTerbayar, $p->fresh()->status_pnbp, 'tidak dikembalikan ke Belum Terbayar');
        $this->assertSame(StatusDokumen::Selesai, $p->fresh()->status_dokumen);
    }

    public function test_status_dokumen_tidak_bisa_diisi_manual(): void
    {
        $p = Permohonan::factory()->create();
        $p->forceFill(['status_dokumen' => StatusDokumen::Selesai])->save();

        $this->assertSame(StatusDokumen::ProsesVerifikasi, $p->fresh()->status_dokumen);
    }

    public function test_noref_lengkap_memakai_prefix_pengaturan(): void
    {
        $p = Permohonan::factory()->ok()->create(['nomor_referensi_hc' => '12431', 'tahun_referensi' => 2026]);

        $this->assertSame('04.0-S-12431-2026', $p->noref_lengkap);
    }
}
