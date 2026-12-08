<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Akun\Support\PeranPetugas;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Konten\Actions\HapusMedia;
use App\Modules\Konten\Actions\PulihkanVersiKonten;
use App\Modules\Konten\Actions\SimpanKonten;
use App\Modules\Konten\Actions\UbahStatusKonten;
use App\Modules\Konten\Actions\UnggahMedia;
use App\Modules\Konten\Filament\Resources\KontenResource\Pages\CreateKonten;
use App\Modules\Konten\Filament\Resources\MediaResource\Pages\CreateMedia;
use App\Modules\Konten\Filament\Resources\MediaResource\Pages\ListMedia;
use App\Modules\Konten\Models\Konten;
use App\Modules\Konten\Models\Media;
use Database\Seeders\PermissionSeeder;
use DomainException;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(PermissionSeeder::class);
    }

    private function gambar(string $format = 'jpeg', int $w = 2000, int $h = 1000): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, imagecolorallocate($im, 30, 120, 80));
        ob_start();
        match ($format) {
            'png' => imagepng($im),
            'webp' => imagewebp($im),
            'gif' => imagegif($im),
            default => imagejpeg($im),
        };

        return (string) ob_get_clean();
    }

    private function unggah(string $isi, string $nama = 'foto.jpg', string $alt = 'Kegiatan sosialisasi'): Media
    {
        return app(UnggahMedia::class)->jalankan($isi, $nama, $alt);
    }

    private function admin(): User
    {
        $u = User::factory()->create();
        $u->assignRole('admin_kesra');
        $u->givePermissionTo(PeranPetugas::HAK_TAMBAHAN);

        return $u;
    }

    public function test_unggah_membuat_varian_webp_proporsional(): void
    {
        $m = $this->unggah($this->gambar('jpeg', 2000, 1000));

        $this->assertSame([480, 768, 1200, 1600], collect($m->varian)->pluck('lebar')->all());
        $this->assertSame(2000, $m->lebar);
        $this->assertSame(1000, $m->tinggi);

        foreach ($m->varian as $v) {
            $this->assertEquals($v['lebar'] / 2, $v['tinggi']);
            $bytes = Storage::disk('public')->get($v['path']);
            $this->assertSame('RIFF', substr($bytes, 0, 4));
            $this->assertSame('WEBP', substr($bytes, 8, 4));
            $this->assertSame('image/webp', (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes));
        }
    }

    public function test_gambar_kecil_tidak_diperbesar(): void
    {
        $m = $this->unggah($this->gambar('png', 300, 200), 'kecil.png');

        $this->assertSame([300], collect($m->varian)->pluck('lebar')->all());
    }

    public function test_gambar_di_antara_ukuran_varian(): void
    {
        $m = $this->unggah($this->gambar('webp', 1000, 500), 'sedang.webp');

        $this->assertSame([480, 768, 1000], collect($m->varian)->pluck('lebar')->all());
    }

    public function test_url_dan_srcset(): void
    {
        $m = $this->unggah($this->gambar());

        $this->assertStringContainsString('/480.webp', $m->url(400));
        $this->assertStringContainsString('/768.webp', $m->url(500));
        $this->assertStringContainsString('/1600.webp', $m->url());
        $this->assertStringContainsString('/1600.webp', $m->url(5000));
        $this->assertMatchesRegularExpression('#/480\.webp 480w, .*/768\.webp 768w, .*/1200\.webp 1200w, .*/1600\.webp 1600w$#', $m->srcset());
    }

    public function test_metadata_exif_dibuang(): void
    {
        $jpeg = $this->gambar();
        $exif = "Exif\0\0RAHASIA-LOKASI-GPS";
        $app1 = "\xFF\xE1".pack('n', strlen($exif) + 2).$exif;
        $berExif = substr($jpeg, 0, 2).$app1.substr($jpeg, 2);

        $this->assertStringContainsString('RAHASIA-LOKASI-GPS', $berExif);

        $m = $this->unggah($berExif);

        foreach ($m->varian as $v) {
            $this->assertStringNotContainsString('RAHASIA-LOKASI-GPS', Storage::disk('public')->get($v['path']));
        }
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function berkasDitolak(): array
    {
        return [
            'teks berekstensi jpg' => ['teks', 'Jenis berkas tidak didukung'],
            'svg' => ['svg', 'Jenis berkas tidak didukung'],
            'gif' => ['gif', 'Jenis berkas tidak didukung'],
            'php' => ['php', 'Jenis berkas tidak didukung'],
            'jpeg terpotong' => ['rusak', 'rusak'],
        ];
    }

    #[DataProvider('berkasDitolak')]
    public function test_berkas_berbahaya_atau_tidak_didukung_ditolak(string $jenis, string $pesan): void
    {
        $isi = match ($jenis) {
            'teks' => 'bukan gambar sama sekali',
            'svg' => '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
            'gif' => $this->gambar('gif', 50, 50),
            'php' => '<?php system($_GET["c"]); ?>',
            'rusak' => substr($this->gambar(), 0, 200),
        };

        try {
            $this->unggah($isi, 'penyusup.jpg');
            $this->fail('harus ditolak');
        } catch (DomainException $e) {
            $this->assertStringContainsString($pesan, $e->getMessage());
        }

        $this->assertDatabaseCount('media', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_batas_ukuran_piksel_dan_alt(): void
    {
        config(['simbintal.media.maks_ukuran_kb' => 1]);
        $this->assertTolak(fn () => $this->unggah($this->gambar('png', 800, 800)), 'melebihi');

        config(['simbintal.media.maks_ukuran_kb' => 5120, 'simbintal.media.maks_piksel' => 10_000]);
        $this->assertTolak(fn () => $this->unggah($this->gambar('jpeg', 200, 200)), 'Resolusi');

        config(['simbintal.media.maks_piksel' => 25_000_000]);
        $this->assertTolak(fn () => $this->unggah($this->gambar(), 'a.jpg', '  '), 'Teks alternatif');

        $this->assertDatabaseCount('media', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    private function assertTolak(callable $fn, string $pesan): void
    {
        try {
            $fn();
            $this->fail('harus ditolak: '.$pesan);
        } catch (DomainException $e) {
            $this->assertStringContainsString($pesan, $e->getMessage());
        }
    }

    public function test_hapus_media_membersihkan_berkas_dan_gambar_utama_konten(): void
    {
        $m = $this->unggah($this->gambar());
        $k = app(SimpanKonten::class)->jalankan(['tipe' => 'berita', 'judul' => 'Ada Gambar', 'isi' => 'x', 'gambar_utama_id' => $m->id]);

        $this->assertSame($m->id, $k->fresh()->gambar_utama_id);

        app(HapusMedia::class)->jalankan($m);

        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertDatabaseCount('media', 0);
        $this->assertNull($k->fresh()->gambar_utama_id);
    }

    public function test_pulihkan_versi_tidak_menghapus_gambar_utama(): void
    {
        $m = $this->unggah($this->gambar());
        $simpan = app(SimpanKonten::class);
        $k = $simpan->jalankan(['tipe' => 'berita', 'judul' => 'J', 'isi' => 'a', 'gambar_utama_id' => $m->id]);
        $awal = $k->versi()->first();
        $simpan->jalankan(['judul' => 'J2', 'isi' => 'b'], $k);

        app(PulihkanVersiKonten::class)->jalankan($k->fresh(), $awal);

        $this->assertSame($m->id, $k->fresh()->gambar_utama_id);
    }

    public function test_halaman_publik_memakai_srcset_dan_og_image(): void
    {
        $m = $this->unggah($this->gambar());
        $k = app(UbahStatusKonten::class)->terbitkan(
            app(SimpanKonten::class)->jalankan(['tipe' => 'berita', 'judul' => 'Berita Bergambar', 'isi' => '<p>x</p>', 'gambar_utama_id' => $m->id]),
        );

        $this->get('/berita/'.$k->slug)
            ->assertOk()
            ->assertSee('srcset=', false)
            ->assertSee('480w', false)
            ->assertSee('alt="Kegiatan sosialisasi"', false)
            ->assertSee('width="1600"', false)
            ->assertSee('height="800"', false)
            ->assertSee('property="og:image"', false);

        $this->get('/berita')->assertOk()->assertSee('srcset=', false)->assertSee('loading="lazy"', false);
    }

    public function test_halaman_tanpa_gambar_tidak_memuat_img_atau_og_image(): void
    {
        $k = app(UbahStatusKonten::class)->terbitkan(
            app(SimpanKonten::class)->jalankan(['tipe' => 'berita', 'judul' => 'Tanpa Gambar', 'isi' => '<p>x</p>']),
        );

        $this->get('/berita/'.$k->slug)->assertOk()->assertDontSee('/storage/media/', false)->assertDontSee('og:image', false);
    }

    public function test_admin_mengunggah_lewat_form_dan_berkas_sementara_dibersihkan(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateMedia::class)
            ->fillForm(['berkas' => UploadedFile::fake()->image('spanduk.jpg', 1400, 700), 'alt' => 'Spanduk kegiatan'])
            ->call('create')
            ->assertHasNoFormErrors();

        $m = Media::firstOrFail();
        $this->assertSame('Spanduk kegiatan', $m->alt);
        $this->assertSame(1400, $m->lebar);
        $this->assertSame([], Storage::disk('local')->allFiles(), 'berkas sementara harus dihapus');
        $this->assertNotEmpty(Storage::disk('public')->allFiles());
    }

    public function test_form_menolak_berkas_bukan_gambar_dan_alt_kosong(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateMedia::class)
            ->fillForm(['berkas' => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'), 'alt' => 'x'])
            ->call('create')
            ->assertHasFormErrors(['berkas']);

        Livewire::test(CreateMedia::class)
            ->fillForm(['berkas' => UploadedFile::fake()->image('a.jpg'), 'alt' => ''])
            ->call('create')
            ->assertHasFormErrors(['alt' => 'required']);

        $this->assertDatabaseCount('media', 0);
    }

    public function test_pilih_gambar_utama_pada_form_konten(): void
    {
        $this->actingAs($this->admin());
        $m = $this->unggah($this->gambar());

        Livewire::test(CreateKonten::class)
            ->fillForm(['tipe' => 'berita', 'judul' => 'Dengan Gambar', 'gambar_utama_id' => $m->id])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame($m->id, Konten::where('judul', 'Dengan Gambar')->value('gambar_utama_id'));
    }

    public function test_unggah_gambar_unggulan_langsung_dari_form_konten(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateKonten::class)
            ->fillForm(['tipe' => 'pengumuman', 'judul' => 'Unggah Langsung'])
            ->callAction(TestAction::make('createOption')->schemaComponent('gambar_utama_id'), [
                'berkas' => UploadedFile::fake()->image('spanduk.jpg', 1600, 900),
                'alt' => 'Spanduk kegiatan',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $media = Media::where('alt', 'Spanduk kegiatan')->first();
        $this->assertNotNull($media);
        $this->assertSame($media->id, Konten::where('judul', 'Unggah Langsung')->value('gambar_utama_id'));
    }

    public function test_kartu_publik_menampilkan_gambar_atau_pengganti_bertipe(): void
    {
        $m = $this->unggah($this->gambar());
        $simpan = app(SimpanKonten::class);
        $ubah = app(UbahStatusKonten::class);
        $ubah->terbitkan($simpan->jalankan(['tipe' => 'agenda', 'judul' => 'Agenda Bergambar', 'isi' => 'x', 'gambar_utama_id' => $m->id]));
        $ubah->terbitkan($simpan->jalankan(['tipe' => 'agenda', 'judul' => 'Agenda Polos', 'isi' => 'x']));

        $this->get('/agenda')
            ->assertOk()
            ->assertSee('Agenda Bergambar')
            ->assertSee('Agenda Polos')
            ->assertSee('alt="'.$m->alt.'"', false)
            ->assertSee('shadow-sm">Agenda</span>', false);

        $this->get('/cari?q=Agenda')->assertOk()->assertSee('alt="'.$m->alt.'"', false);
    }

    public function test_editor_boleh_unggah_tetapi_tidak_boleh_menghapus(): void
    {
        $editor = User::factory()->create();
        $editor->givePermissionTo('edit-konten');
        $m = $this->unggah($this->gambar());

        $this->assertTrue($editor->can('create', Media::class));
        $this->assertFalse($editor->can('delete', $m));

        $this->actingAs($editor);
        Livewire::test(ListMedia::class)->assertActionHidden(TestAction::make('hapus')->table($m));
    }

    public function test_pengguna_tanpa_izin_ditolak(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ListMedia::class)->assertForbidden();
    }

    public function test_admin_menghapus_lewat_tabel(): void
    {
        $this->actingAs($this->admin());
        $m = $this->unggah($this->gambar());

        Livewire::test(ListMedia::class)
            ->callAction(TestAction::make('hapus')->table($m))
            ->assertNotified();

        $this->assertDatabaseCount('media', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $audit = AuditLog::where('aksi', 'konten.media.hapus')->firstOrFail();
        $this->assertSame($m->id, (int) $audit->entitas_id);
    }
}
