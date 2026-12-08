<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebPublikTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_publik_tampil(): void
    {
        foreach (['/', '/profil', '/program', '/layanan', '/berita', '/agenda', '/galeri', '/unduhan'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_beranda_memuat_meta_dan_bahasa_indonesia(): void
    {
        $this->get('/')
            ->assertSee('<html lang="id"', false)
            ->assertSee('og:title', false)
            ->assertSee('Insentif Guru Ngaji');
    }

    public function test_logo_gemilang_di_header_dan_lambang_di_footer(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        [, $setelahHead] = explode('<header', $html, 2);
        [$kepala, $sisa] = explode('</header>', $setelahHead, 2);
        [, $kaki] = explode('<footer', $sisa, 2);

        $this->assertStringContainsString('images/logo-tangerang-gemilang.png', $kepala);
        $this->assertStringContainsString('alt="Kabupaten Tangerang Gemilang"', $kepala);
        $this->assertStringNotContainsString('logo-kab-tangerang', $kepala);
        $this->assertStringContainsString('logo-kab-tangerang', $kaki);
        $this->assertFileExists(public_path('images/logo-tangerang-gemilang.png'));
    }

    public function test_ikon_situs_memakai_ikon_persegi_gemilang(): void
    {
        foreach (['favicon.png' => 64, 'apple-touch-icon.png' => 180] as $berkas => $sisi) {
            $this->assertFileExists(public_path($berkas));
            [$lebar, $tinggi] = getimagesize(public_path($berkas)) ?: [0, 0];
            $this->assertSame([$sisi, $sisi], [$lebar, $tinggi], $berkas);
        }

        $this->get('/')->assertSee('<link rel="apple-touch-icon" href="'.asset('apple-touch-icon.png').'">', false)
            ->assertDontSee('logo-kab-tangerang.png">', false);
        $this->get('/admin/login')->assertSee('<link rel="apple-touch-icon" href="'.asset('apple-touch-icon.png').'">', false);
    }

    public function test_tombol_pendaftaran_mengikuti_flag(): void
    {
        config(['simbintal.pendaftaran_aktif' => false]);
        $this->get('/')->assertSee('Pendaftaran segera dibuka')->assertDontSee('Daftar SIMBINTAL');

        config(['simbintal.pendaftaran_aktif' => true]);
        $this->get('/')->assertSee('Daftar SIMBINTAL');
    }

    public function test_header_keamanan_terpasang(): void
    {
        $this->get('/')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_hsts_terkirim_lewat_proxy_tepercaya_berprotokol_https(): void
    {
        config(['trustedproxy.proxies' => '10.0.0.1']);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('/masuk')->assertOk()->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_x_forwarded_proto_dari_alamat_tidak_tepercaya_diabaikan(): void
    {
        config(['trustedproxy.proxies' => '10.0.0.1']);

        $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('/masuk')->assertOk()->assertHeaderMissing('Strict-Transport-Security');
    }
}
