<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Konten\Actions\SimpanKonten;
use App\Modules\Konten\Actions\UbahStatusKonten;
use App\Modules\Konten\Models\Konten;
use App\Modules\Konten\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CacheHalamanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['simbintal.cache_halaman.aktif' => true, 'simbintal.cache_halaman.ttl' => 600]);
    }

    private function terbit(string $judul = 'Berita Cache', string $isi = '<p>isi awal</p>'): Konten
    {
        return app(UbahStatusKonten::class)->terbitkan(
            app(SimpanKonten::class)->jalankan(['tipe' => 'berita', 'judul' => $judul, 'isi' => $isi]),
        );
    }

    private function xcache(string $url): string
    {
        return (string) $this->get($url)->headers->get('X-Cache');
    }

    public function test_permintaan_kedua_dilayani_dari_cache_dengan_isi_sama(): void
    {
        $this->terbit();

        $pertama = $this->get('/berita');
        $kedua = $this->get('/berita');

        $pertama->assertHeader('X-Cache', 'MISS');
        $kedua->assertHeader('X-Cache', 'HIT');
        $this->assertSame($pertama->getContent(), $kedua->getContent());
        $this->assertStringContainsString('text/html', (string) $kedua->headers->get('Content-Type'));
    }

    public function test_menerbitkan_konten_membersihkan_cache(): void
    {
        $this->terbit('Berita Lama');
        $this->get('/berita')->assertDontSee('Berita Baru');
        $this->assertSame('HIT', $this->xcache('/berita'));

        $this->terbit('Berita Baru');

        $this->get('/berita')->assertHeader('X-Cache', 'MISS')->assertSee('Berita Baru');
        $this->get('/')->assertSee('Berita Baru');
    }

    public function test_menurunkan_konten_membersihkan_cache(): void
    {
        $k = $this->terbit('Akan Turun');
        $this->get('/berita/'.$k->slug)->assertOk();
        $this->assertSame('HIT', $this->xcache('/berita/'.$k->slug));

        app(UbahStatusKonten::class)->turunkan($k, 'salah');

        $this->get('/berita/'.$k->slug)->assertNotFound();
        $this->get('/berita')->assertDontSee('Akan Turun');
    }

    public function test_mengedit_konten_tayang_langsung_tampil(): void
    {
        $k = $this->terbit('Judul', '<p>versi satu</p>');
        $this->get('/berita/'.$k->slug)->assertSee('versi satu');
        $this->assertSame('HIT', $this->xcache('/berita/'.$k->slug));

        app(SimpanKonten::class)->jalankan(['judul' => 'Judul', 'isi' => '<p>versi dua</p>'], $k);

        $this->get('/berita/'.$k->slug)->assertSee('versi dua')->assertDontSee('versi satu');
    }

    public function test_menyunting_draf_tidak_perlu_membuang_cache(): void
    {
        $tayang = $this->terbit();
        $this->get('/berita');
        $draf = app(SimpanKonten::class)->jalankan(['tipe' => 'berita', 'judul' => 'Draf', 'isi' => 'x']);

        app(SimpanKonten::class)->jalankan(['judul' => 'Draf 2', 'isi' => 'y'], $draf);

        $this->assertSame('HIT', $this->xcache('/berita'));
        $this->assertNotNull($tayang);
    }

    public function test_hapus_lunak_dan_pulihkan_konten(): void
    {
        $k = $this->terbit('Dihapus');
        $this->get('/berita/'.$k->slug)->assertOk();
        $this->assertSame('HIT', $this->xcache('/berita/'.$k->slug));

        $k->delete();
        $this->get('/berita/'.$k->slug)->assertNotFound();

        $k->restore();
        $this->get('/berita/'.$k->slug)->assertOk();
    }

    public function test_publikasi_terjadwal_membersihkan_cache(): void
    {
        $k = app(UbahStatusKonten::class)->terbitkan(
            app(SimpanKonten::class)->jalankan(['tipe' => 'berita', 'judul' => 'Nanti', 'isi' => 'x']),
            now()->addHour(),
        );

        $this->get('/berita')->assertDontSee('Nanti');
        $this->assertSame('HIT', $this->xcache('/berita'));

        $this->travel(2)->hours();
        $this->artisan('konten:terbitkan-terjadwal')->assertSuccessful();

        $this->get('/berita')->assertSee('Nanti');
        $this->assertNotNull($k);
    }

    public function test_perubahan_menu_membersihkan_cache_halaman_dan_menu(): void
    {
        $this->get('/')->assertDontSee('Menu Baru');
        $this->assertSame('HIT', $this->xcache('/'));

        Menu::create(['label' => 'Menu Baru', 'url' => '/profil', 'urutan' => 1]);

        $this->get('/')->assertHeader('X-Cache', 'MISS')->assertSee('Menu Baru');
    }

    public function test_halaman_error_dan_pencarian_tidak_di_cache(): void
    {
        $this->terbit('Berita Cache');

        $this->get('/berita/tidak-ada')->assertNotFound()->assertHeader('X-Cache', 'BYPASS');
        $this->terbit('Muncul Belakangan');
        $this->get('/berita/muncul-belakangan')->assertOk();
        $this->get('/cari?q=berita')->assertOk()->assertHeaderMissing('X-Cache');
    }

    public function test_kunci_cache_per_url_dan_query(): void
    {
        $this->terbit();

        $this->assertSame('MISS', $this->xcache('/berita'));
        $this->assertSame('MISS', $this->xcache('/berita?page=2'));
        $this->assertSame('HIT', $this->xcache('/berita'));
        $this->assertSame('HIT', $this->xcache('/berita?page=2'));
    }

    public function test_pengguna_login_tidak_memakai_cache(): void
    {
        $this->terbit();
        $this->get('/berita');

        $this->actingAs(User::factory()->create())->get('/berita')->assertHeaderMissing('X-Cache');
    }

    public function test_ttl_habis_cache_dibangun_ulang(): void
    {
        $this->terbit();
        $this->get('/berita');
        $this->assertSame('HIT', $this->xcache('/berita'));

        $this->travel(11)->minutes();

        $this->assertSame('MISS', $this->xcache('/berita'));
    }

    public function test_dapat_dimatikan_lewat_konfigurasi(): void
    {
        config(['simbintal.cache_halaman.aktif' => false]);
        $this->terbit();

        $this->get('/berita')->assertHeaderMissing('X-Cache');
    }

    public function test_cache_tidak_membawa_cookie_sesi_pengguna_lain(): void
    {
        $this->terbit();

        $pertama = $this->get('/berita');
        $kedua = $this->get('/berita');

        $this->assertStringNotContainsString('laravel_session', (string) $kedua->getContent());
        $this->assertSame('HIT', $kedua->headers->get('X-Cache'));
        $this->assertNotNull($pertama);
    }

    public function test_halaman_dengan_token_csrf_tidak_disimpan(): void
    {
        Route::middleware(['web', 'cache.halaman'])->get('/uji-formulir', fn () => response(
            '<html><body><form method="post"><input type="hidden" name="_token" value="rahasia-sesi">'.'</form></body></html>',
        ));

        $this->get('/uji-formulir')->assertHeader('X-Cache', 'BYPASS');
        $this->get('/uji-formulir')->assertHeader('X-Cache', 'BYPASS');
    }

    public function test_build_aset_baru_membatalkan_halaman_tersimpan(): void
    {
        $manifest = public_path('build/manifest.json');
        $cadangan = is_file($manifest) ? file_get_contents($manifest) : null;
        @mkdir(dirname($manifest), 0777, true);

        try {
            file_put_contents($manifest, '{"versi":1}');
            $this->terbit();
            $this->get('/berita');
            $this->assertSame('HIT', $this->xcache('/berita'));

            file_put_contents($manifest, '{"versi":2}');
            $this->assertSame('MISS', $this->xcache('/berita'), 'aset baru: halaman lama tidak boleh disajikan');
        } finally {
            $cadangan === null ? @unlink($manifest) : file_put_contents($manifest, $cadangan);
        }
    }
}
