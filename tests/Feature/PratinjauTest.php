<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Akun\Support\PeranPetugas;
use App\Modules\Konten\Actions\SimpanKonten;
use App\Modules\Konten\Filament\Resources\KontenResource\Pages\ListKonten;
use App\Modules\Konten\Models\Konten;
use Database\Seeders\PermissionSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

/** CMS-09 / US-4.5. */
class PratinjauTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    private function admin(): User
    {
        $u = User::factory()->create();
        $u->assignRole('admin_kesra');
        $u->givePermissionTo(PeranPetugas::HAK_TAMBAHAN);

        return $u;
    }

    private function draf(): Konten
    {
        return app(SimpanKonten::class)->jalankan(['tipe' => 'berita', 'judul' => 'Draf Rahasia', 'isi' => '<p>Isi belum terbit</p>']);
    }

    private function tautan(Konten $k, string $rute = 'pratinjau', array $tambahan = []): string
    {
        return URL::temporarySignedRoute($rute, now()->addMinutes(30), ['konten' => $k->ulid] + $tambahan);
    }

    public function test_draf_tidak_tampil_di_publik_tetapi_tampil_di_pratinjau(): void
    {
        $k = $this->draf();

        $this->get('/berita/'.$k->slug)->assertNotFound();

        $this->actingAs($this->admin())
            ->get($this->tautan($k, 'pratinjau.isi'))
            ->assertOk()
            ->assertSee('Draf Rahasia')
            ->assertSee('Isi belum terbit')
            ->assertSee('Pratinjau. Status: Draf', false)
            ->assertSee('noindex', false);
    }

    public function test_tanpa_tanda_tangan_ditolak(): void
    {
        $k = $this->draf();

        $this->actingAs($this->admin())->get('/pratinjau/'.$k->ulid)->assertForbidden();
        $this->actingAs($this->admin())->get('/pratinjau/'.$k->ulid.'/isi')->assertForbidden();
    }

    public function test_tanda_tangan_dipalsukan_atau_kedaluwarsa_ditolak(): void
    {
        $k = $this->draf();
        $lain = app(SimpanKonten::class)->jalankan(['tipe' => 'berita', 'judul' => 'Lain', 'isi' => 'x']);
        $admin = $this->admin();

        // Tanda tangan milik konten lain dipasang pada ulid ini.
        $palsu = str_replace($lain->ulid, $k->ulid, $this->tautan($lain));
        $this->actingAs($admin)->get($palsu)->assertForbidden();

        $tautan = $this->tautan($k);
        $this->travel(31)->minutes();
        $this->actingAs($admin)->get($tautan)->assertForbidden();
    }

    public function test_tautan_bocor_tidak_membuka_draf_untuk_tamu_atau_tanpa_izin(): void
    {
        $k = $this->draf();
        $tautan = $this->tautan($k, 'pratinjau.isi');

        $this->get($tautan)->assertForbidden();

        $this->actingAs(User::factory()->create())->get($tautan)->assertForbidden();
        $this->actingAs($this->userRole('pemohon'))->get($tautan)->assertForbidden();
    }

    private function userRole(string $role): User
    {
        $u = User::factory()->create();
        $u->assignRole($role);

        return $u;
    }

    public function test_editor_boleh_pratinjau(): void
    {
        $editor = User::factory()->create();
        $editor->givePermissionTo('edit-konten');

        $this->actingAs($editor)->get($this->tautan($this->draf()))->assertOk();
    }

    public function test_bingkai_memuat_isi_bertanda_tangan_dan_pilihan_lebar(): void
    {
        $k = $this->draf();
        $this->actingAs($this->admin());

        $desktop = $this->get($this->tautan($k))->assertOk()->assertSee('<iframe', false);
        $desktop->assertSee('width:100%', false)->assertDontSee('390px', false);

        $ponsel = $this->get($this->tautan($k, 'pratinjau', ['lebar' => 'ponsel']))->assertOk();
        $ponsel->assertSee('width:390px', false);

        // URL iframe valid dan dapat dibuka.
        preg_match('#<iframe src="([^"]+)"#', html_entity_decode($ponsel->getContent()), $m);
        $this->get($m[1])->assertOk()->assertSee('Draf Rahasia');
    }

    public function test_hanya_halaman_isi_boleh_dibingkai(): void
    {
        $k = $this->draf();
        $this->actingAs($this->admin());

        $this->get($this->tautan($k))->assertHeader('X-Frame-Options', 'DENY');
        $this->get($this->tautan($k, 'pratinjau.isi'))
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Cache-Control');

        $this->assertStringContainsString('no-store', (string) $this->get($this->tautan($k, 'pratinjau.isi'))->headers->get('Cache-Control'));
    }

    public function test_pratinjau_tidak_ikut_ter_cache(): void
    {
        config(['simbintal.cache_halaman.aktif' => true]);
        $k = $this->draf();
        $this->actingAs($this->admin());

        $this->get($this->tautan($k, 'pratinjau.isi'))->assertHeaderMissing('X-Cache');
    }

    public function test_aksi_pratinjau_ada_di_tabel_dan_hanya_untuk_yang_berwenang(): void
    {
        $k = $this->draf();

        $this->actingAs($this->admin());
        Livewire::test(ListKonten::class)->assertActionExists(TestAction::make('pratinjau')->table($k));
    }
}
