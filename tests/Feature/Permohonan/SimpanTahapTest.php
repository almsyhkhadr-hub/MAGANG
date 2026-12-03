<?php

namespace Tests\Feature\Permohonan;

use App\Enums\Peran;
use App\Enums\StatusCesium;
use App\Enums\StatusCetak;
use App\Enums\StatusDokumen;
use App\Enums\StatusHcDicetak;
use App\Enums\StatusPnbp;
use App\Enums\StatusVerifikasi;
use App\Enums\Tahap;
use App\Models\CetakUlang;
use App\Models\KodeBlanko;
use App\Models\Pegawai;
use App\Models\Permohonan;
use App\Models\Upi;
use App\Models\User;
use App\Services\Permohonan\SimpanTahap;
use App\Support\RiwayatPermohonan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/** Hak mengisi tahap, petugas otomatis, dan aturan bisnis lintas kolom. */
class SimpanTahapTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private SimpanTahap $simpan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->simpan = app(SimpanTahap::class);
    }

    private function userDenganPegawai(Peran ...$peran): User
    {
        $user = $this->buatUser(...$peran);
        $user->update(['pegawai_id' => Pegawai::factory()->verifikator()->create()->id]);

        return $user->fresh();
    }

    private function dataInput1(array $ubah = []): array
    {
        return $ubah + [
            'tanggal_permohonan' => '2026-12-03',
            'nomor_aju' => '123',
            'upi_id' => Upi::factory()->create()->id,
            'negara_id' => 1,
            'tanggal_keberangkatan' => '2026-12-06',
            'verifikator_id' => Pegawai::factory()->verifikator()->create()->id,
        ];
    }

    public function test_front_membuat_permohonan_dan_petugas_terisi_otomatis(): void
    {
        Carbon::setTestNow('2026-12-03 08:15');
        $front = $this->buatUser(Peran::Front);

        $p = $this->simpan->buat($this->dataInput1(), $front);

        $this->assertSame('00123', $p->nomor_aju);
        $this->assertSame($front->id, $p->input1_oleh);
        $this->assertSame('2026-12-03 08:15', $p->input1_pada->format('Y-m-d H:i'));
        $this->assertSame('Input 1 (Front)', Activity::query()->latest('id')->value('description'));
    }

    public function test_peran_lain_tidak_bisa_membuat_permohonan(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->simpan->buat($this->dataInput1(), $this->buatUser(Peran::Verifikator));
    }

    public function test_nomor_aju_unik_per_tahun_termasuk_yang_dihapus(): void
    {
        $front = $this->buatUser(Peran::Front);
        $lama = $this->simpan->buat($this->dataInput1(['nomor_aju' => '00777']), $front);

        // Tahun berbeda: boleh.
        $this->simpan->buat($this->dataInput1(['nomor_aju' => '777', 'tanggal_permohonan' => '2027-01-02']), $front);

        // Tahun sama: ditolak, walaupun permohonan lama sudah dihapus.
        $lama->delete();
        try {
            $this->simpan->buat($this->dataInput1(['nomor_aju' => '777']), $front);
            $this->fail('Seharusnya ditolak');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('nomor_aju', $e->errors());
            $this->assertStringContainsString('sudah dihapus', $e->errors()['nomor_aju'][0]);
        }
    }

    public function test_verifikator_mengisi_verifikasi(): void
    {
        $verifikator = $this->userDenganPegawai(Peran::Verifikator);
        $p = Permohonan::factory()->create();

        $this->simpan->simpan($p, Tahap::Verifikasi, [
            'tanggal_verifikasi' => '2026-12-03', 'status_verifikasi' => 'OK', 'nomor_aju' => '99999',
        ], $verifikator);

        $p->refresh();
        $this->assertSame(StatusVerifikasi::Ok, $p->status_verifikasi);
        $this->assertSame($verifikator->id, $p->verifikasi_oleh);
        $this->assertNotSame('99999', $p->nomor_aju, 'kolom di luar tahap diabaikan');
        $this->assertSame($verifikator->pegawai->nama, $p->namaPetugas(Tahap::Verifikasi));
    }

    public function test_tahap_lanjutan_baru_terbuka_setelah_verifikasi_ok(): void
    {
        $p = Permohonan::factory()->create();

        $this->expectException(AuthorizationException::class);
        $this->expectExceptionMessage('Status verifikasi belum OK');
        $this->simpan->simpan($p, Tahap::Input2, ['produk' => 'Tuna'], $this->buatUser(Peran::Input2));
    }

    public function test_alur_longgar_tahap_boleh_diisi_tidak_berurutan(): void
    {
        $p = Permohonan::factory()->ok()->create();
        $kode = KodeBlanko::query()->create(['kode' => 'F', 'keterangan' => 'USA']);

        // Seri HC sebelum Siap Cetak, dan arsip sebelum HC tercetak (keputusan 10).
        $this->simpan->simpan($p, Tahap::Input5, ['kode_blanko_id' => $kode->id, 'nomor_seri_hc' => '260000001', 'tanggal_ambil_blanko' => '2026-12-03'], $this->buatUser(Peran::Input5));
        $this->simpan->simpan($p, Tahap::Penyerahan, ['tanggal_ambil_hc' => '2026-12-04'], $this->buatUser(Peran::Front));

        $this->assertSame('260000001', $p->fresh()->nomor_seri_hc);
        $this->assertSame('2026-12-04', $p->fresh()->tanggal_ambil_hc->format('Y-m-d'));
    }

    public function test_siap_cetak_tidak_menunggu_input2(): void
    {
        $p = Permohonan::factory()->ok()->create();

        $this->simpan->simpan($p, Tahap::Input3, ['status_cetak' => 'SIAP_CETAK'], $this->buatUser(Peran::Input3));

        $this->assertFalse($p->input2Lengkap());
        $this->assertSame(StatusCetak::SiapCetak, $p->fresh()->status_cetak); // keputusan 11
    }

    public function test_udang_siap_cetak_diblokir_sampai_cesium_ok(): void
    {
        $p = Permohonan::factory()->udang()->create();
        $input3 = $this->buatUser(Peran::Input3);

        try {
            $this->simpan->simpan($p, Tahap::Input3, ['status_cetak' => 'SIAP_CETAK'], $input3);
            $this->fail('Seharusnya diblokir');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status_cetak', $e->errors());
        }
        $this->assertSame(StatusCetak::Belum, $p->fresh()->status_cetak);

        $petugas = Pegawai::factory()->count(2)->create();
        $this->simpan->simpan($p->fresh(), Tahap::Scanning, [
            'status_cek_cesium' => 'OK', 'petugas_scanning' => $petugas->pluck('id')->all(),
        ], $this->buatUser(Peran::ScanningCesium));

        $this->simpan->simpan($p->fresh(), Tahap::Input3, ['status_cetak' => 'SIAP_CETAK'], $input3);
        $p->refresh();
        $this->assertSame(StatusCetak::SiapCetak, $p->status_cetak);
        $this->assertSame(StatusCesium::Ok, $p->status_cek_cesium);
        $this->assertCount(2, $p->petugasScanning);
    }

    public function test_sudah_tercetak_wajib_siap_cetak_dulu(): void
    {
        $p = Permohonan::factory()->ok()->create();

        $this->expectException(ValidationException::class);
        $this->simpan->simpan($p, Tahap::Cetak, ['status_hc_dicetak' => 'SUDAH_TERCETAK'], $this->buatUser(Peran::PetugasCetak));
    }

    public function test_nomor_po_dobel_ditolak_kecuali_permohonan_lama_batal(): void
    {
        $verifikator = $this->userDenganPegawai(Peran::Verifikator);
        $lama = Permohonan::factory()->udang()->create(['nomor_po' => 'po-123']);
        $baru = Permohonan::factory()->create();
        $data = ['tanggal_verifikasi' => '2026-12-03', 'status_verifikasi' => 'OK', 'terkait_udang_usa' => true, 'nomor_po' => ' PO-123 '];

        try {
            $this->simpan->simpan($baru, Tahap::Verifikasi, $data, $verifikator);
            $this->fail('Seharusnya ditolak');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('nomor_po', $e->errors());
        }

        $lama->update(['status_verifikasi' => StatusVerifikasi::Batal]);
        $this->simpan->simpan($baru->fresh(), Tahap::Verifikasi, $data, $verifikator);
        $this->assertSame('PO-123', $baru->fresh()->nomor_po);
    }

    public function test_nomor_seri_tidak_boleh_sama_dengan_cetak_ulang(): void
    {
        $kode = KodeBlanko::query()->create(['kode' => 'F', 'keterangan' => 'USA']);
        $lain = Permohonan::factory()->ok()->create();
        CetakUlang::query()->create(['permohonan_id' => $lain->id, 'kode_blanko_id' => $kode->id, 'nomor_seri_hc' => '260000009', 'tanggal_ambil_blanko' => '2026-12-01']);

        $this->expectException(ValidationException::class);
        $this->simpan->simpan(Permohonan::factory()->ok()->create(), Tahap::Input5,
            ['kode_blanko_id' => $kode->id, 'nomor_seri_hc' => '260000009', 'tanggal_ambil_blanko' => '2026-12-03'],
            $this->buatUser(Peran::Input5));
    }

    public function test_setelah_selesai_data_inti_terkunci_kecuali_admin_penyerahan_dan_arsip(): void
    {
        $p = Permohonan::factory()->ok()->create([
            'status_cetak' => StatusCetak::SiapCetak,
            'status_hc_dicetak' => StatusHcDicetak::SudahTercetak,
            'status_pnbp' => StatusPnbp::SudahTerbayar,
        ]);
        $this->assertSame(StatusDokumen::Selesai, $p->status_dokumen);

        // Penyerahan & arsip tetap bisa (keputusan 12).
        $this->simpan->simpan($p, Tahap::Penyerahan, ['tanggal_ambil_hc' => '2026-12-04'], $this->buatUser(Peran::Front));
        $this->assertNotNull($p->fresh()->tanggal_ambil_hc);

        // Admin boleh mengubah data inti.
        $this->simpan->simpan($p->fresh(), Tahap::Input2, ['produk' => 'Tuna loin'], $this->buatUser(Peran::Admin));
        $this->assertSame('Tuna loin', $p->fresh()->produk);

        // Peran Input 2 tidak.
        $this->expectException(AuthorizationException::class);
        $this->expectExceptionMessage('sudah Selesai');
        $this->simpan->simpan($p->fresh(), Tahap::Input2, ['produk' => 'Lain'], $this->buatUser(Peran::Input2));
    }

    public function test_simpan_tanpa_perubahan_tidak_mengganti_petugas(): void
    {
        $p = Permohonan::factory()->ok()->create(['produk' => 'Tuna']);
        $pertama = $this->buatUser(Peran::Input2);
        $this->simpan->simpan($p, Tahap::Input2, ['produk' => 'Tuna beku'], $pertama);

        $this->simpan->simpan($p->fresh(), Tahap::Input2, ['produk' => 'Tuna beku'], $this->buatUser(Peran::Input2));

        $this->assertSame($pertama->id, $p->fresh()->input2_oleh);
    }

    public function test_riwayat_mencatat_tahap_dan_perubahan_petugas_scanning(): void
    {
        $p = Permohonan::factory()->udang()->create();
        $petugas = Pegawai::factory()->create(['nama' => 'Petugas Uji']);

        $this->simpan->simpan($p, Tahap::Scanning, ['status_cek_cesium' => 'OK', 'petugas_scanning' => [$petugas->id]], $this->buatUser(Peran::ScanningCesium));

        $log = Activity::query()->where('subject_id', $p->id)->where('description', 'Scanning Cesium-137')->get();
        $this->assertCount(2, $log); // isian tahap + pivot petugas
        $semua = $log->flatMap(fn ($a) => RiwayatPermohonan::perubahan($a))->keyBy('kolom');
        $this->assertSame('OK', $semua['Status cek Cesium']['baru']);
        $this->assertSame('Belum Dicek', $semua['Status cek Cesium']['lama']);
        $this->assertSame('Petugas Uji', $semua['Petugas scanning']['baru']);
    }

    public function test_riwayat_menampilkan_tanggal_sesuai_zona_waktu_aplikasi(): void
    {
        // Tanggal disimpan di log sebagai UTC; 3 Des 00:00 WIB = 2 Des 17:00 UTC.
        $p = $this->simpan->buat($this->dataInput1(['tanggal_permohonan' => '2026-12-03']), $this->userDenganPegawai(Peran::Front));
        $this->simpan->simpan($p, Tahap::Verifikasi, ['tanggal_verifikasi' => '2026-12-03', 'status_verifikasi' => 'OK'], $this->userDenganPegawai(Peran::Verifikator));

        $dibuat = $p->activities()->where('event', 'created')->sole();
        $isi = collect(RiwayatPermohonan::perubahan($dibuat))->keyBy('kolom');
        $this->assertSame('03/12/2026', $isi['Tanggal permohonan']['baru']);
        $this->assertSame(Carbon::parse('2026-12-01')->translatedFormat('F Y'), $isi['Periode']['baru']);
        $this->assertArrayNotHasKey('Nomor PO', $isi->all(), 'kolom kosong tidak ditampilkan saat dibuat');

        $verifikasi = $p->activities()->where('description', 'Verifikasi')->sole();
        $ubah = collect(RiwayatPermohonan::perubahan($verifikasi))->keyBy('kolom');
        $this->assertSame('03/12/2026', $ubah['Tanggal verifikasi']['baru']);
        $this->assertNull($ubah['Tanggal verifikasi']['lama']);
    }
}
