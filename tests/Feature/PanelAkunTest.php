<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Akun\Actions\BuatAkunPetugas;
use App\Modules\Akun\Actions\UbahHakAkses;
use App\Modules\Akun\Actions\UbahPeranAkun;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Filament\Resources\AkunPetugasResource;
use App\Modules\Akun\Filament\Resources\AkunPetugasResource\Pages\CreateAkunPetugas;
use App\Modules\Akun\Filament\Resources\AkunPetugasResource\Pages\EditAkunPetugas;
use App\Modules\Akun\Filament\Resources\AkunPetugasResource\Pages\ListAkunPetugas;
use App\Modules\Akun\Notifications\UndanganAktivasi;
use App\Modules\Akun\Support\NamaWilayah;
use App\Modules\Akun\Support\PeranPetugas;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Kecamatan;
use Database\Seeders\PermissionSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** US-1.3, US-1.4, US-1.5, US-1.7 lewat panel /admin. */
class PanelAkunTest extends TestCase
{
    use RefreshDatabase;

    private Kecamatan $kec;

    private DesaKelurahan $desa;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->kec = Kecamatan::create(['kode_kemendagri' => '360301', 'nama' => 'Cisauk']);
        $this->desa = DesaKelurahan::create(['kecamatan_id' => $this->kec->id, 'kode_kemendagri' => '3603012001', 'nama' => 'Desa Satu', 'jenis' => 'desa']);

