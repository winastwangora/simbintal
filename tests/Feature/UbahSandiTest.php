<?php

namespace Tests\Feature;

use App\Filament\Pages\UbahSandi;
use App\Models\User;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Support\PeranPetugas;
use App\Modules\Audit\Models\AuditLog;
use Database\Seeders\PermissionSeeder;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Feedback QA No. 10: ubah kata sandi mandiri setelah masuk (/app dan /admin), wajib sandi lama. */
class UbahSandiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    private function pengguna(string $peran = 'pemohon', StatusAkun $status = StatusAkun::Terverifikasi): User
    {
        $u = User::factory()->create(['password' => 'KataSandiLama1']);
        $u->forceFill(['status' => $status])->save();
        $u->assignRole($peran);

        if ($peran === 'admin_kesra') {
            $u->givePermissionTo(PeranPetugas::HAK_TAMBAHAN);
            $u->saveAppAuthenticationSecret(AppAuthentication::make()->generateSecret());
        }

        return $u;
    }

    /** @return array<string, array{0: string, 1: StatusAkun}> */
    public static function peran(): array
    {
        return [
            'pemohon menunggu verifikasi' => ['pemohon', StatusAkun::MenungguVerifikasi],
            'pemohon terverifikasi' => ['pemohon', StatusAkun::Terverifikasi],
            'operator desa' => ['operator_desa', StatusAkun::Aktif],
            'admin kesra' => ['admin_kesra', StatusAkun::Aktif],
        ];
    }

    #[DataProvider('peran')]
    public function test_menu_dan_halaman_ubah_sandi_untuk_semua_peran(string $peran, StatusAkun $status): void
    {
        $this->actingAs($this->pengguna($peran, $status));

        $this->get('/app')->assertOk()->assertSee('Ubah kata sandi')->assertSee(route('app.akun.sandi'), false);
        $this->get('/app/akun/sandi')->assertOk()->assertSee('Kata sandi lama')->assertSee('Ulangi kata sandi baru');
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/app/akun/sandi')->assertRedirect('/masuk');
        $this->post('/app/akun/sandi')->assertRedirect('/masuk');
    }

    public function test_berhasil_mencabut_sesi_lain_dan_sesi_ini_tetap_masuk(): void
    {
        config(['session.driver' => 'database']);
        $u = $this->pengguna();
        DB::table('sessions')->insert(['id' => 'sesi-lain', 'user_id' => $u->id, 'payload' => '', 'last_activity' => time()]);
        $versi = $u->versi_sesi;
        $ingat = $u->remember_token;

        $this->actingAs($u)->from('/app/akun/sandi')
            ->post('/app/akun/sandi', ['sandi_lama' => 'KataSandiLama1', 'sandi' => 'KataSandiBaru9', 'sandi_confirmation' => 'KataSandiBaru9'])
            ->assertRedirect('/app/akun/sandi')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $u->refresh();
        $this->assertTrue(Hash::check('KataSandiBaru9', $u->password));
        $this->assertSame($versi + 1, $u->versi_sesi);
        $this->assertNotSame($ingat, $u->remember_token);
        $this->assertFalse(DB::table('sessions')->where('id', 'sesi-lain')->exists());
        $this->assertTrue(AuditLog::where('aksi', 'akun.ubah_sandi')->where('user_id', $u->id)->exists());

        $this->get('/app')->assertOk();
        $this->assertAuthenticatedAs($u);
    }

    public function test_sandi_lama_salah_ditolak_dan_dibatasi(): void
    {
        $u = $this->pengguna();
        $this->actingAs($u);

        for ($i = 0; $i < 5; $i++) {
            $this->from('/app/akun/sandi')->post('/app/akun/sandi', ['sandi_lama' => 'Salah12345', 'sandi' => 'KataSandiBaru9', 'sandi_confirmation' => 'KataSandiBaru9'])
                ->assertSessionHasErrors(['sandi_lama' => 'Kata sandi lama salah.']);
        }

        $this->from('/app/akun/sandi')->post('/app/akun/sandi', ['sandi_lama' => 'KataSandiLama1', 'sandi' => 'KataSandiBaru9', 'sandi_confirmation' => 'KataSandiBaru9'])
            ->assertSessionHasErrors('sandi_lama');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('sandi_lama'));
        $this->assertTrue(Hash::check('KataSandiLama1', $u->fresh()->password));
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function sandiBaruSalah(): array
    {
        return [
            'lemah' => ['pendek', 'pendek'],
            'tanpa huruf besar' => ['katasandibaru9', 'katasandibaru9'],
            'konfirmasi beda' => ['KataSandiBaru9', 'KataSandiBaru8'],
            'sama dengan lama' => ['KataSandiLama1', 'KataSandiLama1'],
        ];
    }

    #[DataProvider('sandiBaruSalah')]
    public function test_sandi_baru_tidak_sah_ditolak(string $sandi, string $konfirmasi): void
    {
        $u = $this->pengguna();

        $this->actingAs($u)->from('/app/akun/sandi')
            ->post('/app/akun/sandi', ['sandi_lama' => 'KataSandiLama1', 'sandi' => $sandi, 'sandi_confirmation' => $konfirmasi])
            ->assertSessionHasErrors('sandi')
            ->assertSessionDoesntHaveErrors('sandi_lama');

        $this->assertTrue(Hash::check('KataSandiLama1', $u->fresh()->password));
        $this->assertSame(0, $u->fresh()->versi_sesi);
    }

    public function test_panel_admin_punya_menu_dan_halaman_ubah_sandi(): void
    {
        $admin = $this->pengguna('admin_kesra', StatusAkun::Aktif);

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Ubah kata sandi')->assertSee(UbahSandi::getUrl(), false);
        $this->get(UbahSandi::getUrl())->assertOk()->assertSee('Kata sandi lama');
    }

    public function test_panel_admin_ubah_sandi_wajib_sandi_lama(): void
    {
        $admin = $this->pengguna('admin_kesra', StatusAkun::Aktif);
        $this->actingAs($admin);

        Livewire::test(UbahSandi::class)
            ->fillForm(['sandi_lama' => 'Salah12345', 'sandi' => 'KataSandiBaru9', 'sandi_confirmation' => 'KataSandiBaru9'])
            ->call('simpan')
            ->assertHasFormErrors(['sandi_lama']);
        $this->assertTrue(Hash::check('KataSandiLama1', $admin->fresh()->password));

        Livewire::test(UbahSandi::class)
            ->fillForm(['sandi_lama' => 'KataSandiLama1', 'sandi' => 'lemah', 'sandi_confirmation' => 'lemah'])
            ->call('simpan')
            ->assertHasFormErrors(['sandi']);

        Livewire::test(UbahSandi::class)
            ->fillForm(['sandi_lama' => 'KataSandiLama1', 'sandi' => 'KataSandiBaru9', 'sandi_confirmation' => 'KataSandiBaru9'])
            ->call('simpan')
            ->assertHasNoFormErrors()
            ->assertNotified('Kata sandi diperbarui');

        $admin->refresh();
        $this->assertTrue(Hash::check('KataSandiBaru9', $admin->password));
        $this->assertSame(1, $admin->versi_sesi);
        $this->assertSame(1, session('versi_sesi'));
        $this->get('/admin')->assertOk();
        $this->assertAuthenticatedAs($admin);
    }
}
