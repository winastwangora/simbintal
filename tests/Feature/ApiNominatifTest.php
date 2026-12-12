<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Akun\Actions\BuatAkunPetugas;
use App\Modules\Akun\Actions\CabutSesi;
use App\Modules\Akun\Actions\DaftarPemohon;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Nominatif\Actions\KunciDaftarNominatif;
use App\Modules\Usulan\Actions\KirimUsulan;
use App\Modules\Usulan\Actions\SetujuiPernyataan;
use App\Modules\Usulan\Actions\SiapkanDrafUsulan;
use App\Modules\Usulan\Actions\UbahStatusUsulan;
use App\Modules\Usulan\Actions\UnggahBerkasUsulan;
use App\Modules\Usulan\Enums\JenisBerkas;
use App\Modules\Usulan\Enums\JenisPernyataan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Validasi\Jobs\ValidasiMassal;
use App\Modules\Validasi\Support\MesinValidasi;
use App\Modules\Verifikasi\Actions\BeriRekomendasiKecamatan;
use App\Modules\Verifikasi\Actions\BuatBeritaAcara;
use App\Modules\Verifikasi\Actions\PutuskanVerifikasiKecamatan;
use App\Modules\Verifikasi\Actions\SetujuiMuiKabupaten;
use App\Modules\Verifikasi\Actions\TutupRekapKecamatan;
use App\Modules\Verifikasi\Actions\UnggahBeritaAcara;
use App\Modules\Verifikasi\Actions\ValidasiKabupaten;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Jadwal;
use App\Modules\Wilayah\Models\Kecamatan;
use App\Modules\Wilayah\Models\Kuota;
use App\Modules\Wilayah\Models\NominalInsentif;
use App\Modules\Wilayah\Models\TahunAnggaran;
use Database\Seeders\PermissionSeeder;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** E12: API v1 nominatif hanya-baca (US-12.5). */
class ApiNominatifTest extends TestCase
{
    use RefreshDatabase;

    private const PDF = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF";

    private Kecamatan $kec;

    private DesaKelurahan $desa;

    private TahunAnggaran $tahun;

    private User $kasi;

    private User $camat;

    private User $muiKec;

    private User $admin;

