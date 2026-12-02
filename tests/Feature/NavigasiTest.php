<?php

namespace Tests\Feature;

use App\Modules\Konten\Actions\SimpanKonten;
use App\Modules\Konten\Actions\UbahStatusKonten;
use App\Modules\Konten\Models\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class NavigasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_menu_bawaan_dipakai_saat_tabel_kosong(): void
    {
        $this->get('/')->assertSee('Unduhan')->assertSee('Galeri');
    }

    public function test_menu_dari_tabel_dengan_submenu_dan_cache_dibersihkan(): void
    {
        $this->get('/')->assertDontSee('Tentang Kami');

        $induk = Menu::create(['label' => 'Tentang Kami', 'url' => '/profil', 'urutan' => 1]);
        Menu::create(['label' => 'Struktur Organisasi', 'url' => '/profil#struktur', 'parent_id' => $induk->id, 'urutan' => 1]);
        Menu::create(['label' => 'Tersembunyi', 'url' => '/x', 'urutan' => 2, 'aktif' => false]);

        $this->get('/')->assertSee('Tentang Kami')->assertSee('Struktur Organisasi')->assertDontSee('Tersembunyi');
    }

    public function test_level_menu_maksimal_dua(): void
    {
        $induk = Menu::create(['label' => 'A', 'url' => '/a']);
        $anak = Menu::create(['label' => 'B', 'url' => '/b', 'parent_id' => $induk->id]);

        $this->assertTrue(Menu::levelValid(null));
        $this->assertTrue(Menu::levelValid($induk->id));
        $this->assertFalse(Menu::levelValid($anak->id));
    }

    public function test_sitemap_hanya_memuat_konten_tayang(): void
    {
        $simpan = app(SimpanKonten::class);
        $terbit = app(UbahStatusKonten::class)->terbitkan($simpan->jalankan(['tipe' => 'berita', 'judul' => 'Tayang', 'isi' => 'x']));
        $simpan->jalankan(['tipe' => 'berita', 'judul' => 'Masih Draf', 'isi' => 'x']);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('/berita/'.$terbit->slug, false)
            ->assertDontSee('masih-draf', false);
    }

    public function test_robots_menunjuk_sitemap_dan_menutup_area_aplikasi(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /app', false)
            ->assertSee('Disallow: /admin', false)
            ->assertSee('/sitemap.xml', false);
    }

    public function test_halaman_404_berdesain_dan_berbahasa_indonesia(): void
    {
        $this->get('/tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan')->assertSee('Kembali ke beranda');
    }
}
