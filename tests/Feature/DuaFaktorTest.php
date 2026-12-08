<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Akun\Support\PeranPetugas;
use Database\Seeders\PermissionSeeder;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** AUTH-03 / US-1.2: Admin Kesra wajib 2FA TOTP. */
class DuaFaktorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        filament()->setCurrentPanel('admin');
    }

    private function admin(bool $dengan2fa): User
    {
        $u = User::factory()->create(['password' => 'RahasiaKuat123']);
        $u->assignRole('admin_kesra');
        $u->givePermissionTo(PeranPetugas::HAK_TAMBAHAN);

        if ($dengan2fa) {
            $u->saveAppAuthenticationSecret(AppAuthentication::make()->generateSecret());
        }

        return $u;
    }

    public function test_admin_tanpa_2fa_dipaksa_ke_halaman_aktivasi(): void
    {
        $this->actingAs($this->admin(false));

        foreach (['/admin', '/admin/konten', '/admin/menu'] as $url) {
            $this->get($url)->assertRedirect('/admin/multi-factor-authentication/set-up');
        }

        $this->get('/admin/multi-factor-authentication/set-up')->assertOk();
    }

    public function test_admin_dengan_2fa_dapat_membuka_panel(): void
    {
        $this->actingAs($this->admin(true));

        $this->get('/admin/konten')->assertOk();
    }

    public function test_login_butuh_kode_totp_setelah_kata_sandi(): void
    {
        $admin = $this->admin(true);

        $login = Livewire::test(Login::class)
            ->fillForm(['email' => $admin->email, 'password' => 'RahasiaKuat123'])
            ->call('authenticate');

        $this->assertGuest();
        $this->assertNotEmpty($login->get('userUndertakingMultiFactorAuthentication'), 'tantangan 2FA harus tampil');
    }

    public function test_kode_totp_salah_ditolak(): void
    {
        $admin = $this->admin(true);

        Livewire::test(Login::class)
            ->fillForm(['email' => $admin->email, 'password' => 'RahasiaKuat123'])
            ->call('authenticate')
            ->set('data.multiFactor.app.code', '000000')
            ->call('authenticate')
            ->assertHasErrors(['data.multiFactor.app.code']);

        $this->assertGuest();
    }

    public function test_kode_totp_benar_diterima(): void
    {
        $admin = $this->admin(true);

        Livewire::test(Login::class)
            ->fillForm(['email' => $admin->email, 'password' => 'RahasiaKuat123'])
            ->call('authenticate')
            ->set('data.multiFactor.app.code', AppAuthentication::make()->getCurrentCode($admin))
            ->call('authenticate')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($admin);
    }

    public function test_rahasia_totp_tersimpan_terenkripsi(): void
    {
        $admin = $this->admin(true);
        $polos = $admin->getAppAuthenticationSecret();

        $mentah = DB::table('users')->where('id', $admin->id)->value('app_authentication_secret');

        $this->assertNotEmpty($polos);
        $this->assertNotSame($polos, $mentah);
        $this->assertStringNotContainsString($polos, (string) $mentah);
    }
}
