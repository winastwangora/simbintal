<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Akun\Support\PeranPetugas;
use App\Modules\Konten\Actions\SimpanMenu;
use App\Modules\Konten\Filament\Resources\MenuResource\Pages\CreateMenu;
use App\Modules\Konten\Filament\Resources\MenuResource\Pages\ListMenu;
use App\Modules\Konten\Models\Menu;
use Database\Seeders\PermissionSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MenuAdminTest extends TestCase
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

    public function test_admin_membuat_menu_dan_submenu_lewat_form(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateMenu::class)
            ->fillForm(['label' => 'Tentang', 'url' => '/profil', 'urutan' => 1, 'aktif' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $induk = Menu::where('label', 'Tentang')->firstOrFail();

        Livewire::test(CreateMenu::class)
            ->fillForm(['label' => 'Struktur', 'url' => '/profil#struktur', 'parent_id' => $induk->id])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame($induk->id, Menu::where('label', 'Struktur')->value('parent_id'));
        $this->get('/')->assertSee('Tentang')->assertSee('Struktur');
    }

    public function test_url_menu_harus_valid(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateMenu::class)
            ->fillForm(['label' => 'Jahat', 'url' => 'javascript:alert(1)'])
            ->call('create')
            ->assertHasFormErrors(['url']);

        $this->assertDatabaseCount('menu', 0);
    }

    public function test_action_menolak_tiga_tingkat_dan_induk_diri_sendiri(): void
    {
        $aksi = app(SimpanMenu::class);
        $a = $aksi->jalankan(['label' => 'A', 'url' => '/a']);
        $b = $aksi->jalankan(['label' => 'B', 'url' => '/b', 'parent_id' => $a->id]);

        try {
            $aksi->jalankan(['label' => 'C', 'url' => '/c', 'parent_id' => $b->id]);
            $this->fail('tingkat ketiga harus ditolak');
        } catch (DomainException) {
            $this->assertDatabaseMissing('menu', ['label' => 'C']);
        }

        $this->expectException(DomainException::class);
        $aksi->jalankan(['label' => 'A', 'url' => '/a', 'parent_id' => $a->id], $a);
    }

    public function test_menu_dengan_submenu_nonaktif_tetap_tidak_boleh_jadi_submenu(): void
    {
        $aksi = app(SimpanMenu::class);
        $a = $aksi->jalankan(['label' => 'A', 'url' => '/a']);
        $aksi->jalankan(['label' => 'B', 'url' => '/b', 'parent_id' => $a->id, 'aktif' => false]);
        $lain = $aksi->jalankan(['label' => 'L', 'url' => '/l']);

        $this->expectException(DomainException::class);
        $aksi->jalankan(['label' => 'A', 'url' => '/a', 'parent_id' => $lain->id], $a);
    }

    public function test_pengguna_tanpa_izin_ditolak_di_menu(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ListMenu::class)->assertForbidden();
    }
}
