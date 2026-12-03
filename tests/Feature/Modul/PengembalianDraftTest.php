<?php

namespace Tests\Feature\Modul;

use App\Enums\Peran;
use App\Filament\Resources\PengembalianDraft\Pages\DaftarPengembalianDraft;
use App\Filament\Resources\Permohonan\Pages\LihatPermohonan;
use App\Filament\Resources\Permohonan\RelationManagers\PengembalianDraftRelationManager;
use App\Models\PengembalianDraft;
use App\Models\Permohonan;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Pengembalian draft: UPI & no aju dari permohonan, seri blanko otomatis, hak akses. */
class PengembalianDraftTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_front_mencatat_dan_seri_blanko_terisi_dari_permohonan(): void
    {
        $p = Permohonan::factory()->ok()->create(['nomor_seri_hc' => '260028964']);
        $front = $this->buatUser(Peran::Front);
        $this->actingAs($front);

        Livewire::test(DaftarPengembalianDraft::class)
            ->mountAction(CreateAction::class)
            ->fillForm(['permohonan_id' => $p->id])
            ->assertSchemaStateSet(['nomor_seri_blanko' => '260028964'])
            ->fillForm(['tanggal_pengembalian' => '2026-12-03', 'perubahan_data' => ' Revisi  ETD '])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $draft = PengembalianDraft::sole();
        $this->assertSame($p->id, $draft->permohonan_id);
        $this->assertSame('Revisi ETD', $draft->perubahan_data);
        $this->assertSame($front->id, $draft->dibuat_oleh);
    }

    public function test_dari_detail_permohonan_tanpa_memilih_permohonan(): void
    {
        $p = Permohonan::factory()->ok()->create();
        $this->actingAs($this->buatUser(Peran::Input3));

        Livewire::test(PengembalianDraftRelationManager::class, ['ownerRecord' => $p, 'pageClass' => LihatPermohonan::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), data: [
                'tanggal_pengembalian' => '2026-12-03', 'perubahan_data' => 'Revisi nama kapal',
                'keterangan' => 'Jangan disubmit USFDA dulu',
            ])
            ->assertHasNoFormErrors();

        $this->assertSame($p->id, PengembalianDraft::sole()->permohonan_id);
    }

    public function test_peran_lain_hanya_melihat(): void
    {
        $this->actingAs($this->buatUser(Peran::Input2));

        $this->get('/pengembalian-draft')->assertOk();
        Livewire::test(DaftarPengembalianDraft::class)->assertActionHidden(CreateAction::class);
    }
}