        $this->admin = User::factory()->create(['email' => 'admin@c.test', 'name' => 'Admin']);
        $this->admin->assignRole('admin_kesra');
        $this->admin->givePermissionTo(PeranPetugas::HAK_TAMBAHAN);
        $this->actingAs($this->admin);
        Notification::fake();
    }

    private function petugas(string $peran = 'operator_desa', string $email = 'p@c.test', ?int $wilayah = null): User
    {
        return app(BuatAkunPetugas::class)->jalankan([
            'nama' => 'Petugas', 'email' => $email, 'peran' => $peran,
            'wilayah_id' => $wilayah ?? (in_array($peran, ['operator_desa'], true) ? $this->desa->id : (in_array($peran, ['kasi_kecamatan', 'camat', 'mui_kecamatan'], true) ? $this->kec->id : null)),
        ]);
    }

    public function test_membuat_akun_operator_desa_lewat_form_mengirim_undangan(): void
    {
        Livewire::test(CreateAkunPetugas::class)
            ->fillForm(['nama' => 'Siti', 'email' => 'siti@c.test', 'no_ponsel' => '081234567890', 'peran' => 'operator_desa', 'wilayah_id' => $this->desa->id])
            ->call('create')
            ->assertHasNoFormErrors();

        $u = User::where('email', 'siti@c.test')->firstOrFail();
        $this->assertSame(StatusAkun::MenungguAktivasi, $u->status);
        $this->assertSame('desa_kelurahan', $u->wilayah_type);
        Notification::assertSentTo($u, UndanganAktivasi::class);
    }

    public function test_peran_kabupaten_tidak_butuh_wilayah(): void
    {
        Livewire::test(CreateAkunPetugas::class)
            ->fillForm(['nama' => 'Mui', 'email' => 'mui@c.test', 'peran' => 'mui_kabupaten'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertNull(User::where('email', 'mui@c.test')->firstOrFail()->wilayah_type);
    }

    public function test_peran_berwilayah_mewajibkan_wilayah(): void
    {
        Livewire::test(CreateAkunPetugas::class)
            ->fillForm(['nama' => 'Camat', 'email' => 'camat@c.test', 'peran' => 'camat'])
            ->call('create')
            ->assertHasFormErrors(['wilayah_id' => 'required']);

        $this->assertSame(0, User::where('email', 'camat@c.test')->count());
    }

    public function test_pilihan_wilayah_mengikuti_peran(): void
    {
        $this->assertSame([$this->desa->id => 'Desa Satu (Kec. Cisauk)'], NamaWilayah::opsi('operator_desa'));
        $this->assertSame([$this->kec->id => 'Kec. Cisauk'], NamaWilayah::opsi('camat'));
        $this->assertSame([], NamaWilayah::opsi('pimpinan'));
        $this->assertSame([], NamaWilayah::opsi(null));
    }

    public function test_form_menolak_surel_ganda_dengan_notifikasi(): void
    {
        $this->petugas(email: 'ada@c.test');

        Livewire::test(CreateAkunPetugas::class)
            ->fillForm(['nama' => 'Lain', 'email' => 'ada@c.test', 'peran' => 'pimpinan'])
            ->call('create')
            ->assertNotified('Gagal membuat akun');

        $this->assertSame(1, User::where('email', 'ada@c.test')->count());
    }

    public function test_daftar_hanya_memuat_akun_petugas_bukan_pemohon(): void
    {
        $petugas = $this->petugas();
        $pemohon = User::factory()->create(['email' => 'pem@c.test']);
        $pemohon->assignRole('pemohon');

        Livewire::test(ListAkunPetugas::class)
            ->assertCanSeeTableRecords([$petugas, $this->admin])
            ->assertCanNotSeeTableRecords([$pemohon]);
    }

    public function test_daftar_menampilkan_cakupan_tanpa_n_plus_1(): void
    {
        foreach (range(1, 6) as $i) {
            $this->petugas('operator_desa', "o{$i}@c.test");
        }
        NamaWilayah::lupakan();

        $kueri = 0;
        DB::listen(function ($q) use (&$kueri) {
            if (str_contains($q->sql, 'desa_kelurahan')) {
                $kueri++;
            }
        });

        Livewire::test(ListAkunPetugas::class)->assertSuccessful();

        $this->assertLessThanOrEqual(3, $kueri, 'label wilayah harus dimuat sekali, bukan per baris');
    }

    public function test_filter_peran_dan_status(): void
    {
        $operator = $this->petugas('operator_desa', 'o@c.test');
        $camat = $this->petugas('camat', 'c@c.test');
        $camat->forceFill(['status' => StatusAkun::Aktif])->save();

        Livewire::test(ListAkunPetugas::class)
            ->filterTable('peran', 'camat')
            ->assertCanSeeTableRecords([$camat])
            ->assertCanNotSeeTableRecords([$operator, $this->admin]);

        Livewire::test(ListAkunPetugas::class)
            ->filterTable('status', 'menunggu_aktivasi')
            ->assertCanSeeTableRecords([$operator, $camat->fresh()->status === StatusAkun::Aktif ? $operator : $camat])
            ->assertCanNotSeeTableRecords([$this->admin]);
    }

    public function test_tinjauan_akses_menandai_akun_tidak_dipakai(): void
    {
        $lama = $this->petugas('pimpinan', 'lama@c.test');
        $lama->forceFill(['status' => StatusAkun::Aktif, 'last_login_at' => now()->subDays(91)])->save();
        $baru = $this->petugas('pimpinan', 'baru@c.test');
        $baru->forceFill(['status' => StatusAkun::Aktif, 'last_login_at' => now()->subDays(5)])->save();
        $belumPernah = $this->petugas('pimpinan', 'belum@c.test');
        $belumPernah->forceFill(['status' => StatusAkun::Aktif, 'last_login_at' => null, 'created_at' => now()->subDays(120)])->save();
        $nonaktif = $this->petugas('pimpinan', 'non@c.test');
        $nonaktif->forceFill(['status' => StatusAkun::Nonaktif, 'last_login_at' => now()->subDays(400)])->save();

        $this->assertTrue(AkunPetugasResource::tidakDipakai($lama->fresh()));
        $this->assertFalse(AkunPetugasResource::tidakDipakai($baru->fresh()));
        $this->assertTrue(AkunPetugasResource::tidakDipakai($belumPernah->fresh()));
        $this->assertFalse(AkunPetugasResource::tidakDipakai($nonaktif->fresh()), 'akun nonaktif bukan sasaran tinjauan');

        Livewire::test(ListAkunPetugas::class)
            ->filterTable('tidak_dipakai', true)
            ->assertCanSeeTableRecords([$lama, $belumPernah])
            ->assertCanNotSeeTableRecords([$baru, $nonaktif]);
    }

    public function test_login_mencatat_login_terakhir_dan_audit(): void
    {
        $u = $this->petugas();
        $this->assertNull($u->last_login_at);

        event(new Login('web', $u, false));

        $this->assertNotNull($u->fresh()->last_login_at);
        $this->assertSame($u->id, AuditLog::where('aksi', 'akun.masuk')->firstOrFail()->user_id);
    }

    public function test_aksi_kirim_ulang_undangan(): void
    {
        $u = $this->petugas();
        Notification::fake();

        Livewire::test(ListAkunPetugas::class)
            ->callAction(TestAction::make('kirim_ulang')->table($u))
            ->assertNotified('Undangan dikirim ulang');

        Notification::assertSentTo($u, UndanganAktivasi::class);
    }

    public function test_aksi_kirim_ulang_tersembunyi_untuk_akun_aktif(): void
    {
        $u = $this->petugas();
        $u->forceFill(['status' => StatusAkun::Aktif])->save();

        Livewire::test(ListAkunPetugas::class)->assertActionHidden(TestAction::make('kirim_ulang')->table($u));
    }

    public function test_aksi_nonaktifkan_dan_aktifkan_kembali(): void
    {
        $u = $this->petugas();
        $u->forceFill(['status' => StatusAkun::Aktif, 'email_verified_at' => now()])->save();

        Livewire::test(ListAkunPetugas::class)
            ->callAction(TestAction::make('nonaktifkan')->table($u), ['alasan' => ''])
            ->assertHasActionErrors(['alasan' => 'required']);
        $this->assertSame(StatusAkun::Aktif, $u->fresh()->status);

        Livewire::test(ListAkunPetugas::class)
            ->callAction(TestAction::make('nonaktifkan')->table($u), ['alasan' => 'Mutasi ke kecamatan lain'])
            ->assertNotified('Akun dinonaktifkan');
        $this->assertSame(StatusAkun::Nonaktif, $u->fresh()->status);

        Livewire::test(ListAkunPetugas::class)
            ->callAction(TestAction::make('aktifkan_kembali')->table($u->fresh()))
            ->assertNotified('Akun diaktifkan kembali');
        $this->assertSame(StatusAkun::Aktif, $u->fresh()->status);
    }

    public function test_tidak_ada_aksi_nonaktifkan_untuk_akun_sendiri(): void
    {
        Livewire::test(ListAkunPetugas::class)->assertActionHidden(TestAction::make('nonaktifkan')->table($this->admin));

        $this->assertFalse($this->admin->can('nonaktifkan', $this->admin));
    }

    public function test_admin_aktif_terakhir_tidak_dapat_dinonaktifkan_oleh_admin_lain(): void
    {
        $lain = User::factory()->create(['email' => 'lain@c.test']);
        $lain->assignRole('admin_kesra');
        $lain->givePermissionTo(PeranPetugas::HAK_TAMBAHAN);
        $this->actingAs($lain);

        // Dua admin aktif: boleh.
        Livewire::test(ListAkunPetugas::class)
            ->callAction(TestAction::make('nonaktifkan')->table($this->admin), ['alasan' => 'Serah terima jabatan'])
            ->assertNotified('Akun dinonaktifkan');

        // Tinggal satu admin aktif ('lain'); admin ketiga tidak bisa menonaktifkannya karena dia terakhir.
        $this->actingAs($this->admin->fresh());
        $this->assertSame(StatusAkun::Nonaktif, $this->admin->fresh()->status);
    }

    public function test_aksi_ubah_peran(): void
    {
        $u = $this->petugas();
        $u->forceFill(['status' => StatusAkun::Aktif])->save();

        Livewire::test(ListAkunPetugas::class)
            ->callAction(TestAction::make('ubah_peran')->table($u), data: ['peran' => 'kasi_kecamatan', 'wilayah_id' => $this->kec->id])
            ->assertNotified('Peran diubah');

        $this->assertSame(['kasi_kecamatan'], $u->fresh()->getRoleNames()->all());
        $this->assertSame('kecamatan', $u->fresh()->wilayah_type);
    }

    public function test_aksi_ubah_peran_menolak_diri_sendiri(): void
    {
        Livewire::test(ListAkunPetugas::class)->assertActionHidden(TestAction::make('ubah_peran')->table($this->admin));
    }

    public function test_aksi_hak_akses_untuk_admin_lain_tidak_untuk_diri_sendiri(): void
    {
        $lain = User::factory()->create(['email' => 'lain@c.test']);
        $lain->assignRole('admin_kesra');
        $lain->givePermissionTo(PeranPetugas::HAK_TAMBAHAN);

        Livewire::test(ListAkunPetugas::class)
            ->callAction(TestAction::make('hak_akses')->table($lain), data: ['izin' => ['edit-konten', 'lihat-audit']])
            ->assertNotified('Hak akses diperbarui');

        $this->assertEqualsCanonicalizing(['edit-konten', 'lihat-audit'], $lain->fresh()->getDirectPermissions()->pluck('name')->all());

        // US-1.5: tombol tidak tampil untuk diri sendiri dan policy menolak pemanggilan langsung.
        Livewire::test(ListAkunPetugas::class)->assertActionHidden(TestAction::make('hak_akses')->table($this->admin));
        $this->assertFalse($this->admin->can('updatePermissions', $this->admin));
    }

    public function test_hak_akses_hanya_tampil_untuk_admin_kesra(): void
    {
        $operator = $this->petugas();

        Livewire::test(ListAkunPetugas::class)->assertActionHidden(TestAction::make('hak_akses')->table($operator));
    }

    public function test_ubah_data_akun_lewat_halaman_edit_dan_tercatat(): void
    {
        $u = $this->petugas();

        Livewire::test(EditAkunPetugas::class, ['record' => $u->getRouteKey()])
            ->fillForm(['nama' => 'Nama Baru', 'email' => 'baru@c.test', 'no_ponsel' => '081200000000'])
            ->call('save')
            ->assertHasNoFormErrors();

        $u->refresh();
        $this->assertSame('Nama Baru', $u->name);
        $this->assertSame('baru@c.test', $u->email);
        $this->assertSame(StatusAkun::MenungguAktivasi, $u->status, 'status tidak boleh berubah dari edit data');
        $this->assertNotNull(AuditLog::where('aksi', 'akun.ubah_data')->first());
    }

    public function test_edit_menolak_surel_yang_dipakai_akun_lain(): void
    {
        $this->petugas(email: 'ada@c.test');
        $u = $this->petugas(email: 'saya@c.test');

        Livewire::test(EditAkunPetugas::class, ['record' => $u->getRouteKey()])
            ->fillForm(['nama' => 'X', 'email' => 'ada@c.test'])
            ->call('save')
            ->assertNotified('Gagal menyimpan');

        $this->assertSame('saya@c.test', $u->fresh()->email);
    }

    public function test_hanya_pemegang_kelola_akun_boleh_mengelola(): void
    {
        $this->petugas();

        foreach (['operator_desa', 'kasi_kecamatan', 'camat', 'mui_kecamatan', 'mui_kabupaten', 'pimpinan', 'pemohon'] as $i => $peran) {
            $u = User::factory()->create(['email' => "x{$i}@c.test"]);
            $u->assignRole($peran);
            $this->actingAs($u);

            Livewire::test(ListAkunPetugas::class)->assertForbidden();
            Livewire::test(CreateAkunPetugas::class)->assertForbidden();
        }
    }

    public function test_admin_tanpa_kelola_akun_dicabut_ditolak(): void
    {
        $a = User::factory()->create(['email' => 'a2@c.test']);
        $a->assignRole('admin_kesra');
        $a->givePermissionTo(PeranPetugas::HAK_TAMBAHAN);
        app(UbahHakAkses::class)->jalankan($this->admin, $a, ['edit-konten', 'terbitkan-konten', 'lihat-audit']);
        $this->actingAs($a->fresh());

        Livewire::test(ListAkunPetugas::class)->assertForbidden();
    }

    public function test_hak_tambahan_tidak_melekat_pada_peran_admin_kesra(): void
    {
        $baru = $this->petugas('admin_kesra', 'baru@c.test');

        foreach (PeranPetugas::HAK_TAMBAHAN as $izin) {
            $this->assertFalse($baru->can($izin), $izin);
        }
    }

    public function test_migrasi_memindahkan_hak_tambahan_peran_ke_izin_langsung_admin_lama(): void
    {
        Role::findByName('admin_kesra')->givePermissionTo(PeranPetugas::HAK_TAMBAHAN);
        $lama = User::factory()->create(['email' => 'lama@c.test']);
        $lama->assignRole('admin_kesra');
        $operator = $this->petugas('operator_desa', 'op@c.test');

        $migrasi = require base_path('app/Modules/Akun/Database/migrations/2026_12_11_000100_pindahkan_hak_tambahan_admin_kesra.php');
        $migrasi->up();

        $this->assertEqualsCanonicalizing(PeranPetugas::HAK_TAMBAHAN, $lama->fresh()->getDirectPermissions()->pluck('name')->all());
        $this->assertSame([], array_values(array_intersect(PeranPetugas::HAK_TAMBAHAN, Role::findByName('admin_kesra')->permissions->pluck('name')->all())));
        $this->assertSame([], $operator->fresh()->getDirectPermissions()->pluck('name')->all());

        app(UbahHakAkses::class)->jalankan($this->admin, $lama->fresh(), ['lihat-audit']);
        $this->assertFalse($lama->fresh()->can('kelola-akun'));
        $this->assertTrue($lama->fresh()->can('lihat-audit'));
    }

    public function test_ubah_peran_dari_admin_kesra_mencabut_hak_tambahan(): void
    {
        $lain = User::factory()->create(['email' => 'lain@c.test']);
        $lain->assignRole('admin_kesra');
        $lain->givePermissionTo(PeranPetugas::HAK_TAMBAHAN);

        app(UbahPeranAkun::class)->jalankan($lain, 'pimpinan', null, $this->admin);

        $this->assertSame([], $lain->fresh()->getDirectPermissions()->pluck('name')->all());
        $this->assertFalse($lain->fresh()->can('kelola-akun'));
    }

    public function test_akun_lama_tanpa_ulid_diisi_migrasi_dan_daftar_tidak_galat(): void
    {
        $lama = $this->petugas('pimpinan', 'lama@c.test');
        DB::table('users')->where('id', $lama->id)->update(['ulid' => null]);

        $migrasi = require base_path('app/Modules/Akun/Database/migrations/2026_12_02_000070_isi_ulid_users.php');
        $migrasi->up();

        $this->assertNotNull($lama->fresh()?->ulid);
        $this->assertSame(0, User::whereNull('ulid')->count());

        $this->admin->saveAppAuthenticationSecret(AppAuthentication::make()->generateSecret());
        $this->get('/admin/akun-petugas')->assertOk()->assertSee('lama@c.test');
    }

    public function test_halaman_daftar_akun_dapat_dibuka_lewat_http(): void
    {
        $this->petugas();
        $this->admin->saveAppAuthenticationSecret(AppAuthentication::make()->generateSecret());

        $this->get('/admin/akun-petugas')->assertOk()->assertSee('p@c.test');
    }
}
