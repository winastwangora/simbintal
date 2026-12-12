<?php

namespace Tests\Feature;

use App\Modules\Audit\Support\PemeriksaKonfigurasi;
use Tests\TestCase;

/** E13: daftar periksa hardening konfigurasi. */
class KeamananTest extends TestCase
{
    /** @return array<string, mixed> */
    private function produksi(): array
    {
        return [
            'app.env' => 'production', 'app.debug' => false, 'app.url' => 'https://simbintal.example.go.id',
            'session.secure' => true, 'session.http_only' => true, 'session.same_site' => 'lax', 'session.lifetime' => 30, 'session.driver' => 'redis',
            'queue.default' => 'redis', 'mail.default' => 'smtp', 'database.default' => 'mysql',
            'simbintal.blind_index_key' => base64_encode(str_repeat('a', 32)), 'simbintal.cadangan.kunci' => base64_encode(str_repeat('b', 32)),
            'simbintal.sandi.cek_bocor' => true, 'simbintal.gotenberg_url' => 'http://gotenberg:3000',
            'filesystems.disks.cadangan.root' => '/mnt/cadangan',
        ];
    }

    /** @return list<string> kode yang gagal */
    private function gagal(): array
    {
        return collect(app(PemeriksaKonfigurasi::class)->periksa())->reject(fn ($r) => $r['ok'])->pluck('kode')->all();
    }

    public function test_konfigurasi_produksi_yang_benar_lolos(): void
    {
        config($this->produksi());

        $this->assertSame([], $this->gagal());
        $this->artisan('keamanan:periksa')->assertSuccessful();
    }

    public function test_tiap_pelanggaran_terdeteksi(): void
    {
        $kasus = [
            'app.env' => ['app.env', 'local'], 'app.debug' => ['app.debug', true], 'app.url' => ['app.url', 'http://x.test'],
            'session.secure' => ['session.secure', false], 'session.http_only' => ['session.http_only', false],
            'session.same_site' => ['session.same_site', 'none'], 'session.lifetime' => ['session.lifetime', 120],
            'session.driver' => ['session.driver', 'array'], 'queue' => ['queue.default', 'sync'], 'mail' => ['mail.default', 'log'], 'db' => ['database.default', 'sqlite'],
            'blind_index_key' => ['simbintal.blind_index_key', ''], 'backup_key' => ['simbintal.cadangan.kunci', 'pendek'],
            'sandi_bocor' => ['simbintal.sandi.cek_bocor', false], 'gotenberg' => ['simbintal.gotenberg_url', ''],
        ];

        foreach ($kasus as $kode => [$kunci, $nilai]) {
            config($this->produksi());
            config([$kunci => $nilai]);
            $this->assertContains($kode, $this->gagal(), "Pelanggaran {$kode} tidak terdeteksi");
        }
    }

    public function test_surel_array_ditolak(): void
    {
        config($this->produksi());
        config(['mail.default' => 'array']);

        $this->assertContains('mail', $this->gagal());
    }

    public function test_kunci_blind_index_dan_backup_tidak_boleh_sama(): void
    {
        config($this->produksi());
        config(['simbintal.cadangan.kunci' => config('simbintal.blind_index_key')]);

        $this->assertContains('blind_index_terpisah', $this->gagal());
    }

    public function test_cadangan_tidak_boleh_di_dalam_direktori_private(): void
    {
        config($this->produksi());
        $privat = (string) config('filesystems.disks.local.root');
        config(['filesystems.disks.cadangan.root' => $privat.'/cadangan']);

        $this->assertContains('cadangan_terpisah', $this->gagal());
    }

    public function test_perintah_gagal_bila_ada_butir_tidak_terpenuhi(): void
    {
        config($this->produksi());
        config(['app.debug' => true]);

        $this->artisan('keamanan:periksa')->assertFailed();
    }
}