    private User $mui;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
        Notification::fake();
        config(['simbintal.gotenberg_url' => 'http://gotenberg:3000']);
        Http::fake(['gotenberg:3000/*' => Http::response(self::PDF, 200)]);
        $this->seed(PermissionSeeder::class);
        $this->kec = Kecamatan::create(['kode_kemendagri' => '360301', 'nama' => 'Balaraja']);
        $this->desa = DesaKelurahan::create(['kecamatan_id' => $this->kec->id, 'kode_kemendagri' => '3603012003', 'nama' => 'Cangkudu', 'jenis' => 'desa']);
        $this->tahun = TahunAnggaran::create(['tahun' => 2027, 'aktif' => true]);
        foreach (['pendaftaran', 'verifikasi_kecamatan', 'validasi_kabupaten', 'klarifikasi'] as $t) {
            $this->jadwal($t, true);
        }
        Kuota::unguarded(fn () => Kuota::create(['desa_kelurahan_id' => $this->desa->id, 'tahun_anggaran_id' => $this->tahun->id, 'program' => 'guru_ngaji', 'jumlah' => 5, 'terpilih' => 0]));
        $this->kasi = $this->petugas('kasi_kecamatan', 'kasi@contoh.test', $this->kec->id);
        $this->camat = $this->petugas('camat', 'camat@contoh.test', $this->kec->id);
        $this->muiKec = $this->petugas('mui_kecamatan', 'muikec@contoh.test', $this->kec->id);
        $this->admin = $this->petugas('admin_kesra', 'admin@contoh.test');
        $this->mui = $this->petugas('mui_kabupaten', 'muikab@contoh.test');
    }

    private function jadwal(string $tahap, bool $buka): void
    {
        Jadwal::updateOrCreate(
            ['tahun_anggaran_id' => $this->tahun->id, 'program' => 'guru_ngaji', 'tahap' => $tahap],
            $buka ? ['mulai' => now()->subDay(), 'selesai' => now()->addDays(5)] : ['mulai' => now()->subDays(9), 'selesai' => now()->subDays(2)],
        );
    }

    private function petugas(string $peran, string $surel, ?int $wilayah = null): User
    {
        $u = app(BuatAkunPetugas::class)->jalankan(['nama' => ucfirst($peran), 'email' => $surel, 'peran' => $peran, 'wilayah_id' => $wilayah]);
        $u->forceFill(['status' => StatusAkun::Aktif])->save();

        if ($u->wajibDuaFaktor()) {
            $u->saveAppAuthenticationSecret(AppAuthentication::make()->generateSecret());
        }

        return $u;
    }

    private function jpeg(): string
    {
        $im = imagecreatetruecolor(900, 600);
        ob_start();
        imagejpeg($im);

        return (string) ob_get_clean();
    }

    /** Usulan sampai direkomendasikan_kecamatan. */
    private function usulan(string $nik, string $surel): Usulan
    {
        $u = app(DaftarPemohon::class)->jalankan([
            'nik' => $nik, 'kk' => $nik, 'nama' => 'Pemohon '.substr($nik, -2), 'email' => $surel, 'desa_kelurahan_id' => $this->desa->id, 'program' => 'guru_ngaji',
            'sandi' => 'KataSandi123', 'sandi_confirmation' => 'KataSandi123', 'setuju' => '1',
        ], $this->jpeg());
        $u->forceFill(['status' => StatusAkun::Terverifikasi, 'email_verified_at' => now()])->save();
        $usulan = app(SiapkanDrafUsulan::class)->jalankan($u);
        $this->actingAs($u)->putJson('/app/usulan/draf', ['data_program' => ['lama_mengajar_tahun' => 5, 'jumlah_murid' => 20, 'tempat_mengajar' => 'Mushola'], 'rekening_bjb' => '1234567890', 'npwp' => '123456789012345'])->assertOk();
        foreach ([JenisBerkas::PasFoto, JenisBerkas::SuratKeterangan, JenisBerkas::BukuTabungan, JenisBerkas::Npwp] as $j) {
            app(UnggahBerkasUsulan::class)->jalankan($usulan, $u, $j, $this->jpeg());
        }
        foreach (JenisPernyataan::untuk($usulan->program) as $p) {
            app(SetujuiPernyataan::class)->jalankan($usulan, $u, $p, '127.0.0.1');
        }
        $usulan = app(KirimUsulan::class)->jalankan($usulan->fresh(), $u);
        app(UbahStatusUsulan::class)->jalankan($usulan, StatusUsulan::DiajukanDesa, null);
        app(PutuskanVerifikasiKecamatan::class)->jalankan($usulan, $this->kasi, 'disetujui', null);
        app(BeriRekomendasiKecamatan::class)->jalankan($usulan->fresh(), $this->camat, 'camat', true, null);

        return app(BeriRekomendasiKecamatan::class)->jalankan($usulan->fresh(), $this->muiKec, 'mui_kecamatan', true, null);
    }

    private function tutupRekap(): void
    {
        app(BuatBeritaAcara::class)->jalankan($this->kasi, $this->tahun, ProgramInsentif::GuruNgaji);
        app(UnggahBeritaAcara::class)->jalankan($this->kasi, $this->tahun, ProgramInsentif::GuruNgaji, self::PDF);
        app(TutupRekapKecamatan::class)->jalankan($this->kasi, $this->tahun, ProgramInsentif::GuruNgaji);
    }

    /** Dua usulan sampai disetujui_mui_kabupaten, rekap ditutup. */
    private function sampaiMui(): array
    {
        $a = $this->usulan('3603011501900001', 'a@contoh.test');
        $b = $this->usulan('3603011501900002', 'b@contoh.test');
        $this->tutupRekap();
        foreach ([$a, $b] as $u) {
            app(ValidasiKabupaten::class)->jalankan($u, $this->admin, 'disetujui', null);
            app(SetujuiMuiKabupaten::class)->jalankan($u->fresh(), $this->mui, true, null);
        }

        return [$a, $b];
    }

    private function massal(): void
    {
        (new ValidasiMassal($this->tahun->id, 'guru_ngaji'))->handle(app(MesinValidasi::class));
    }

    private function terkunci(): void
    {
        NominalInsentif::updateOrCreate(['tahun_anggaran_id' => $this->tahun->id, 'program' => 'guru_ngaji'], ['nominal' => 300000]);
        $this->sampaiMui();
        $this->massal();
        app(KunciDaftarNominatif::class)->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji);
    }

    private function token(User $u, array $abilities = ['nominatif:read']): string
    {
        return $u->createToken('uji', $abilities, now()->addDays(90))->plainTextToken;
    }

    private function api(string $token, string $url = '/api/v1/nominatif'): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer '.$token)->getJson($url);
    }

    public function test_sesi_web_tidak_dapat_dipakai_untuk_api(): void
    {
        $this->terkunci();

        $this->actingAs($this->admin)->getJson('/api/v1/nominatif')->assertUnauthorized();
    }

    public function test_tanpa_token_ditolak_401(): void
    {
        $this->getJson('/api/v1/nominatif')->assertUnauthorized();
        $this->withHeader('Authorization', 'Bearer palsu')->getJson('/api/v1/nominatif')->assertUnauthorized();
    }

    public function test_token_tanpa_ability_ditolak(): void
    {
        $this->terkunci();

        $this->api($this->token($this->admin, ['lain:baca']))->assertForbidden();
    }

    public function test_admin_membaca_nominatif_tersamar(): void
    {
        $this->terkunci();
        $r = $this->api($this->token($this->admin))->assertOk();

        $r->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 2)->assertJsonPath('meta.tahun', 2027);
        $r->assertJsonPath('data.0.nik', '360301******0001')->assertJsonPath('data.0.nominal', 300000)->assertJsonPath('data.0.status', 'nominatif')
            ->assertJsonPath('data.0.kecamatan', 'Balaraja')->assertJsonPath('data.0.desa_kelurahan', 'Cangkudu');
        $isi = $r->getContent();
        $this->assertStringNotContainsString('3603011501900001', $isi);
        $this->assertStringNotContainsString('1234567890', $isi);
        foreach (['alamat', 'rekening', 'npwp', 'email'] as $kunci) {
            $this->assertArrayNotHasKey($kunci, $r->json('data.0'));
        }
        $this->assertStringContainsString('no-store', (string) $r->headers->get('Cache-Control'));
    }

    public function test_pimpinan_boleh_tetapi_peran_lain_tidak(): void
    {
        $this->terkunci();
        $pimpinan = $this->petugas('pimpinan', 'pimpinan@contoh.test');

        $this->api($this->token($pimpinan))->assertOk();
        foreach ([$this->kasi, $this->mui, $this->camat] as $u) {
            $this->api($this->token($u))->assertForbidden();
        }
    }

    public function test_akun_nonaktif_tidak_dapat_memakai_token(): void
    {
        $this->terkunci();
        $t = $this->token($this->admin);
        $this->admin->forceFill(['status' => StatusAkun::Nonaktif])->save();

        $this->api($t)->assertForbidden();
    }

    public function test_token_kedaluwarsa_ditolak(): void
    {
        $this->terkunci();
        $t = $this->admin->createToken('lama', ['nominatif:read'], now()->subMinute())->plainTextToken;

        $this->api($t)->assertUnauthorized();
    }

    public function test_filter_dan_paginasi(): void
    {
        $this->terkunci();
        $t = $this->token($this->admin);

        $this->api($t, '/api/v1/nominatif?program=pemulasaran_jenazah')->assertOk()->assertJsonCount(0, 'data');
        $r = $this->api($t, '/api/v1/nominatif?per_page=1')->assertOk();
        $r->assertJsonCount(1, 'data')->assertJsonPath('meta.halaman_terakhir', 2);
        $this->api($t, '/api/v1/nominatif?per_page=1&page=2')->assertJsonPath('data.0.nik', '360301******0002');
        $this->api($t, '/api/v1/nominatif?per_page=101')->assertStatus(422);
        $this->api($t, '/api/v1/nominatif?program=lain')->assertStatus(422);
        $this->api($t, '/api/v1/nominatif?tahun=1999')->assertNotFound();
    }

    public function test_hanya_usulan_nominatif_atau_sk_yang_muncul(): void
    {
        $this->usulan('3603011501900001', 'a@contoh.test');

        $this->api($this->token($this->admin))->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_pembacaan_api_dicatat_di_audit(): void
    {
        $this->terkunci();
        $this->api($this->token($this->admin))->assertOk();

        $this->assertTrue(AuditLog::where('aksi', 'api.nominatif_baca')->where('user_id', $this->admin->id)->exists());
    }

    public function test_perintah_buat_token(): void
    {
        $this->artisan('api:buat-token', ['email' => 'admin@contoh.test', 'nama' => 'sistem-a'])->assertSuccessful();
        $this->assertSame(1, $this->admin->tokens()->count());
        $this->assertSame(['nominatif:read'], $this->admin->tokens()->first()->abilities);
        $this->assertNotNull($this->admin->tokens()->first()->expires_at);
        $this->assertTrue(AuditLog::where('aksi', 'api.token_terbit')->exists());

        $this->artisan('api:buat-token', ['email' => 'kasi@contoh.test', 'nama' => 'x'])->assertFailed();
        $this->artisan('api:buat-token', ['email' => 'tidak@ada.test', 'nama' => 'x'])->assertFailed();
        $this->assertSame(0, $this->kasi->tokens()->count());
    }

    public function test_dokumentasi_api_hanya_untuk_admin(): void
    {
        $this->get('/api/docs')->assertForbidden();
        $this->actingAs($this->kasi)->get('/api/docs')->assertForbidden();
        $this->actingAs($this->admin)->get('/api/docs')->assertOk();
        $json = $this->actingAs($this->admin)->getJson('/api/docs.json')->assertOk()->json();
        $this->assertArrayHasKey('/v1/nominatif', $json['paths']);
    }

    public function test_usulan_disetujui_mui_yang_belum_masuk_nominatif_tidak_muncul(): void
    {
        NominalInsentif::updateOrCreate(['tahun_anggaran_id' => $this->tahun->id, 'program' => 'guru_ngaji'], ['nominal' => 300000]);
        $this->sampaiMui();

        $this->api($this->token($this->admin))->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_cabut_sesi_mencabut_token_api(): void
    {
        $t = $this->token($this->admin);
        $this->assertSame(1, $this->admin->tokens()->count());
        app(CabutSesi::class)->jalankan($this->admin);

        $this->assertSame(0, $this->admin->tokens()->count());
        $this->api($t)->assertUnauthorized();
    }
}
