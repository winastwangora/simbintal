<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Akun\Actions\AturUlangSandi;
use App\Modules\Akun\Actions\BuatAkunPetugas;
use App\Modules\Akun\Actions\DaftarPemohon;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Otp;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Akun\Notifications\KodeOtp;
use App\Modules\Akun\Support\BatasMasuk;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Kecamatan;
use Database\Seeders\AplikasiDemoSeeder;
use Database\Seeders\PermissionSeeder;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/** US-1.1, US-5.1, US-5.2, AUTH-03, AUTH-04 lewat HTTP. */
class MasukDanDaftarWebTest extends TestCase
{
    use RefreshDatabase;

    private DesaKelurahan $desa;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
        Notification::fake();
        RateLimiter::clear('x');
        config(['simbintal.pendaftaran_aktif' => true]);
        $this->seed(PermissionSeeder::class);
        $kec = Kecamatan::create(['kode_kemendagri' => '360301', 'nama' => 'Balaraja']);
        $this->desa = DesaKelurahan::create(['kecamatan_id' => $kec->id, 'kode_kemendagri' => '3603012003', 'nama' => 'Cangkudu', 'jenis' => 'desa']);
    }

    private function ktp(string $nama = 'ktp.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($nama, 1800, 1200);
    }

    /** @return array<string, mixed> */
    private function isian(array $ganti = []): array
    {
        return array_merge([
            'nik' => '3603011501900001', 'kk' => '3603010202120003', 'nama' => 'Ahmad Fauzi', 'email' => 'ahmad@contoh.test', 'no_ponsel' => '081234567890',
            'desa_kelurahan_id' => $this->desa->id, 'program' => 'guru_ngaji', 'sandi' => 'KataSandi123', 'sandi_confirmation' => 'KataSandi123',
            'setuju' => '1', 'ktp' => $this->ktp(),
        ], $ganti);
    }

    private function galat(string $kolom): string
    {
        $e = session('errors');
        $bag = $e instanceof ViewErrorBag ? $e->getBag('default') : new MessageBag((array) $e);

        return (string) $bag->first($kolom);
    }

    private function kodeDari(User $u): string
    {
        $kode = '';
        Notification::assertSentTo($u, KodeOtp::class, function (KodeOtp $n) use (&$kode) {
            $kode = (string) (new \ReflectionProperty($n, 'kode'))->getValue($n);

            return true;
        });

        return $kode;
    }

    private function pemohonAktif(string $email = 'p@contoh.test', StatusAkun $status = StatusAkun::Terverifikasi): User
    {
        $u = User::factory()->create(['email' => $email, 'password' => 'KataSandi123', 'status' => $status]);
        $u->assignRole('pemohon');

        return $u;
    }

    // --- halaman dan flag -----------------------------------------------------------------------

    public function test_halaman_daftar_menampilkan_desa_per_kecamatan_dan_program(): void
    {
        $this->get('/daftar')->assertOk()
            ->assertSee('Kecamatan Balaraja')->assertSee('Cangkudu (Desa)')->assertSee('Guru Ngaji')->assertSee('Petugas Pemulasaran Jenazah')
            ->assertSee('capture="environment"', false)->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('Mengajar mengaji di desa/kelurahan Anda.')->assertSee('Melayani pemulasaran jenazah di lingkungan Anda.');
    }

    public function test_halaman_daftar_meminta_nomor_kk_dan_tetap_terisi_saat_galat(): void
    {
        $this->get('/daftar')->assertOk()->assertSee('name="kk"', false)->assertSee('Nomor Kartu Keluarga (KK)');

        $this->from('/daftar')->post('/daftar', $this->isian(['nik' => '123']))->assertRedirect('/daftar');
        $this->get('/daftar')->assertSee('value="3603010202120003"', false);
    }

    public function test_halaman_auth_memakai_kartu_dan_tombol_tampil_sandi(): void
    {
        $this->get('/masuk')->assertOk()
            ->assertSee('Layanan insentif keagamaan Kabupaten Tangerang')
            ->assertSee('data-tampil-sandi="isian-password" aria-controls="isian-password" aria-pressed="false"', false)
            ->assertSee('type="password"', false);
        $this->get('/lupa-sandi')->assertOk()->assertSee('Layanan insentif keagamaan Kabupaten Tangerang')
            ->assertDontSee('data-tampil-sandi', false);
    }

    public function test_daftar_tidak_tersedia_bila_pendaftaran_belum_dibuka(): void
    {
        config(['simbintal.pendaftaran_aktif' => false]);

        $this->get('/daftar')->assertNotFound();
        $this->post('/daftar', $this->isian())->assertNotFound();
        $this->assertSame(0, User::count());
    }

    public function test_tamu_yang_membuka_app_diarahkan_ke_masuk(): void
    {
        $this->get('/app')->assertRedirect('/masuk');
    }

    public function test_pengguna_masuk_tidak_perlu_melihat_halaman_masuk_lagi(): void
    {
        $this->actingAs($this->pemohonAktif())->get('/masuk')->assertRedirect('/app');
    }

    // --- pendaftaran lewat HTTP -----------------------------------------------------------------

    public function test_alur_penuh_daftar_verifikasi_otp_masuk_ke_app(): void
    {
        $this->post('/daftar', $this->isian())->assertRedirect('/verifikasi');

        $u = User::where('email', 'ahmad@contoh.test')->firstOrFail();
        $this->assertSame(StatusAkun::MenungguOtp, $u->status);
        $this->assertGuest();

        $this->get('/verifikasi')->assertOk()->assertSee('ah***@contoh.test');
        $this->post('/verifikasi', ['kode' => $this->kodeDari($u)])->assertRedirect('/app');

        $this->assertAuthenticatedAs($u);
        $this->assertSame(StatusAkun::MenungguVerifikasi, $u->fresh()->status);
        $this->get('/app')->assertOk()->assertSee('Akun menunggu verifikasi desa/kelurahan')->assertSee('Selamat datang, Ahmad Fauzi');
    }

    public function test_kesalahan_isian_kembali_ke_form_dengan_pesan_dan_tanpa_sandi(): void
    {
        $r = $this->from('/daftar')->post('/daftar', $this->isian(['nik' => '123', 'sandi' => 'lemah', 'sandi_confirmation' => 'lemah']))->assertRedirect('/daftar');
        // Tanpa assertSessionHasErrors di sini: membaca sesi lebih dulu mengubah umur data flash pada tes.
        $halaman = $this->followRedirects($r);
        $halaman->assertSee('Periksa isian berikut')->assertSee('NIK harus 16 digit angka')
            ->assertSee('value="Ahmad Fauzi"', false)   // isian lain dipertahankan
            ->assertDontSee('KataSandi123')             // kata sandi tidak dikembalikan ke form
            ->assertDontSee('value="lemah"', false);
        $this->assertSame(0, User::count());
    }

    public function test_foto_ktp_tidak_perlu_diunggah_ulang_saat_isian_lain_galat(): void
    {
        $this->from('/daftar')->post('/daftar', $this->isian(['nik' => '123']))->assertRedirect('/daftar');

        $sementara = Storage::disk('private')->files('berkas-akun/ktp-sementara');
        $this->assertCount(1, $sementara);
        $this->get('/daftar')->assertOk()->assertSee('Foto KTP-el sudah terunggah')->assertDontSee('name="ktp" type="file" accept="image/jpeg,image/png,image/webp" capture="environment" required', false);

        $this->post('/daftar', array_diff_key($this->isian(), ['ktp' => 1]))->assertRedirect('/verifikasi');

        $path = Pemohon::withoutGlobalScopes()->firstOrFail()->ktp_path;
        $this->assertStringStartsWith('berkas-akun/ktp/', $path);
        Storage::disk('private')->assertExists($path);
        $this->assertSame([], Storage::disk('private')->files('berkas-akun/ktp-sementara'));
        $this->assertNull(session('daftar_ktp'));
    }

    public function test_mengganti_foto_ktp_menghapus_foto_sementara_sebelumnya(): void
    {
        $this->from('/daftar')->post('/daftar', $this->isian(['nik' => '123']));
        $pertama = Storage::disk('private')->files('berkas-akun/ktp-sementara');

        $this->from('/daftar')->post('/daftar', $this->isian(['nik' => '123', 'ktp' => $this->ktp('lain.jpg')]));
        $kedua = Storage::disk('private')->files('berkas-akun/ktp-sementara');

        $this->assertCount(1, $kedua);
        $this->assertNotSame($pertama, $kedua);
    }

    public function test_foto_ktp_sementara_lebih_dari_sehari_dibersihkan(): void
    {
        $disk = Storage::disk('private');
        $disk->put('berkas-akun/ktp-sementara/lama.jpg', 'x');
        $disk->put('berkas-akun/ktp-sementara/baru.jpg', 'x');
        touch($disk->path('berkas-akun/ktp-sementara/lama.jpg'), now()->subHours(25)->getTimestamp());

        $this->artisan('akun:bersihkan-ktp-sementara')->assertSuccessful();

        $disk->assertMissing('berkas-akun/ktp-sementara/lama.jpg');
        $disk->assertExists('berkas-akun/ktp-sementara/baru.jpg');
    }

    public function test_pendaftaran_ganda_menyebut_isian_yang_sudah_terdaftar(): void
    {
        $this->post('/daftar', $this->isian())->assertRedirect('/verifikasi');
        auth()->logout();
        session()->flush();

        $this->post('/daftar', $this->isian(['email' => 'lain@contoh.test', 'no_ponsel' => '082200000001', 'ktp' => $this->ktp()]))
            ->assertSessionHasErrors(['nik' => DaftarPemohon::NIK_SUDAH_ADA])
            ->assertSessionDoesntHaveErrors(['email', 'no_ponsel', 'umum']);
        $this->post('/daftar', $this->isian(['nik' => '3603011501900002', 'no_ponsel' => '082200000002']))
            ->assertSessionHasErrors(['email' => DaftarPemohon::SUREL_SUDAH_ADA])
            ->assertSessionDoesntHaveErrors(['nik', 'no_ponsel', 'umum']);

        $this->from('/daftar')->followingRedirects()->post('/daftar', $this->isian(['nik' => '3603011501900003', 'email' => 'baru@contoh.test']))
            ->assertSee('Nomor ponsel ini sudah terdaftar.')
            ->assertSee('baru@contoh.test');

        $this->assertSame(1, User::where('email', 'ahmad@contoh.test')->count());
    }

    public function test_ktp_wajib_dan_bukan_gambar_ditolak(): void
    {
        $this->post('/daftar', array_diff_key($this->isian(), ['ktp' => 1]))->assertSessionHasErrors('ktp');
        $this->post('/daftar', $this->isian(['ktp' => UploadedFile::fake()->createWithContent('ktp.jpg', 'ini teks, bukan gambar')]))->assertSessionHasErrors('ktp');
        $this->post('/daftar', $this->isian(['ktp' => UploadedFile::fake()->create('ktp.pdf', 10, 'application/pdf')]))->assertSessionHasErrors('ktp');

        $this->assertSame(0, User::count());
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_pendaftaran_dibatasi_per_ip(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/daftar', $this->isian(['nik' => '123']));
        }

        $this->post('/daftar', $this->isian())->assertSessionHasErrors('umum');
        $this->assertSame(0, User::count(), 'pendaftaran ke-11 ditolak walau isian sah');
    }

    // --- OTP lewat HTTP -------------------------------------------------------------------------

    public function test_kode_salah_menampilkan_sisa_percobaan_dan_kirim_ulang_dijeda(): void
    {
        $this->post('/daftar', $this->isian());

        $this->post('/verifikasi', ['kode' => '000000'])->assertSessionHasErrors('kode');
        $this->assertSame(1, Otp::firstOrFail()->percobaan);

        $this->post('/verifikasi/kirim-ulang')->assertSessionHasErrors('kirim_ulang');
        $this->travel(61)->seconds();
        $this->post('/verifikasi/kirim-ulang')->assertSessionHas('status');
    }

    public function test_halaman_verifikasi_tanpa_sesi_pendaftaran_diarahkan_ke_masuk(): void
    {
        $this->get('/verifikasi')->assertRedirect('/masuk');
        $this->post('/verifikasi', ['kode' => '123456'])->assertRedirect('/masuk');
    }

    public function test_percobaan_otp_dibatasi_per_pengguna_dan_ip(): void
    {
        $this->post('/daftar', $this->isian());

        for ($i = 0; $i < 10; $i++) {
            $this->post('/verifikasi', ['kode' => '000000']);
        }

        $this->post('/verifikasi', ['kode' => '000000'])->assertSessionHasErrors('kode');
        $this->assertStringContainsString('Terlalu banyak', $this->galat('kode'));
    }

    // --- masuk ----------------------------------------------------------------------------------

    private function pantauRegenerasiSesi(): void
    {
        HandlerSesiPencatat::$dibaca = HandlerSesiPencatat::$ditulis = [];
        Session::extend('pencatat', fn () => new HandlerSesiPencatat(120));
        config(['session.driver' => 'pencatat']);
    }

    public function test_masuk_berhasil_mengganti_id_sesi_dan_mencatat_login(): void
    {
        $u = $this->pemohonAktif();
        $this->pantauRegenerasiSesi();

        $this->post('/masuk', ['email' => 'P@Contoh.Test', 'password' => 'KataSandi123'])->assertRedirect('/app');

        $this->assertAuthenticatedAs($u);
        $this->assertTrue(HandlerSesiPencatat::regenerasiTerakhir(), 'ID sesi harus diganti setelah masuk (anti session fixation)');
        $this->assertNotNull($u->fresh()->last_login_at);
        $this->assertNotNull(AuditLog::where('aksi', 'akun.masuk')->first());
    }

    public function test_id_sesi_diganti_juga_setelah_otp_dan_2fa(): void
    {
        $this->pantauRegenerasiSesi();
        $this->post('/daftar', $this->isian());
        $this->post('/verifikasi', ['kode' => $this->kodeDari(User::where('email', 'ahmad@contoh.test')->firstOrFail())])->assertRedirect('/app');
        $this->assertTrue(HandlerSesiPencatat::regenerasiTerakhir(), 'masuk otomatis setelah OTP');

        $this->post('/keluar');
        $adm = $this->petugas('admin_kesra', 'adm@contoh.test');
        $adm->saveAppAuthenticationSecret(AppAuthentication::make()->generateSecret());
        $this->post('/masuk', ['email' => 'adm@contoh.test', 'password' => 'KataSandi123'])->assertRedirect('/masuk/dua-faktor');
        $this->assertFalse(HandlerSesiPencatat::regenerasiTerakhir(), 'sebelum 2FA belum masuk, ID boleh tetap');

        $this->post('/masuk/dua-faktor', ['kode' => AppAuthentication::make()->getCurrentCode($adm)])->assertRedirect('/app');
        $this->assertTrue(HandlerSesiPencatat::regenerasiTerakhir(), 'setelah verifikasi 2FA');
    }

    public function test_kata_sandi_salah_dan_akun_tidak_ada_mendapat_pesan_yang_sama(): void
    {
        $this->pemohonAktif();

        $a = $this->post('/masuk', ['email' => 'p@contoh.test', 'password' => 'salah-sekali']);
        $b = $this->post('/masuk', ['email' => 'tidak-ada@contoh.test', 'password' => 'salah-sekali']);

        $a->assertSessionHasErrors(['email' => 'Surel atau kata sandi salah.']);
        $b->assertSessionHasErrors(['email' => 'Surel atau kata sandi salah.']);
        $this->assertGuest();
        $this->assertNotNull(AuditLog::where('aksi', 'akun.masuk_gagal')->first());
    }

    public function test_kegagalan_dari_banyak_alamat_mengunci_akun_sementara(): void
    {
        $this->pemohonAktif();

        foreach (range(1, BatasMasuk::MAKS_GAGAL) as $i) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.1.0.{$i}"])->post('/masuk', ['email' => 'p@contoh.test', 'password' => 'salah'])->assertStatus(302);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.2.0.1'])->post('/masuk', ['email' => 'p@contoh.test', 'password' => 'KataSandi123'])
            ->assertStatus(429)->assertSee('Akun dikunci sementara');
        $this->assertGuest();

        $this->travel(BatasMasuk::JEDA_DETIK + 1)->seconds();
        $this->withServerVariables(['REMOTE_ADDR' => '10.2.0.1'])->post('/masuk', ['email' => 'p@contoh.test', 'password' => 'KataSandi123'])->assertRedirect('/app');
    }

    public function test_atur_ulang_sandi_membuka_kunci_akun(): void
    {
        $u = $this->pemohonAktif();
        foreach (range(1, BatasMasuk::MAKS_GAGAL) as $i) {
            BatasMasuk::gagal('p@contoh.test');
        }
        $this->post('/masuk', ['email' => 'p@contoh.test', 'password' => 'KataSandi123'])->assertStatus(429);

        $token = Password::broker()->createToken($u);
        app(AturUlangSandi::class)->jalankan('p@contoh.test', $token, 'SandiBaru12345', 'SandiBaru12345');

        $this->post('/masuk', ['email' => 'p@contoh.test', 'password' => 'SandiBaru12345'])->assertRedirect('/app');
    }

    public function test_lima_kegagalan_dalam_semenit_memicu_429_selama_semenit(): void
    {
        $this->pemohonAktif();

        for ($i = 1; $i <= 4; $i++) {
            $this->post('/masuk', ['email' => 'p@contoh.test', 'password' => 'salah'])->assertStatus(302);
        }

        $this->post('/masuk', ['email' => 'p@contoh.test', 'password' => 'salah'])->assertStatus(429)->assertHeader('Retry-After');

        // Kata sandi benar pun ditolak selama dikunci.
        $this->post('/masuk', ['email' => 'p@contoh.test', 'password' => 'KataSandi123'])->assertStatus(429)->assertSee('Terlalu banyak percobaan');
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/masuk', ['email' => 'p@contoh.test', 'password' => 'KataSandi123'])->assertRedirect('/app');
    }

    public function test_pembatasan_per_surel_tidak_mengunci_akun_lain(): void
    {
        $this->pemohonAktif();
        $this->pemohonAktif('lain@contoh.test');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/masuk', ['email' => 'p@contoh.test', 'password' => 'salah']);
        }

        $this->post('/masuk', ['email' => 'lain@contoh.test', 'password' => 'KataSandi123'])->assertRedirect('/app');
    }

    public function test_status_akun_menentukan_pintu_masuk(): void
    {
        foreach ([
            [StatusAkun::Ditolak, 'ditolak'], [StatusAkun::Nonaktif, 'tidak aktif'], [StatusAkun::MenungguAktivasi, 'belum diaktivasi'],
        ] as $i => [$status, $pesan]) {
            $this->pemohonAktif("s{$i}@contoh.test", $status);
            $this->post('/masuk', ['email' => "s{$i}@contoh.test", 'password' => 'KataSandi123'])->assertSessionHasErrors('email');
            $this->assertStringContainsString($pesan, $this->galat('email'));
            $this->assertGuest();
        }

        foreach ([StatusAkun::MenungguVerifikasi, StatusAkun::PerluPerbaikan, StatusAkun::Terverifikasi] as $i => $status) {
            $this->pemohonAktif("ok{$i}@contoh.test", $status);
            $this->post('/masuk', ['email' => "ok{$i}@contoh.test", 'password' => 'KataSandi123'])->assertRedirect('/app');
            auth()->logout();
        }
    }

    public function test_akun_menunggu_otp_yang_masuk_diarahkan_ke_verifikasi(): void
    {
        $u = $this->pemohonAktif('o@contoh.test', StatusAkun::MenungguOtp);

        $this->post('/masuk', ['email' => 'o@contoh.test', 'password' => 'KataSandi123'])->assertRedirect('/verifikasi');

        $this->assertGuest();
        $this->get('/verifikasi')->assertOk();
        $this->assertNotSame('', $u->email);
    }

    public function test_keluar_mengakhiri_sesi(): void
    {
        $this->actingAs($this->pemohonAktif())->post('/keluar')->assertRedirect('/');

        $this->assertGuest();
        $this->get('/app')->assertRedirect('/masuk');
    }

    public function test_keluar_butuh_login_dan_token_csrf(): void
    {
        $this->post('/keluar')->assertRedirect('/masuk');
    }

    // --- 2FA ------------------------------------------------------------------------------------

    private function petugas(string $peran, string $email): User
    {
        $u = app(BuatAkunPetugas::class)->jalankan(['nama' => 'P', 'email' => $email, 'peran' => $peran, 'wilayah_id' => null]);
        $u->forceFill(['status' => StatusAkun::Aktif, 'password' => 'KataSandi123'])->save();

        return $u;
    }

    public function test_admin_dan_mui_kabupaten_tanpa_2fa_dipaksa_mengaktifkan(): void
    {
        foreach (['admin_kesra', 'mui_kabupaten'] as $i => $peran) {
            $u = $this->petugas($peran, "w{$i}@contoh.test");
            $this->actingAs($u);

            $this->get('/app')->assertRedirect('/app/dua-faktor/aktifkan');
            $this->get('/app/dua-faktor/aktifkan')->assertOk()->assertSee('data:image/svg+xml', false)->assertSee('Aktifkan verifikasi dua langkah');
            $this->post('/keluar')->assertRedirect('/');
        }
    }

    public function test_logo_gemilang_di_kartu_masuk_login_admin_dan_app(): void
    {
        $logo = 'images/logo-tangerang-gemilang.png';

        // Kartu masuk (di luar header publik).
        [, $isi] = explode('</header>', $this->get('/masuk')->assertOk()->getContent(), 2);
        [$isi] = explode('<footer', $isi, 2);
        $this->assertStringContainsString($logo, $isi);
        $this->assertStringNotContainsString('logo-kab-tangerang', $isi);

        $this->get('/admin/login')->assertOk()->assertSee($logo, false)->assertDontSee('logo-kab-tangerang', false);

        $u = $this->petugas('pimpinan', 'pim2@contoh.test');
        $this->actingAs($u)->get('/app')->assertOk()->assertSee($logo, false)->assertDontSee('logo-kab-tangerang', false);
    }

    public function test_peran_lain_tidak_dipaksa_2fa(): void
    {
        $u = $this->petugas('pimpinan', 'pim@contoh.test');

        $this->actingAs($u)->get('/app')->assertOk();
        $this->get('/app/dua-faktor/aktifkan')->assertOk();
    }

    public function test_aktivasi_2fa_dengan_kode_benar_menyimpan_rahasia_terenkripsi_dan_kode_pemulihan(): void
    {
        $u = $this->petugas('mui_kabupaten', 'mui@contoh.test');
        $this->actingAs($u)->get('/app/dua-faktor/aktifkan');
        $rahasia = (string) session('rahasia_totp');

        $this->post('/app/dua-faktor/aktifkan', ['kode' => '000000'])->assertSessionHasErrors('kode');
        $this->assertFalse($u->fresh()->punyaDuaFaktor());

        $kode = AppAuthentication::make()->getCurrentCode($u->fresh()->forceFill(['app_authentication_secret' => $rahasia]));
        $this->post('/app/dua-faktor/aktifkan', ['kode' => $kode])->assertRedirect('/app');

        $u->refresh();
        $this->assertTrue($u->punyaDuaFaktor());
        $this->assertSame($rahasia, $u->getAppAuthenticationSecret());
        $this->assertNotSame($rahasia, \DB::table('users')->where('id', $u->id)->value('app_authentication_secret'));
        $this->assertCount(8, session('kode_pemulihan'));

        $this->get('/app')->assertOk()->assertSee('Simpan kode pemulihan Anda');
        $this->get('/app')->assertOk()->assertDontSee('Simpan kode pemulihan Anda');
    }

    public function test_masuk_dengan_2fa_butuh_kode_totp(): void
    {
        $u = $this->petugas('admin_kesra', 'adm@contoh.test');
        $u->saveAppAuthenticationSecret(AppAuthentication::make()->generateSecret());

        $this->post('/masuk', ['email' => 'adm@contoh.test', 'password' => 'KataSandi123'])->assertRedirect('/masuk/dua-faktor');
        $this->assertGuest();
        $this->get('/masuk/dua-faktor')->assertOk();

        $this->post('/masuk/dua-faktor', ['kode' => '000000'])->assertSessionHasErrors('kode');
        $this->assertGuest();

        $this->post('/masuk/dua-faktor', ['kode' => AppAuthentication::make()->getCurrentCode($u)])->assertRedirect('/app');
        $this->assertAuthenticatedAs($u);
    }

    public function test_kode_totp_tidak_dapat_dipakai_dua_kali(): void
    {
        $u = $this->petugas('admin_kesra', 'adm@contoh.test');
        $u->saveAppAuthenticationSecret(AppAuthentication::make()->generateSecret());
        $kode = AppAuthentication::make()->getCurrentCode($u);

        $this->post('/masuk', ['email' => 'adm@contoh.test', 'password' => 'KataSandi123']);
        $this->post('/masuk/dua-faktor', ['kode' => $kode])->assertRedirect('/app');
        $this->post('/keluar');

        $this->post('/masuk', ['email' => 'adm@contoh.test', 'password' => 'KataSandi123']);
        $this->post('/masuk/dua-faktor', ['kode' => $kode])->assertSessionHasErrors('kode');
        $this->assertGuest();
    }

    public function test_halaman_dua_faktor_tanpa_langkah_kata_sandi_ditolak(): void
    {
        $this->get('/masuk/dua-faktor')->assertRedirect('/masuk');
        $this->post('/masuk/dua-faktor', ['kode' => '123456'])->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_percobaan_kode_totp_dibatasi(): void
    {
        $u = $this->petugas('admin_kesra', 'adm@contoh.test');
        $u->saveAppAuthenticationSecret(AppAuthentication::make()->generateSecret());
        $this->post('/masuk', ['email' => 'adm@contoh.test', 'password' => 'KataSandi123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/masuk/dua-faktor', ['kode' => '000000']);
        }

        $this->post('/masuk/dua-faktor', ['kode' => AppAuthentication::make()->getCurrentCode($u)])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_pemohon_dan_petugas_melihat_beranda_sesuai_perannya(): void
    {
        $this->actingAs($this->pemohonAktif())->get('/app')->assertOk()->assertSee('Akun terverifikasi')->assertDontSee('Panel administrasi');

        $adm = $this->petugas('admin_kesra', 'adm@contoh.test');
        $adm->saveAppAuthenticationSecret(AppAuthentication::make()->generateSecret());
        $this->actingAs($adm)->get('/app')->assertOk()->assertSee('Panel administrasi')->assertSee('/admin', false);
    }

    public function test_sandi_pemohon_terhash_dan_tidak_pernah_tampil(): void
    {
        $this->post('/daftar', $this->isian());
        $u = User::where('email', 'ahmad@contoh.test')->firstOrFail();

        $this->assertTrue(Hash::check('KataSandi123', $u->password));
        $this->assertNotSame('KataSandi123', $u->password);
        $this->assertNotNull(Pemohon::withoutGlobalScopes()->where('user_id', $u->id)->first());
    }

    public function test_kode_pemulihan_2fa_akun_demo_terhash_dan_input_non_6_digit_tidak_500(): void
    {
        $this->seed(AplikasiDemoSeeder::class);

        foreach (['mui_kabupaten@demo.test', 'admin_kesra@demo.test'] as $surel) {
            $kodePemulihan = User::where('email', $surel)->firstOrFail()->getAppAuthenticationRecoveryCodes();
            $this->assertNotEmpty($kodePemulihan);

            foreach ($kodePemulihan as $hash) {
                $this->assertNotNull(Hash::info($hash)['algo'], 'kode pemulihan harus tersimpan sebagai hash, bukan teks polos');
            }
        }

        $this->post('/masuk', ['email' => 'mui_kabupaten@demo.test', 'password' => AplikasiDemoSeeder::SANDI])
            ->assertRedirect('/masuk/dua-faktor');

        $this->from('/masuk/dua-faktor')
            ->post('/masuk/dua-faktor', ['kode' => AplikasiDemoSeeder::RAHASIA_TOTP])
            ->assertRedirect('/masuk/dua-faktor')
            ->assertSessionHasErrors('kode');

        $this->assertGuest();
    }
}

/**
 * Handler sesi uji. Awal permintaan membaca ID R; akhir permintaan menulis ID W. Bila regenerate() dipanggil,
 * W berbeda dari R (cookie sesi tersaring di lingkungan tes sehingga ID tidak bisa ditanam dari luar).
 */
class HandlerSesiPencatat extends ArraySessionHandler
{
    /** @var list<string> */
    public static array $dibaca = [];

    /** @var list<string> */
    public static array $ditulis = [];

    public function read($sessionId): string|false
    {
        self::$dibaca[] = $sessionId;

        return parent::read($sessionId);
    }

    public function write($sessionId, $data): bool
    {
        self::$ditulis[] = $sessionId;

        return parent::write($sessionId, $data);
    }

    public static function regenerasiTerakhir(): bool
    {
        return self::$dibaca !== [] && end(self::$dibaca) !== end(self::$ditulis);
    }
}
