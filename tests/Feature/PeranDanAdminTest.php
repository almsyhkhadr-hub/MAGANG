<?php

namespace Tests\Feature;

use App\Enums\Izin;
use App\Enums\Peran;
use App\Models\Negara;
use App\Models\Pengaturan;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PeranDanAdminTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_seeder_membuat_semua_peran_izin_negara_dan_pengaturan(): void
    {
        $this->assertSame(count(Peran::cases()), Role::count());
        $this->assertSame(count(Izin::cases()), Permission::count());
        $this->assertGreaterThan(240, Negara::count());
        $this->assertSame('United States', Negara::where('kode_iso2', 'US')->value('nama'));
        $this->assertSame(7, Pengaturan::angka('batas_submit_hari'));
    }

    public function test_izin_per_peran_sesuai_matriks(): void
    {
        $admin = $this->buatUser(Peran::Admin);
        $front = $this->buatUser(Peran::Front);
        $pimpinan = $this->buatUser(Peran::Pimpinan);
        $ganda = $this->buatUser(Peran::Verifikator, Peran::Input2);

        foreach (Izin::cases() as $izin) {
            $this->assertTrue($admin->can($izin->value), "admin harus punya {$izin->value}");
            $this->assertFalse($pimpinan->can($izin->value), "pimpinan tidak boleh punya {$izin->value}");
        }

        $this->assertTrue($front->can(Izin::PermohonanBuat->value));
        $this->assertFalse($front->can(Izin::TahapVerifikasi->value));

        // Satu user boleh punya beberapa peran: izinnya digabung.
        $this->assertTrue($ganda->can(Izin::TahapVerifikasi->value));
        $this->assertTrue($ganda->can(Izin::PelabuhanTambah->value));
        $this->assertFalse($ganda->can(Izin::MasterKelola->value));
    }

    public function test_seeder_ulang_tidak_membuat_data_dobel(): void
    {
        $jumlahNegara = Negara::count();
        $this->seed();

        $this->assertSame(count(Peran::cases()), Role::count());
        $this->assertSame($jumlahNegara, Negara::count());
    }

    public function test_admin_seeder_membuat_admin_dari_konfigurasi(): void
    {
        config(['simbulan.admin' => ['name' => 'Admin Uji', 'email' => 'admin@uji.test', 'password' => 'RahasiaKuat123']]);

        $this->seed(AdminSeeder::class);

        $admin = User::where('email', 'admin@uji.test')->firstOrFail();
        $this->assertTrue($admin->hasRole(Peran::Admin->value));
        $this->assertTrue(Hash::check('RahasiaKuat123', $admin->password));

        // Dijalankan ulang dengan password lain: password yang sudah ada TIDAK ditimpa.
        config(['simbulan.admin.password' => 'PasswordBaru456']);
        $this->seed(AdminSeeder::class);
        $this->assertTrue(Hash::check('RahasiaKuat123', $admin->fresh()->password));
        $this->assertSame(1, User::where('email', 'admin@uji.test')->count());
    }

    public function test_admin_seeder_menolak_password_lemah(): void
    {
        config(['simbulan.admin' => ['name' => 'Admin', 'email' => 'admin@uji.test', 'password' => 'admin123']]);

        $this->expectException(RuntimeException::class);
        $this->seed(AdminSeeder::class);
    }

    public function test_admin_seeder_dilewati_jika_email_kosong(): void
    {
        $this->assertSame(0, User::count()); // phpunit.xml mengosongkan ADMIN_EMAIL
    }
}
