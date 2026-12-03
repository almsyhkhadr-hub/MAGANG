<?php

namespace Tests\Feature\Modul;

use App\Enums\Peran;
use App\Enums\StatusVerifikasi;
use App\Filament\Pages\Modul\RekapPemakaianLhu;
use App\Filament\Resources\Lhu\Pages\DaftarLhu;
use App\Filament\Resources\Permohonan\Pages\LihatPermohonan;
use App\Models\LabLhu;
use App\Models\Lhu;
use App\Models\Permohonan;
use App\Models\Upi;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Register LHU: pemakaian dihitung dari permohonan, kuota jumlah PO, hak akses. */
class LhuTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function pakai(Lhu $lhu, array $ubah = []): Permohonan
    {
        return Permohonan::factory()->udang()->create(['lhu_id' => $lhu->id] + $ubah);
    }

    public function test_pemakaian_tidak_menghitung_permohonan_berhenti_dan_yang_dihapus(): void
    {
        $lhu = Lhu::factory()->create();
        $this->pakai($lhu);
        $this->pakai($lhu, ['status_verifikasi' => null]); // belum diverifikasi tetap dihitung
        $this->pakai($lhu, ['status_verifikasi' => StatusVerifikasi::Batal]);
        $this->pakai($lhu, ['status_verifikasi' => StatusVerifikasi::Tolak]);
        $this->pakai($lhu)->delete();

        $this->assertSame(2, $lhu->jumlahPemakaian());
        $this->assertSame(2, Lhu::query()->denganPemakaian()->find($lhu->id)->pemakaian_count);
    }

    public function test_kuota_jumlah_po_hanya_menandai_bukan_memblokir(): void
    {
        $lhu = Lhu::factory()->create(['jumlah_po' => 1]);
        $this->pakai($lhu);
        $this->assertFalse($lhu->lewatKuota());
        $this->assertTrue($lhu->lewatKuota(1), 'permohonan berikutnya akan melebihi');

        $this->pakai($lhu); // tetap bisa disimpan
        $this->assertTrue($lhu->lewatKuota());
        $this->assertSame('2 / 1 PO', $lhu->ringkasanPemakaian());

        $biasa = Lhu::factory()->create(['jumlah_po' => null]);
        $this->pakai($biasa);
        $this->actingAs($this->buatUser(Peran::Pimpinan));
        Livewire::test(DaftarLhu::class)
            ->filterTable('lewat_kuota', true)
            ->assertCanSeeTableRecords([$lhu])
            ->assertCanNotSeeTableRecords([$biasa]);
    }

    public function test_form_verifikasi_memperingatkan_kuota_tetapi_tetap_menyimpan(): void
    {
        $lhu = Lhu::factory()->create(['jumlah_po' => 1]);
        $this->pakai($lhu);
        $p = Permohonan::factory()->udang()->create();
        $this->actingAs($this->buatUser(Peran::Admin));

        Livewire::test(LihatPermohonan::class, ['record' => $p->getRouteKey()])
            ->mountAction('tahap_verifikasi')
            ->fillForm(['lhu_id' => $lhu->id])
            ->assertFormFieldExists('lhu_id', fn (Select $field): bool => str_contains((string) $field->getHint(), 'Melebihi jumlah PO: pemakaian menjadi 2 dari 1'))
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $this->assertSame($lhu->id, $p->fresh()->lhu_id);
    }

    public function test_pengelola_lhu_menambah_lhu_dengan_beberapa_kode_sampel(): void
    {
        $user = $this->buatUser(Peran::PengelolaLhu);
        $this->actingAs($user);
        $undo = Repeater::fake();

        Livewire::test(DaftarLhu::class)
            ->callAction(CreateAction::class, data: [
                'nomor_lhu' => '  UJI-0001/LAB.UJI/XI/2026 ',
                'lab_lhu_id' => LabLhu::factory()->create()->id,
                'upi_id' => Upi::factory()->create()->id,
                'asal_bahan_baku' => 'BWI',
                'tanggal_pengantar' => '2026-11-20',
                'tanggal_terbit' => '2026-11-27',
                'jumlah_po' => 3,
                'sampel' => [['kode_sampel' => 'FROZEN SHRIMP (A-1)'], ['kode_sampel' => 'FROZEN SHRIMP (A-2)']],
            ])
            ->assertHasNoFormErrors();
        $undo();

        $lhu = Lhu::query()->with('sampel')->sole();
        $this->assertSame('UJI-0001/LAB.UJI/XI/2026', $lhu->nomor_lhu);
        $this->assertSame(['FROZEN SHRIMP (A-1)', 'FROZEN SHRIMP (A-2)'], $lhu->sampel->pluck('kode_sampel')->all());
        $this->assertSame(3, $lhu->jumlah_po);
        $this->assertSame($user->id, $lhu->dibuat_oleh);
    }

    public function test_tanggal_terbit_tanpa_nomor_ditolak(): void
    {
        $this->actingAs($this->buatUser(Peran::Admin));
        $undo = Repeater::fake();

        Livewire::test(DaftarLhu::class)
            ->callAction(CreateAction::class, data: [
                'lab_lhu_id' => LabLhu::factory()->create()->id,
                'upi_id' => Upi::factory()->create()->id,
                'tanggal_pengantar' => '2026-11-20',
                'tanggal_terbit' => '2026-11-19',
                'sampel' => [['kode_sampel' => 'X']],
            ])
            ->assertHasFormErrors(['nomor_lhu' => 'required_with', 'tanggal_terbit' => 'after_or_equal']);
        $undo();
    }

    public function test_peran_lain_hanya_melihat(): void
    {
        $lhu = Lhu::factory()->create();
        $this->actingAs($this->buatUser(Peran::Verifikator));

        $this->get('/lhu')->assertOk();
        $this->get("/lhu/{$lhu->id}")->assertOk()->assertSee('Pemakaian per bulan');
        Livewire::test(DaftarLhu::class)
            ->assertActionHidden(CreateAction::class)
            ->assertActionHidden(TestAction::make(DeleteAction::class)->table($lhu));
    }

    public function test_lhu_yang_sudah_dipakai_tidak_bisa_dihapus(): void
    {
        $lhu = Lhu::factory()->create();
        $this->pakai($lhu);
        $this->actingAs($this->buatUser(Peran::Admin));

        Livewire::test(DaftarLhu::class)->callAction(TestAction::make(DeleteAction::class)->table($lhu));

        $this->assertModelExists($lhu);
    }

    public function test_rekap_pemakaian_per_bulan(): void
    {
        $lhu = Lhu::factory()->create();
        $this->pakai($lhu, ['tanggal_permohonan' => '2026-11-10']);
        $this->pakai($lhu, ['tanggal_permohonan' => '2026-12-01']);
        $this->pakai($lhu, ['tanggal_permohonan' => '2026-12-02']);
        $tanpaPemakaian = Lhu::factory()->create();
        $this->actingAs($this->buatUser(Peran::Pimpinan));

        Livewire::test(RekapPemakaianLhu::class)
            ->filterTable('tahun', '2026')
            ->assertCanSeeTableRecords([$lhu])
            ->assertCanNotSeeTableRecords([$tanpaPemakaian])
            ->assertTableColumnStateSet('bulan_11', 1, $lhu)
            ->assertTableColumnStateSet('bulan_12', 2, $lhu)
            ->assertTableColumnStateSet('total_tahun', 3, $lhu);

        $this->get("/lhu/{$lhu->id}")->assertSee('Total');
    }
}
