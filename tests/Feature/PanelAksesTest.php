<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Filament\Resources\Pengguna\Pages\BuatPengguna;
use App\Filament\Resources\Pengguna\Pages\UbahPengguna;
use App\Models\Pegawai;
use App\Models\Pelabuhan;
use App\Models\Upi;
use App\Models\User;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Login, hak akses halaman, dan pengelolaan akun pengguna. */
class PanelAksesTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public static function halamanAdmin(): array
    {
        return [
            ['/'], ['/master/upi'], ['/master/pegawai'], ['/master/negara'], ['/master/pelabuhan'],
            ['/master/kode-blanko'], ['/master/box-arsip'], ['/master/lab-lhu'],
            ['/pengaturan/pengguna'], ['/pengaturan/pengguna/buat'], ['/pengaturan/aplikasi'],
        ];
    }

    #[DataProvider('halamanAdmin')]
    public function test_admin_bisa_membuka_semua_halaman(string $url): void
    {
        $this->actingAs($this->buatUser(Peran::Admin))->get($url)->assertOk();
    }

    public function test_tamu_diarahkan_ke_login_dan_tidak_ada_registrasi(): void
    {
        $this->get('/master/upi')->assertRedirect('/login');
        $this->get('/login')->assertOk();
        $this->assertFalse(Route::has('filament.admin.auth.register'));
        $this->get('/register')->assertNotFound();
    }

    public function test_login_dibatasi_setelah_banyak_percobaan_gagal(): void
    {
        User::factory()->create(['email' => 'petugas@uji.test']);

        for ($i = 0; $i < 6; $i++) {
            $hasil = Livewire::test(Login::class)
                ->fillForm(['email' => 'petugas@uji.test', 'password' => 'salah-'.$i])
                ->call('authenticate');
        }

        // Percobaan ke-6 dalam semenit ditolak oleh pembatas (bukan sekadar "password salah").
        $hasil->assertNotified();
        $this->assertGuest();
    }

    public function test_user_tanpa_peran_atau_nonaktif_tidak_bisa_masuk_panel(): void
    {
        $tanpaPeran = User::factory()->create(['aktif' => true]);
        $this->actingAs($tanpaPeran)->get('/')->assertForbidden();

        $nonaktif = $this->buatUser(Peran::Front);
        $nonaktif->update(['aktif' => false]);
        $this->actingAs($nonaktif)->get('/')->assertForbidden();
    }

    public function test_peran_biasa_hanya_melihat_master_data(): void
    {
        $front = $this->buatUser(Peran::Front);

        $this->actingAs($front)->get('/master/upi')->assertOk();
        $this->actingAs($front)->get('/pengaturan/pengguna')->assertForbidden();
        $this->actingAs($front)->get('/pengaturan/aplikasi')->assertForbidden();
        $this->assertFalse($front->can('create', Upi::class));

        // Input 2 boleh menambah pelabuhan, tapi tidak mengubah master lain.
        $input2 = $this->buatUser(Peran::Input2);
        $this->assertTrue($input2->can('create', Pelabuhan::class));
        $this->assertFalse($input2->can('create', Upi::class));
    }

    public function test_admin_membuat_pengguna_dengan_peran_dan_pegawai(): void
    {
        $this->actingAs($this->buatUser(Peran::Admin));
        $pegawai = Pegawai::create(['nama' => 'Budi Santoso', 'is_verifikator' => true]);
        $roleIds = Role::whereIn('name', [Peran::Verifikator->value, Peran::Input2->value])->pluck('id')->all();

        Livewire::test(BuatPengguna::class)
            ->fillForm([
                'name' => 'Budi',
                'email' => 'budi@uji.test',
                'password' => 'PasswordKuat123',
                'pegawai_id' => $pegawai->id,
                'roles' => $roleIds,
                'aktif' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $budi = User::where('email', 'budi@uji.test')->firstOrFail();
        $this->assertTrue($budi->hasAllRoles([Peran::Verifikator->value, Peran::Input2->value]));
        $this->assertSame($pegawai->id, $budi->pegawai_id);
        $this->assertTrue(Hash::check('PasswordKuat123', $budi->password));
    }

    public function test_password_lemah_dan_tanpa_peran_ditolak(): void
    {
        $this->actingAs($this->buatUser(Peran::Admin));

        Livewire::test(BuatPengguna::class)
            ->fillForm(['name' => 'X', 'email' => 'x@uji.test', 'password' => 'password', 'roles' => []])
            ->call('create')
            ->assertHasFormErrors(['password', 'roles' => 'required']);

        $this->assertDatabaseMissing('users', ['email' => 'x@uji.test']);
    }

    public function test_password_tidak_berubah_jika_dikosongkan_saat_ubah(): void
    {
        $this->actingAs($this->buatUser(Peran::Admin));
        $user = $this->buatUser(Peran::Front);
        $hashLama = $user->password;

        Livewire::test(UbahPengguna::class, ['record' => $user->getRouteKey()])
            ->fillForm(['name' => 'Nama Baru', 'password' => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Nama Baru', $user->fresh()->name);
        $this->assertSame($hashLama, $user->fresh()->password);
    }

    public function test_admin_tidak_bisa_mengunci_dirinya_sendiri(): void
    {
        $admin = $this->buatUser(Peran::Admin);
        $this->actingAs($admin);
        $front = Role::findByName(Peran::Front->value)->id;

        Livewire::test(UbahPengguna::class, ['record' => $admin->getRouteKey()])
            ->assertFormFieldIsDisabled('aktif')
            ->fillForm(['roles' => [$front]])
            ->call('save')
            ->assertHasFormErrors(['roles']);

        $this->assertTrue($admin->fresh()->hasRole(Peran::Admin->value));
        $this->assertFalse($admin->can('delete', $admin));
    }

    public function test_satu_pegawai_hanya_untuk_satu_akun(): void
    {
        $this->actingAs($this->buatUser(Peran::Admin));
        $pegawai = Pegawai::create(['nama' => 'Citra']);
        $this->buatUser(Peran::Front)->update(['pegawai_id' => $pegawai->id]);

        Livewire::test(BuatPengguna::class)
            ->fillForm([
                'name' => 'Citra 2', 'email' => 'citra2@uji.test', 'password' => 'PasswordKuat123',
                'pegawai_id' => $pegawai->id, 'roles' => [Role::findByName(Peran::Front->value)->id],
            ])
            ->call('create')
            ->assertHasFormErrors(['pegawai_id']);
    }
}
