<?php

namespace Tests\Feature;

use App\Modules\Konten\Actions\PulihkanVersiKonten;
use App\Modules\Konten\Actions\SimpanKonten;
use App\Modules\Konten\Actions\UbahStatusKonten;
use App\Modules\Konten\Enums\StatusKonten;
use App\Modules\Konten\Support\SanitasiHtml;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KontenTest extends TestCase
{
    use RefreshDatabase;

    private function buat(string $judul = 'Berita Uji', string $isi = '<p>Isi</p>', string $tipe = 'berita')
    {
        return app(SimpanKonten::class)->jalankan(['tipe' => $tipe, 'judul' => $judul, 'isi' => $isi]);
    }

    public function test_simpan_membuat_draf_slug_unik_dan_versi(): void
    {
        $a = $this->buat();
        $b = $this->buat();

        $this->assertSame('berita-uji', $a->slug);
        $this->assertSame('berita-uji-2', $b->slug);
        $this->assertSame(StatusKonten::Draf, $a->status);
        $this->assertCount(1, $a->versi);
    }

    public function test_draf_tidak_tampil_di_publik(): void
    {
        $k = $this->buat();

        $this->get('/berita')->assertOk()->assertDontSee('Berita Uji');
        $this->get('/berita/'.$k->slug)->assertNotFound();
    }

    public function test_terbit_tampil_dan_turun_hilang_dari_daftar_dan_pencarian(): void
    {
        $aksi = app(UbahStatusKonten::class);
        $k = $aksi->terbitkan($this->buat('Pengumuman Penting', '<p>Syarat pendaftaran</p>'));

        $this->get('/berita')->assertSee('Pengumuman Penting');
        $this->get('/berita/'.$k->slug)->assertOk()->assertSee('Syarat pendaftaran');
        $this->get('/cari?q=pendaftaran')->assertSee('Pengumuman Penting');
        $this->get('/')->assertSee('Pengumuman Penting');

        $aksi->turunkan($k, 'Salah ketik');

        $this->get('/berita/'.$k->slug)->assertNotFound();
        $this->get('/cari?q=pendaftaran')->assertDontSee('Pengumuman Penting');
    }

    public function test_turunkan_wajib_alasan(): void
    {
        $aksi = app(UbahStatusKonten::class);
        $k = $aksi->terbitkan($this->buat());

        $this->expectException(DomainException::class);
        $aksi->turunkan($k, ' ');
    }

    public function test_transisi_tidak_sah_ditolak(): void
    {
        $this->expectException(DomainException::class);
        app(UbahStatusKonten::class)->turunkan($this->buat(), 'x'); // draf -> turun tidak boleh
    }

    public function test_terjadwal_terbit_saat_waktunya(): void
    {
        $aksi = app(UbahStatusKonten::class);
        $k = $aksi->terbitkan($this->buat(), now()->addHour());

        $this->assertSame(StatusKonten::Terjadwal, $k->status);
        $this->get('/berita/'.$k->slug)->assertNotFound();

        $this->travel(2)->hours();
        $this->artisan('konten:terbitkan-terjadwal')->assertSuccessful();

        $this->get('/berita/'.$k->slug)->assertOk();
    }

    public function test_pulihkan_versi_membuat_versi_baru(): void
    {
        $k = $this->buat('Judul', '<p>Awal</p>');
        $awal = $k->versi()->first();

        app(SimpanKonten::class)->jalankan(['judul' => 'Judul', 'isi' => '<p>Ubah</p>'], $k);
        app(PulihkanVersiKonten::class)->jalankan($k->fresh(), $awal);

        $k = $k->fresh();
        $this->assertSame('<p>Awal</p>', $k->isi);
        $this->assertCount(3, $k->versi);
    }

    public function test_halaman_cms_menggantikan_teks_bawaan(): void
    {
        $this->get('/profil')->assertSee('Informasi kelembagaan');

        $k = $this->buat('Profil Kesra', '<p>Profil dari CMS</p>', 'halaman');
        $k->update(['slug' => 'profil']);
        app(UbahStatusKonten::class)->terbitkan($k);

        $this->get('/profil')->assertSee('Profil dari CMS');
    }

    public function test_sanitasi_membuang_skrip_dan_atribut_berbahaya(): void
    {
        $bersih = SanitasiHtml::bersihkan('<p onclick="x()">Halo</p><script>alert(1)</script><a href="javascript:alert(1)">l</a><img src="/a.png" onerror="x()"><iframe src="//e"></iframe>');

        $this->assertStringNotContainsString('script', $bersih);
        $this->assertStringNotContainsString('onclick', $bersih);
        $this->assertStringNotContainsString('javascript:', $bersih);
        $this->assertStringNotContainsString('onerror', $bersih);
        $this->assertStringNotContainsString('iframe', $bersih);
        $this->assertStringContainsString('Halo', $bersih);
        $this->assertStringContainsString('/a.png', $bersih);
    }
}
