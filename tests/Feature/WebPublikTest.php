<?php

namespace Tests\Feature;

use App\Http\Middleware\SecurityHeaders;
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

    public function test_lambang_di_kiri_nama_instansi_gemilang_di_kanan_header_dan_lambang_di_footer(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        [, $setelahHead] = explode('<header', $html, 2);
        [$kepala, $sisa] = explode('</header>', $setelahHead, 2);
        [, $kaki] = explode('<footer', $sisa, 2);

        $this->assertStringContainsString('images/logo-tangerang-gemilang.png', $kepala);
        $this->assertStringContainsString('alt="Kabupaten Tangerang Gemilang"', $kepala);
        $lambang = strpos($kepala, 'images/logo-kab-tangerang.png');
        $this->assertNotFalse($lambang, 'Lambang Kabupaten Tangerang harus ada di header (feedback QA No. 7)');
        $this->assertLessThan(strpos($kepala, 'Pemerintah Kabupaten Tangerang'), $lambang);
        $this->assertLessThan(strpos($kepala, 'logo-tangerang-gemilang'), $lambang);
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
        $this->get('/')->assertSee('Pendaftaran segera dibuka')->assertDontSee('Daftar SIMBINTAL')
            ->assertSee('href="'.url('/masuk').'"', false);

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

    public function test_csp_publik_dan_app_hanya_mengizinkan_skrip_sendiri_dan_hash_no_js(): void
    {
        $hash = "'sha256-".base64_encode(hash('sha256', SecurityHeaders::SKRIP_NO_JS, true))."'";
        $r = $this->get('/')->assertOk()->assertSee('<script>'.SecurityHeaders::SKRIP_NO_JS.'</script>', false);
        $csp = (string) $r->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("script-src 'self' {$hash};", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);
        $this->assertDoesNotMatchRegularExpression('/script-src[^;]*unsafe-inline/', $csp);

        $this->assertNotNull($this->get('/cek-status')->headers->get('Content-Security-Policy'));
        $this->assertNull($this->get('/admin/login')->headers->get('Content-Security-Policy'), 'panel Filament memakai skrip inline');
        $this->assertStringContainsString("frame-ancestors 'self'", SecurityHeaders::csp(true));
    }

    public function test_tampilan_tanpa_skrip_inline_atau_atribut_onclick(): void
    {
        $pelanggaran = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $f) {
            if (! str_ends_with($f->getFilename(), '.blade.php') || str_contains($f->getPathname(), '/filament/') || str_contains($f->getPathname(), '/pdf/')) {
                continue;
            }

            $isi = (string) file_get_contents($f->getPathname());
            $isi = str_replace(['<script>{!! \\App\\Http\\Middleware\\SecurityHeaders::SKRIP_NO_JS !!}</script>', '<script type="application/json"'], '', $isi);

            if (preg_match('/\son[a-z]+\s*=|<script(?![^>]*\ssrc=)[^>]*>/i', $isi) === 1) {
                $pelanggaran[] = str_replace(resource_path('views').'/', '', $f->getPathname());
            }
        }

        $this->assertSame([], $pelanggaran);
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
