<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BuatAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_membuat_admin_dengan_sandi_acak_dan_seed_role_otomatis(): void
    {
        $this->artisan('akun:buat-admin', ['email' => 'admin@contoh.test', '--acak' => true])
            ->expectsOutputToContain('Akun admin dibuat')
            ->expectsOutputToContain('hanya tampil sekali')
            ->assertSuccessful();

        $admin = User::where('email', 'admin@contoh.test')->firstOrFail();

        $this->assertTrue($admin->hasRole('admin_kesra'));
        $this->assertTrue($admin->can('kelola-akun'));
        $this->assertTrue($admin->can('edit-konten'));
        $this->assertTrue($admin->can('terbitkan-konten'));
        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue(Hash::check('x', $admin->password) === false);
    }

    public function test_admin_baru_dapat_membuka_panel(): void
    {
        $this->artisan('akun:buat-admin', ['email' => 'admin@contoh.test', '--acak' => true])->assertSuccessful();

        $admin = User::where('email', 'admin@contoh.test')->firstOrFail();
        $admin->saveAppAuthenticationSecret(AppAuthentication::make()->generateSecret());

        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    public function test_menolak_surel_ganda_tanpa_mengubah_akun_lama(): void
    {
        $lama = User::factory()->create(['email' => 'ada@contoh.test', 'password' => 'RahasiaLama123']);

        $this->artisan('akun:buat-admin', ['email' => 'ada@contoh.test', '--acak' => true])->assertFailed();

        $this->assertTrue(Hash::check('RahasiaLama123', $lama->fresh()->password));
        $this->assertFalse($lama->fresh()->hasRole('admin_kesra'));
    }

    public function test_menolak_surel_tidak_valid(): void
    {
        $this->artisan('akun:buat-admin', ['email' => 'bukan-surel', '--acak' => true])->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}
