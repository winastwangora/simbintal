<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Akun\Support\PeranPetugas;
use App\Modules\Konten\Actions\SimpanKonten;
use App\Modules\Konten\Actions\UbahStatusKonten;
use App\Modules\Konten\Enums\StatusKonten;
use App\Modules\Konten\Filament\Resources\KontenResource\Pages\CreateKonten;
use App\Modules\Konten\Filament\Resources\KontenResource\Pages\ListKonten;
use App\Modules\Konten\Models\Konten;
use App\Modules\Notifikasi\Notifications\TindakanMenunggu;
use Database\Seeders\PermissionSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CmsAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        config(['simbintal.cms.alur_terbit' => 'dua_tingkat']);
    }

    private function pengguna(string $role, array $cabut = []): User
    {
        $u = User::factory()->create();
        $u->assignRole($role);
        if ($role === 'admin_kesra') {
            $u->givePermissionTo(PeranPetugas::HAK_TAMBAHAN);
        }
        foreach ($cabut as $izin) {
            $u->revokePermissionTo($izin);
        }

        return $u;
    }

    /** Editor: hanya edit-konten (tanpa terbitkan-konten). */
    private function editor(): User
    {
        $u = User::factory()->create();
        $u->givePermissionTo('edit-konten');

        return $u;
    }

    private function draf(?User $penulis = null): Konten
    {
        return app(SimpanKonten::class)->jalankan(['tipe' => 'berita', 'judul' => 'Draf CMS', 'isi' => '<p>x</p>'], null, $penulis?->id);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_hanya_admin_kesra_boleh_membuka_panel(): void
    {
        foreach (['pemohon', 'operator_desa', 'kasi_kecamatan', 'camat', 'mui_kecamatan', 'mui_kabupaten', 'pimpinan'] as $role) {
            $this->actingAs($this->pengguna($role))->get('/admin')->assertForbidden();
        }

        $admin = $this->pengguna('admin_kesra');
        $admin->saveAppAuthenticationSecret(AppAuthentication::make()->generateSecret());

        $this->actingAs($admin)->get('/admin')->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_operator_desa_tidak_punya_izin_buat_usulan(): void
    {
        $this->assertFalse($this->pengguna('operator_desa')->can('buat-usulan'));
        $this->assertTrue($this->pengguna('pemohon')->can('buat-usulan'));
        $this->assertSame(count(PermissionSeeder::PERMISSION), Permission::count());
    }

    public function test_seeder_dapat_dijalankan_berulang(): void
    {
        $this->seed(PermissionSeeder::class);

        $this->assertSame(count(PermissionSeeder::PERMISSION), Permission::count());
    }

    public function test_admin_membuat_konten_lewat_form_dengan_sanitasi_dan_versi(): void
    {
        $admin = $this->pengguna('admin_kesra');
        $this->actingAs($admin);

        Livewire::test(CreateKonten::class)
            ->fillForm(['tipe' => 'berita', 'judul' => 'Berita Dari CMS', 'isi' => '<p>Halo</p><script>alert(1)</script>'])
            ->call('create')
            ->assertHasNoFormErrors();

        $k = Konten::where('judul', 'Berita Dari CMS')->firstOrFail();
        $this->assertSame(StatusKonten::Draf, $k->status);
        $this->assertSame($admin->id, $k->penulis_id);
        $this->assertStringNotContainsString('script', (string) $k->isi);
        $this->assertCount(1, $k->versi);
    }

    public function test_editor_tidak_boleh_menerbitkan(): void
    {
        $editor = $this->editor();
        $k = $this->draf($editor);

        $this->assertTrue($editor->can('update', $k));
        $this->assertFalse($editor->can('terbitkan', $k));
        $this->assertFalse($editor->can('turunkan', $k));
    }

    public function test_dua_tingkat_butuh_tinjauan_oleh_orang_lain(): void
    {
        $penulis = $this->pengguna('admin_kesra');
        $penerbit = $this->pengguna('admin_kesra');
        $k = $this->draf($penulis);

        // Draf tidak langsung terbit.
        $this->assertFalse($penerbit->can('terbitkan', $k));

        app(UbahStatusKonten::class)->ajukanTinjauan($k);
        $k->refresh();

        $this->assertFalse($penulis->can('terbitkan', $k), 'penulis tidak boleh menerbitkan sendiri');
        $this->assertTrue($penerbit->can('terbitkan', $k));
    }

    public function test_penerbit_lain_diberi_tahu_saat_konten_diajukan(): void
    {
        Notification::fake();
        $penulis = $this->pengguna('admin_kesra');
        $penerbit = $this->pengguna('admin_kesra');
        $k = $this->draf($penulis);
        $this->actingAs($penulis);

        app(UbahStatusKonten::class)->ajukanTinjauan($k);

        Notification::assertSentTo($penerbit, TindakanMenunggu::class, fn (TindakanMenunggu $n) => $n->judul === 'Konten menunggu tinjauan' && $n->tautan === "/admin/konten/{$k->id}/edit");
        Notification::assertNotSentTo($penulis, TindakanMenunggu::class);
    }

    public function test_satu_tingkat_boleh_langsung_terbit(): void
    {
        config(['simbintal.cms.alur_terbit' => 'satu_tingkat']);
        $admin = $this->pengguna('admin_kesra');

        $this->assertTrue($admin->can('terbitkan', $this->draf($admin)));
    }

    public function test_aksi_terbitkan_dan_turunkan_di_tabel(): void
    {
        config(['simbintal.cms.alur_terbit' => 'satu_tingkat']);
        $this->actingAs($this->pengguna('admin_kesra'));
        $k = $this->draf();

        Livewire::test(ListKonten::class)
            ->callAction(TestAction::make('terbitkan')->table($k), data: ['terbit_pada' => null])
            ->assertNotified();

        $this->assertSame(StatusKonten::Terbit, $k->fresh()->status);

        Livewire::test(ListKonten::class)
            ->callAction(TestAction::make('turunkan')->table($k->fresh()), data: ['alasan' => 'Salah ketik'])
            ->assertNotified();

        $this->assertSame(StatusKonten::Turun, $k->fresh()->status);
    }

    public function test_editor_tidak_dapat_memanggil_aksi_terbitkan(): void
    {
        $this->actingAs($this->editor());
        $k = $this->draf();

        Livewire::test(ListKonten::class)
            ->assertActionHidden(TestAction::make('terbitkan')->table($k));

        $this->assertSame(StatusKonten::Draf, $k->fresh()->status);
    }

    public function test_pengguna_tanpa_izin_konten_ditolak_di_resource(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ListKonten::class)->assertForbidden();
    }
}
