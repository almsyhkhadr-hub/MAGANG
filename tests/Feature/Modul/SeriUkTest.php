<?php

namespace Tests\Feature\Modul;

use App\Enums\Peran;
use App\Enums\StatusSeriUk;
use App\Enums\StatusVerifikasi;
use App\Filament\Resources\Permohonan\Pages\LihatPermohonan;
use App\Filament\Resources\Permohonan\RelationManagers\SeriUkRelationManager;
use App\Filament\Resources\SeriUk\Pages\DaftarSeriUk;
use App\Models\Negara;
use App\Models\Pengaturan;
use App\Models\Permohonan;
use App\Models\SeriUk;
use App\Services\SeriUk\PenomoranSeriUk;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/** Penomoran seri UK: format, urutan per tahun, nomor batal hangus, hak akses. */
class SeriUkTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private PenomoranSeriUk $penomoran;

    protected function setUp(): void
    {
        parent::setUp();
        $this->penomoran = app(PenomoranSeriUk::class);
        Carbon::setTestNow('2026-12-03 10:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function permohonanUk(array $ubah = []): Permohonan
    {
        return Permohonan::factory()->ok()->create(['negara_id' => Negara::where('kode_iso2', 'GB')->value('id')] + $ubah);
    }

    public function test_nomor_berurutan_dengan_format_uk_tahun_kode_upt(): void
    {
        $input3 = $this->buatUser(Peran::Input3);

        $a = $this->penomoran->ambil($this->permohonanUk(), $input3);
        $b = $this->penomoran->ambil($this->permohonanUk(), $input3);

        $this->assertSame('UK26040001', $a->nomor_seri);
        $this->assertSame('UK26040002', $b->nomor_seri);
        $this->assertSame(StatusSeriUk::Draft, $a->status);
        $this->assertSame($input3->id, $a->dibuat_oleh);
    }

    public function test_urutan_mulai_lagi_tiap_tahun_dan_kode_upt_dari_pengaturan(): void
    {
        $input3 = $this->buatUser(Peran::Input3);
        $this->penomoran->ambil($this->permohonanUk(), $input3);

        Carbon::setTestNow('2027-01-02 08:00');
        Pengaturan::simpan('kode_seri_uk', '07');

        $this->assertSame('UK27070001', $this->penomoran->ambil($this->permohonanUk(), $input3)->nomor_seri);
    }

    public function test_hanya_untuk_tujuan_uk_yang_sudah_ok_dan_belum_punya_nomor(): void
    {
        $input3 = $this->buatUser(Peran::Input3);

        foreach ([
            Permohonan::factory()->ok()->create(), // tujuan JP
            $this->permohonanUk(['status_verifikasi' => null]),
            $this->permohonanUk(['status_verifikasi' => StatusVerifikasi::Tolak]),
        ] as $p) {
            try {
                $this->penomoran->ambil($p, $input3);
                $this->fail('seharusnya ditolak');
            } catch (ValidationException) {
                $this->assertSame(0, SeriUk::count());
            }
        }

        $p = $this->permohonanUk();
        $this->penomoran->ambil($p, $input3);
        $this->expectException(ValidationException::class);
        $this->penomoran->ambil($p, $input3);
    }

    public function test_nomor_draft_yang_dibatalkan_hangus_dan_tidak_dipakai_ulang(): void
    {
        $input3 = $this->buatUser(Peran::Input3);
        $p = $this->permohonanUk();

        $pertama = $this->penomoran->ambil($p, $input3);
        $this->penomoran->batalkan($pertama, $input3, 'Salah permohonan');
        $kedua = $this->penomoran->ambil($p, $input3);

        $this->assertSame(StatusSeriUk::Batal, $pertama->fresh()->status);
        $this->assertSame('Salah permohonan', $pertama->fresh()->keterangan);
        $this->assertSame('UK26040002', $kedua->nomor_seri);
        $this->assertSame($kedua->id, $p->seriUkAktif()->id);
    }

    public function test_nomor_final_tidak_bisa_dibatalkan(): void
    {
        $input3 = $this->buatUser(Peran::Input3);
        $seri = $this->penomoran->ambil($this->permohonanUk(), $input3);
        $this->penomoran->finalkan($seri, $input3);

        $this->expectException(ValidationException::class);
        $this->penomoran->batalkan($seri->fresh(), $input3, 'coba');
    }

    public function test_hanya_input3_dan_admin_yang_boleh(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->penomoran->ambil($this->permohonanUk(), $this->buatUser(Peran::Front));
    }

    public function test_ambil_dan_finalkan_lewat_halaman(): void
    {
        $p = $this->permohonanUk();
        $this->actingAs($this->buatUser(Peran::Input3));

        Livewire::test(DaftarSeriUk::class)
            ->callAction('ambil_seri_uk', data: ['permohonan_id' => $p->id])
            ->assertHasNoFormErrors()
            ->assertNotified('Nomor UK26040001 dibuat (draft).');

        $seri = SeriUk::sole();
        Livewire::test(DaftarSeriUk::class)
            ->callAction(TestAction::make('finalkan')->table($seri))
            ->assertTableActionHidden('batalkan', $seri);

        $this->assertSame(StatusSeriUk::Final, $seri->fresh()->status);
    }

    public function test_tab_seri_uk_di_detail_permohonan(): void
    {
        $uk = $this->permohonanUk();
        $this->actingAs($this->buatUser(Peran::Input3));

        Livewire::test(SeriUkRelationManager::class, ['ownerRecord' => $uk, 'pageClass' => LihatPermohonan::class])
            ->callAction(TestAction::make('ambil_seri_uk')->table())
            ->assertNotified('Nomor UK26040001 dibuat (draft).');

        $this->assertTrue(SeriUkRelationManager::canViewForRecord($uk, LihatPermohonan::class));
        $this->assertFalse(SeriUkRelationManager::canViewForRecord(Permohonan::factory()->ok()->create(), LihatPermohonan::class));
    }
}
