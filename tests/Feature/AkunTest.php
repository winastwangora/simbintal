<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Akun\Actions\AktifkanAkun;
use App\Modules\Akun\Actions\BuatAkunPetugas;
use App\Modules\Akun\Actions\CabutSesi;
use App\Modules\Akun\Actions\KirimUlangUndangan;
use App\Modules\Akun\Actions\NonaktifkanAkun;
use App\Modules\Akun\Actions\UbahHakAkses;
use App\Modules\Akun\Actions\UbahPeranAkun;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Notifications\UndanganAktivasi;
use App\Modules\Akun\Support\PeranPetugas;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Notifikasi\Notifications\TindakanMenunggu;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Kecamatan;
use Database\Seeders\PermissionSeeder;
use DomainException;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schedule;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** AUTH-07, AUTH-08, AUTH-10, AUTH-12 (US-1.3 sampai US-1.5). */
class AkunTest extends TestCase
{
    use RefreshDatabase;

    private Kecamatan $kec;

    private DesaKelurahan $desa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->kec = Kecamatan::create(['kode_kemendagri' => '360301', 'nama' => 'Kec A']);
        $this->desa = DesaKelurahan::create(['kecamatan_id' => $this->kec->id, 'kode_kemendagri' => '3603012001', 'nama' => 'Desa A', 'jenis' => 'desa']);
    }

    private function data(array $ganti = []): array
    {
        return array_merge(['nama' => 'Siti', 'email' => 'siti@contoh.test', 'peran' => 'operator_desa', 'wilayah_id' => $this->desa->id], $ganti);
    }

    private function petugas(string $peran = 'operator_desa', ?int $wilayah = null, string $email = 'p@contoh.test'): User
    {
        Notification::fake();

        return app(BuatAkunPetugas::class)->jalankan($this->data(['peran' => $peran, 'email' => $email, 'wilayah_id' => $wilayah ?? $this->desa->id]));
    }

    private function admin(string $email = 'a@contoh.test'): User
    {
        $u = User::factory()->create(['email' => $email]);
        $u->assignRole('admin_kesra');
        $u->givePermissionTo(PeranPetugas::HAK_TAMBAHAN);

        return $u;
    }

    // --- US-1.3: pembuatan akun petugas ---------------------------------------------------------

    public function test_membuat_akun_operator_desa_menunggu_aktivasi_dengan_cakupan(): void
    {
        Notification::fake();

        $u = app(BuatAkunPetugas::class)->jalankan($this->data(['no_ponsel' => '081234567890']));

        $this->assertSame(StatusAkun::MenungguAktivasi, $u->status);
        $this->assertTrue($u->hasRole('operator_desa'));
        $this->assertSame('desa_kelurahan', $u->wilayah_type);
        $this->assertSame($this->desa->id, $u->wilayah_id);
        $this->assertNotEmpty($u->ulid);
        Notification::assertSentTo($u, UndanganAktivasi::class);
        $this->assertNotNull(AuditLog::where('aksi', 'akun.buat')->first());
    }

    public function test_peran_kabupaten_tanpa_wilayah_dan_peran_kecamatan_dengan_kecamatan(): void
    {
        Notification::fake();
        $simpan = app(BuatAkunPetugas::class);

        $kab = $simpan->jalankan($this->data(['email' => 'k@c.test', 'peran' => 'mui_kabupaten', 'wilayah_id' => null]));
        $this->assertNull($kab->wilayah_type);

        $kasi = $simpan->jalankan($this->data(['email' => 'kasi@c.test', 'peran' => 'kasi_kecamatan', 'wilayah_id' => $this->kec->id]));
        $this->assertSame('kecamatan', $kasi->wilayah_type);
        $this->assertSame($this->kec->id, $kasi->wilayah_id);
    }

    /** @return array<string, array{0: array<string, mixed>, 1: string}> */
    public static function dataAkunSalah(): array
    {
        return [
            'peran pemohon' => [['peran' => 'pemohon', 'wilayah_id' => null], 'bukan peran petugas'],
            'peran tidak dikenal' => [['peran' => 'dewa'], 'bukan peran petugas'],
            'operator tanpa wilayah' => [['wilayah_id' => null], 'wajib dipilih'],
            'kabupaten dengan wilayah' => [['peran' => 'pimpinan'], 'tidak memiliki cakupan'],
            'wilayah tidak ada' => [['wilayah_id' => 99999], 'tidak ditemukan'],
            'surel salah' => [['email' => 'bukan-surel'], 'surel'],
            'nama kosong' => [['nama' => ''], 'nama'],
            'ponsel salah' => [['no_ponsel' => '12-ab'], 'Nomor ponsel tidak valid'],
        ];
    }

    #[DataProvider('dataAkunSalah')]
    public function test_data_akun_tidak_sah_ditolak(array $ganti, string $pesan): void
    {
        Notification::fake();

        try {
            app(BuatAkunPetugas::class)->jalankan($this->data($ganti));
            $this->fail('harus ditolak');
        } catch (DomainException $e) {
            $this->assertStringContainsStringIgnoringCase($pesan, $e->getMessage());
        }

        $this->assertSame(0, User::count());
        Notification::assertNothingSent();
    }

    public function test_surel_dan_ponsel_harus_unik(): void
    {
        $this->petugas(email: 'ada@c.test');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('sudah terdaftar');
        app(BuatAkunPetugas::class)->jalankan($this->data(['email' => 'ada@c.test']));
    }

    public function test_wilayah_nonaktif_tidak_boleh_dipakai(): void
    {
        $this->desa->update(['aktif' => false]);

        $this->expectException(DomainException::class);
        app(BuatAkunPetugas::class)->jalankan($this->data());
    }

    public function test_undangan_berisi_tautan_bertanda_tangan_72_jam_dan_masuk_antrean_notifikasi(): void
    {
        $u = $this->petugas();
        $surat = (new UndanganAktivasi)->toMail($u);

        $this->assertSame('notifikasi', (new UndanganAktivasi)->queue);
        $this->assertStringContainsString('72 jam', implode(' ', $surat->outroLines));
        $this->assertStringContainsString('/aktivasi/'.$u->ulid, $surat->actionUrl);
        $this->assertStringContainsString('signature=', $surat->actionUrl);
        $this->assertStringContainsString('expires=', $surat->actionUrl);
    }

    // --- AUTH-12: aktivasi sekali pakai ---------------------------------------------------------

    private function tautan(User $u): string
    {
        return (string) (new UndanganAktivasi)->toMail($u)->actionUrl;
    }

    public function test_aktivasi_dengan_tautan_sah_mengaktifkan_akun(): void
    {
        $u = $this->petugas();

        $this->get($this->tautan($u))->assertOk()->assertSee('Aktivasi akun');

        $this->post($this->tautan($u), ['sandi' => 'KataSandi123', 'sandi_confirmation' => 'KataSandi123'])
            ->assertRedirect('/masuk');

        $u->refresh();
        $this->assertSame(StatusAkun::Aktif, $u->status);
        $this->assertNotNull($u->email_verified_at);
        $this->assertTrue(Hash::check('KataSandi123', $u->password));
    }

    public function test_tautan_tidak_dapat_dipakai_dua_kali(): void
    {
        $u = $this->petugas();
        $tautan = $this->tautan($u);

        $this->post($tautan, ['sandi' => 'KataSandi123', 'sandi_confirmation' => 'KataSandi123'])->assertRedirect('/masuk');

        $this->get($tautan)->assertStatus(410);
        $this->post($tautan, ['sandi' => 'PenyusupBaru123', 'sandi_confirmation' => 'PenyusupBaru123'])->assertStatus(410);
        $this->assertTrue(Hash::check('KataSandi123', $u->fresh()->password), 'kata sandi tidak boleh berubah');
    }

    public function test_tautan_tanpa_tanda_tangan_atau_kedaluwarsa_ditolak(): void
    {
        $u = $this->petugas();
        $tautan = $this->tautan($u);

        $this->get('/aktivasi/'.$u->ulid)->assertForbidden();
        $this->get(preg_replace('/signature=[^&]+/', 'signature=palsu', $tautan))->assertForbidden();

        $this->travel(73)->hours();
        $this->get($tautan)->assertForbidden();
    }

    public function test_tautan_masih_berlaku_sampai_72_jam(): void
    {
        $u = $this->petugas();
        $tautan = $this->tautan($u);

        $this->travel(71)->hours();
        $this->get($tautan)->assertOk();
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function sandiLemah(): array
    {
        return [
            'terlalu pendek' => ['Ab1', 'Ab1'],
            'tanpa angka' => ['KataSandiPanjang', 'KataSandiPanjang'],
            'tanpa huruf besar' => ['katasandi12345', 'katasandi12345'],
            'tanpa huruf kecil' => ['KATASANDI12345', 'KATASANDI12345'],
            'konfirmasi beda' => ['KataSandi123', 'KataSandi124'],
        ];
    }

    #[DataProvider('sandiLemah')]
    public function test_sandi_lemah_atau_tidak_cocok_ditolak(string $sandi, string $konfirmasi): void
    {
        $u = $this->petugas();

        $this->post($this->tautan($u), ['sandi' => $sandi, 'sandi_confirmation' => $konfirmasi])->assertSessionHasErrors('sandi');

        $this->assertSame(StatusAkun::MenungguAktivasi, $u->fresh()->status);
    }

    public function test_akun_menunggu_aktivasi_tidak_boleh_masuk(): void
    {
        $u = $this->petugas();

        $this->assertFalse($u->status->bolehMasuk());
        $this->expectException(DomainException::class);
        app(AktifkanAkun::class)->jalankan($this->admin(), 'KataSandi123', 'KataSandi123'); // sudah aktif
    }

    public function test_kirim_ulang_undangan_hanya_untuk_akun_belum_aktif(): void
    {
        $u = $this->petugas();
        Notification::fake();

        app(KirimUlangUndangan::class)->jalankan($u);
        Notification::assertSentTo($u, UndanganAktivasi::class);

        $this->expectException(DomainException::class);
        app(KirimUlangUndangan::class)->jalankan($this->admin());
    }

    // --- US-1.4: nonaktif / ubah peran ----------------------------------------------------------

    public function test_nonaktifkan_menahan_akun_mencabut_sesi_dan_menolak_permintaan_berikutnya(): void
    {
        $admin = $this->admin();
        $u = $this->petugas();
        $u->forceFill(['status' => StatusAkun::Aktif])->save();
        $tokenLama = $u->remember_token;

        config(['session.driver' => 'database']);
        DB::table('sessions')->insert([
            ['id' => 's1', 'user_id' => $u->id, 'payload' => '', 'last_activity' => time()],
            ['id' => 's2', 'user_id' => $admin->id, 'payload' => '', 'last_activity' => time()],
        ]);

        app(NonaktifkanAkun::class)->jalankan($u, $admin, 'Pindah tugas ke dinas lain');

        $u->refresh();
        $this->assertSame(StatusAkun::Nonaktif, $u->status);
        $this->assertDatabaseMissing('sessions', ['id' => 's1']);
        $this->assertDatabaseHas('sessions', ['id' => 's2']);
        $this->assertNotSame($tokenLama, $u->remember_token);
        $this->assertDatabaseHas('users', ['id' => $u->id]);
        $this->assertNotNull(AuditLog::where('aksi', 'akun.nonaktifkan')->first());

        // Sesi yang tersisa (mis. Redis) ditolak pada permintaan berikutnya.
        $this->actingAs($u)->get('/')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_sesi_admin_yang_dicabut_ditolak_di_panel(): void
    {
        $a = $this->admin();
        $a->saveAppAuthenticationSecret(AppAuthentication::make()->generateSecret());
        $this->actingAs($a)->withSession(['versi_sesi' => 0])->get('/admin')->assertOk();

        app(CabutSesi::class)->jalankan($a->fresh());

        $this->actingAs($a->fresh())->get('/admin')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_admin_nonaktif_tidak_dapat_membuka_panel(): void
    {
        $a = $this->admin();
        $a->saveAppAuthenticationSecret(AppAuthentication::make()->generateSecret());
        $this->actingAs($a)->get('/admin')->assertOk();

        $a->forceFill(['status' => StatusAkun::Nonaktif])->save();
        $this->actingAs($a->fresh())->get('/admin')->assertForbidden();
    }

    public function test_tidak_dapat_menonaktifkan_diri_sendiri_atau_admin_aktif_terakhir(): void
    {
        $admin = $this->admin();

        try {
            app(NonaktifkanAkun::class)->jalankan($admin, $admin);
            $this->fail('diri sendiri');
        } catch (DomainException $e) {
            $this->assertStringContainsString('sendiri', $e->getMessage());
        }

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('terakhir');
        app(NonaktifkanAkun::class)->jalankan($admin);
    }

    public function test_nonaktifkan_oleh_petugas_wajib_alasan_dan_alasan_diaudit(): void
    {
        $admin = $this->admin();
        $u = $this->petugas();
        $u->forceFill(['status' => StatusAkun::Aktif])->save();

        foreach ([null, '  ', 'abc'] as $alasan) {
            try {
                app(NonaktifkanAkun::class)->jalankan($u, $admin, $alasan);
                $this->fail('alasan wajib');
            } catch (DomainException $e) {
                $this->assertStringContainsString('Alasan', $e->getMessage());
                $this->assertSame(StatusAkun::Aktif, $u->fresh()->status);
            }
        }

        app(NonaktifkanAkun::class)->jalankan($u, $admin, 'Pensiun per 1 Desember');

        $this->assertSame('Pensiun per 1 Desember', AuditLog::where('aksi', 'akun.nonaktifkan')->firstOrFail()->data_sesudah['alasan']);
    }

    public function test_tinjauan_akses_berkala_memberi_tahu_pengelola_akun_dan_diaudit(): void
    {
        $admin = $this->admin();
        $lama = $this->petugas();
        $lama->forceFill(['status' => StatusAkun::Aktif, 'last_login_at' => now()->subDays(120)])->save();
        $baru = $this->petugas(email: 'baru@contoh.test');
        $baru->forceFill(['status' => StatusAkun::Aktif, 'last_login_at' => now()->subDay()])->save();
        Notification::fake();

        $this->artisan('akun:tinjauan-akses')->assertSuccessful();

        $audit = AuditLog::where('aksi', 'akun.tinjauan_akses')->firstOrFail();
        $this->assertSame(1, $audit->data_sesudah['tidak_dipakai']);
        $this->assertSame(1, $audit->data_sesudah['hak_tambahan']);
        Notification::assertSentTo($admin, TindakanMenunggu::class, fn (TindakanMenunggu $n) => $n->judul === 'Tinjauan akses berkala' && str_contains($n->isi, 'lebih dari 90 hari: 1'));
        Notification::assertNotSentTo($lama, TindakanMenunggu::class);
        $this->assertTrue(collect(Schedule::events())->contains(fn ($e) => str_contains((string) $e->command, 'akun:tinjauan-akses')));
    }

    public function test_aktifkan_kembali_akun_nonaktif(): void
    {
        $admin = $this->admin();
        $u = $this->petugas();
        $u->forceFill(['status' => StatusAkun::Aktif, 'email_verified_at' => now()])->save();

        app(NonaktifkanAkun::class)->jalankan($u, $admin, 'Cuti panjang');
        app(NonaktifkanAkun::class)->aktifkanKembali($u->fresh(), $admin);

        $this->assertSame(StatusAkun::Aktif, $u->fresh()->status);
    }

    public function test_ubah_peran_menyesuaikan_cakupan_dan_mencabut_sesi(): void
    {
        $admin = $this->admin();
        $u = $this->petugas();
        $u->forceFill(['status' => StatusAkun::Aktif])->save();
        $lama = $u->remember_token;

        app(UbahPeranAkun::class)->jalankan($u, 'kasi_kecamatan', $this->kec->id, $admin);

        $u->refresh();
        $this->assertSame(['kasi_kecamatan'], $u->getRoleNames()->all());
        $this->assertSame('kecamatan', $u->wilayah_type);
        $this->assertSame($this->kec->id, $u->wilayah_id);
        $this->assertNotSame($lama, $u->remember_token);

        app(UbahPeranAkun::class)->jalankan($u, 'pimpinan', null, $admin);
        $this->assertNull($u->fresh()->wilayah_type);
        $this->assertNull($u->fresh()->wilayah_id);
        Notification::assertSentTo($u, TindakanMenunggu::class, fn (TindakanMenunggu $n) => $n->judul === 'Peran Anda diubah' && str_contains($n->isi, 'Pimpinan'));
    }

    public function test_ubah_peran_menolak_diri_sendiri_pemohon_dan_admin_terakhir(): void
    {
        $admin = $this->admin();
        $pemohon = User::factory()->create(['email' => 'pem@c.test']);
        $pemohon->assignRole('pemohon');
        $lain = $this->admin('lain@c.test');

        foreach ([
            fn () => app(UbahPeranAkun::class)->jalankan($admin, 'pimpinan', null, $admin),
            fn () => app(UbahPeranAkun::class)->jalankan($pemohon, 'pimpinan', null, $admin),
            fn () => app(UbahPeranAkun::class)->jalankan($lain, 'pemohon', null, $admin),
        ] as $coba) {
            try {
                $coba();
                $this->fail('harus ditolak');
            } catch (DomainException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertTrue($lain->fresh()->hasRole('admin_kesra'));
    }

    // --- US-1.5 / AUTH-10: hak akses sendiri ----------------------------------------------------

    public function test_tidak_dapat_mengubah_hak_akses_sendiri(): void
    {
        $admin = $this->admin();

        $this->assertFalse($admin->can('updatePermissions', $admin));

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('sendiri');
        app(UbahHakAkses::class)->jalankan($admin, $admin, ['edit-konten']);
    }

    public function test_mengubah_hak_akses_orang_lain_dan_tercatat(): void
    {
        $admin = $this->admin();
        $lain = $this->admin('lain@c.test');

        Notification::fake();
        app(UbahHakAkses::class)->jalankan($admin, $lain, ['edit-konten', 'lihat-audit']);
        Notification::assertSentTo($lain, TindakanMenunggu::class, fn (TindakanMenunggu $n) => $n->judul === 'Hak akses Anda diperbarui');

        $this->assertEqualsCanonicalizing(['edit-konten', 'lihat-audit'], $lain->fresh()->getDirectPermissions()->pluck('name')->all());
        $log = AuditLog::where('aksi', 'akun.ubah_hak')->firstOrFail();
        $this->assertSame($admin->id, $log->user_id);
    }

    public function test_hanya_hak_tambahan_r6_yang_dapat_diberikan_dan_hanya_oleh_pengelola_akun(): void
    {
        $admin = $this->admin();
        $target = $this->petugas();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('tidak dikenal');
        app(UbahHakAkses::class)->jalankan($admin, $target, ['kunci-nominatif']);
    }

    public function test_tanpa_kelola_akun_tidak_berwenang(): void
    {
        $biasa = User::factory()->create(['email' => 'b@c.test']);
        $biasa->assignRole('kasi_kecamatan');
        $target = $this->petugas();

        $this->assertFalse($biasa->can('updatePermissions', $target));
        $this->assertFalse($biasa->can('viewAny', User::class));

        $this->expectException(DomainException::class);
        app(UbahHakAkses::class)->jalankan($biasa, $target, ['edit-konten']);
    }

    public function test_policy_akun_tidak_pernah_menghapus(): void
    {
        $admin = $this->admin();

        $this->assertFalse($admin->can('delete', $this->petugas()));
        $this->assertTrue($admin->can('create', User::class));
        $this->assertFalse($admin->can('nonaktifkan', $admin));
    }

    public function test_cabut_sesi_aman_dijalankan_pada_driver_selain_database(): void
    {
        $u = $this->admin();
        config(['session.driver' => 'array']);
        $lama = $u->remember_token;

        app(CabutSesi::class)->jalankan($u);

        $this->assertNotSame($lama, $u->fresh()->remember_token);
    }

    public function test_ubah_peran_mengakhiri_sesi_lama_pada_driver_selain_database(): void
    {
        $admin = $this->admin();
        $u = $this->petugas();
        $u->forceFill(['status' => StatusAkun::Aktif, 'password' => 'KataSandiKuat123'])->save();

        $this->post('/masuk', ['email' => $u->email, 'password' => 'KataSandiKuat123'])->assertRedirect();
        $this->assertAuthenticatedAs($u);
        $this->get('/app')->assertOk();

        $this->travel(1)->seconds();
        app(UbahPeranAkun::class)->jalankan($u->fresh(), 'kasi_kecamatan', $this->kec->id, $admin);
        $this->app['auth']->forgetGuards();

        $this->get('/app')->assertRedirect('/masuk')->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/masuk', ['email' => $u->email, 'password' => 'KataSandiKuat123'])->assertRedirect();
        $this->get('/app')->assertOk();
    }

    // --- SEC-01 ---------------------------------------------------------------------------------

    public function test_argon2id_tersedia_dan_menjadi_bawaan(): void
    {
        $hash = Hash::driver('argon2id')->make('KataSandi123');

        $this->assertStringStartsWith('$argon2id$', $hash);
        $this->assertStringContainsString("env('HASH_DRIVER', 'argon2id')", (string) file_get_contents(config_path('hashing.php')));
    }
}
