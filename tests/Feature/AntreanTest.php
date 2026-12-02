<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/** PRD bagian 11: tiga antrean Horizon dan akses dasbor. */
class AntreanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    private function dengan(string $role): User
    {
        $u = User::factory()->create();
        $u->assignRole($role);

        return $u;
    }

    public function test_tiga_antrean_dengan_batas_waktu_sesuai_prd(): void
    {
        $supervisor = config('horizon.defaults');

        $this->assertSame(['notifikasi'], $supervisor['notifikasi']['queue']);
        $this->assertSame(['default'], $supervisor['umum']['queue']);
        $this->assertSame(['berat'], $supervisor['berat']['queue']);
        $this->assertSame(600, $supervisor['berat']['timeout']);
        $this->assertGreaterThan($supervisor['umum']['timeout'], $supervisor['berat']['timeout']);

        foreach ($supervisor as $s) {
            $this->assertSame('redis', $s['connection']);
        }

        foreach (['production', 'staging', 'local'] as $env) {
            $this->assertEqualsCanonicalizing(['notifikasi', 'umum', 'berat'], array_keys(config("horizon.environments.{$env}")));
        }
    }

    public function test_hanya_admin_kesra_boleh_melihat_dasbor_antrean(): void
    {
        $this->assertTrue(Gate::forUser($this->dengan('admin_kesra'))->allows('viewHorizon'));

        foreach (['pemohon', 'operator_desa', 'kasi_kecamatan', 'camat', 'mui_kecamatan', 'mui_kabupaten', 'pimpinan'] as $role) {
            $this->assertFalse(Gate::forUser($this->dengan($role))->allows('viewHorizon'), $role);
        }

        $this->assertFalse(Gate::allows('viewHorizon'), 'tamu');
    }

    public function test_rute_dasbor_menolak_tamu_dan_non_admin(): void
    {
        $this->get('/horizon')->assertForbidden();
        $this->actingAs($this->dengan('pemohon'))->get('/horizon')->assertForbidden();
    }

    public function test_konfigurasi_docker_compose_konsisten_dengan_aplikasi(): void
    {
        $compose = (string) file_get_contents(base_path('docker-compose.yml'));

        foreach (['CACHE_STORE: redis', 'SESSION_DRIVER: redis', 'QUEUE_CONNECTION: redis', 'DB_HOST: mysql', 'REDIS_HOST: redis'] as $baris) {
            $this->assertStringContainsString($baris, $compose);
        }

        $this->assertStringContainsString('php artisan horizon', $compose);
        $this->assertFileExists(base_path('docker/php/entrypoint.sh'));
        $this->assertStringContainsString('storage/app/public', (string) file_get_contents(base_path('docker/php/entrypoint.sh')));
        $this->assertStringContainsString('location /storage/', (string) file_get_contents(base_path('docker/nginx/default.conf')));
    }
}
