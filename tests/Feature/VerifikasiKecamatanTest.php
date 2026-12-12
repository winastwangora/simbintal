<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Akun\Actions\BuatAkunPetugas;
use App\Modules\Akun\Actions\DaftarPemohon;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Usulan\Actions\AjukanUlangRevisi;
use App\Modules\Usulan\Actions\KirimUsulan;
use App\Modules\Usulan\Actions\SetujuiPernyataan;
use App\Modules\Usulan\Actions\SiapkanDrafUsulan;
use App\Modules\Usulan\Actions\UbahStatusUsulan;
use App\Modules\Usulan\Actions\UnggahBerkasUsulan;
use App\Modules\Usulan\Enums\JenisBerkas;
use App\Modules\Usulan\Enums\JenisPernyataan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Verifikasi\Actions\BeriRekomendasiKecamatan;
use App\Modules\Verifikasi\Actions\BuatBeritaAcara;
use App\Modules\Verifikasi\Actions\PutuskanVerifikasiKecamatan;
use App\Modules\Verifikasi\Actions\TutupRekapKecamatan;
use App\Modules\Verifikasi\Actions\UnggahBeritaAcara;
use App\Modules\Verifikasi\Models\KeputusanVerifikasi;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Jadwal;
use App\Modules\Wilayah\Models\Kecamatan;
use App\Modules\Wilayah\Models\TahunAnggaran;
use Database\Seeders\PermissionSeeder;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** E9: verifikasi kecamatan (US-9.1 sampai US-9.4, VKC-01..06) dan pengajuan ulang revisi. */
class VerifikasiKecamatanTest extends TestCase
{
    use RefreshDatabase;

    private const PDF = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF";

    private Kecamatan $kec;

    private Kecamatan $kecLain;

    private DesaKelurahan $desa;

    private TahunAnggaran $tahun;

    private User $kasi;

    private User $camat;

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
        $this->kecLain = Kecamatan::create(['kode_kemendagri' => '360302', 'nama' => 'Lain']);
        $this->desa = DesaKelurahan::create(['kecamatan_id' => $this->kec->id, 'kode_kemendagri' => '3603012003', 'nama' => 'Cangkudu', 'jenis' => 'desa']);
        $this->tahun = TahunAnggaran::create(['tahun' => 2027, 'aktif' => true]);
        $this->jadwal('pendaftaran', true);
        $this->jadwal('verifikasi_kecamatan', true);
        $this->kasi = $this->petugas('kasi_kecamatan', $this->kec, 'kasi@contoh.test');
        $this->camat = $this->petugas('camat', $this->kec, 'camat@contoh.test');
        $this->mui = $this->petugas('mui_kecamatan', $this->kec, 'mui@contoh.test');
    }

    private function jadwal(string $tahap, bool $buka): void
    {
        Jadwal::updateOrCreate(
            ['tahun_anggaran_id' => $this->tahun->id, 'program' => 'guru_ngaji', 'tahap' => $tahap],
            $buka ? ['mulai' => now()->subDay(), 'selesai' => now()->addDays(5)] : ['mulai' => now()->subDays(9), 'selesai' => now()->subDays(2)],
        );
    }

    private function petugas(string $peran, Kecamatan $kec, string $surel): User
    {
        $u = app(BuatAkunPetugas::class)->jalankan(['nama' => ucfirst($peran), 'email' => $surel, 'peran' => $peran, 'wilayah_id' => $kec->id]);
        $u->forceFill(['status' => StatusAkun::Aktif])->save();

        return $u;
    }

    private function jpeg(): string
    {
        $im = imagecreatetruecolor(900, 600);
        ob_start();
        imagejpeg($im);

        return (string) ob_get_clean();
    }

    /** Usulan sudah diajukan desa ke kecamatan. */
    private function usulan(string $nik = '3603011501900001', string $surel = 'a@contoh.test'): Usulan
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

        return app(UbahStatusUsulan::class)->jalankan($usulan, StatusUsulan::DiajukanDesa, null);
    }

    private function verifikasi(Usulan $u): Usulan
    {
        return app(PutuskanVerifikasiKecamatan::class)->jalankan($u, $this->kasi, 'disetujui', null);
    }

    private function direkomendasikan(Usulan $u): Usulan
    {
        $this->verifikasi($u);
        $r = app(BeriRekomendasiKecamatan::class);
        $r->jalankan($u->fresh(), $this->camat, 'camat', true, null);

        return $r->jalankan($u->fresh(), $this->mui, 'mui_kecamatan', true, null);
    }

    // --- Kasi PMD ------------------------------------------------------------------------------------

    public function test_kasi_menyetujui_usulan_dan_keputusan_tercatat(): void
    {
        $u = $this->usulan();
        $this->verifikasi($u);

        $this->assertSame(StatusUsulan::DiverifikasiKecamatan, $u->fresh()->status);
        $this->assertSame('disetujui', KeputusanVerifikasi::where('usulan_id', $u->id)->value('keputusan'));
    }

    public function test_revisi_dan_tolak_wajib_catatan_dan_menyimpan_status_asal(): void
    {
        $u = $this->usulan();
        $aksi = app(PutuskanVerifikasiKecamatan::class);

        foreach (['perlu_revisi', 'ditolak'] as $k) {
            try {
                $aksi->jalankan($u, $this->kasi, $k, '  ');
                $this->fail('catatan wajib');
            } catch (DomainException $e) {
                $this->assertStringContainsString('Catatan', $e->getMessage());
            }
        }

        $this->assertSame(StatusUsulan::DiajukanDesa, $u->fresh()->status);
        $aksi->jalankan($u, $this->kasi, 'perlu_revisi', 'KTP buram');
        $this->assertSame(StatusUsulan::PerluRevisi, $u->fresh()->status);
        $this->assertSame('diajukan_desa', $u->fresh()->kembali_ke_jenjang);

        $u2 = $this->usulan('3603011501900002', 'b@contoh.test');
        $aksi->jalankan($u2, $this->kasi, 'ditolak', 'Bukan warga');
        $this->assertSame(StatusUsulan::Ditolak, $u2->fresh()->status);
    }

    public function test_keputusan_tidak_dikenal_dan_status_salah_ditolak(): void
    {
        $u = $this->usulan();

        try {
            app(PutuskanVerifikasiKecamatan::class)->jalankan($u, $this->kasi, 'asal', null);
            $this->fail();
        } catch (DomainException) {
            $this->assertTrue(true);
        }

        $this->verifikasi($u);
        $this->expectExceptionMessage('diajukan desa');
        $this->verifikasi($u->fresh());
    }

    public function test_peran_lain_wilayah_lain_dan_jadwal_tutup_ditolak(): void
    {
        $u = $this->usulan();
        $lain = $this->petugas('kasi_kecamatan', $this->kecLain, 'lain@contoh.test');

        foreach ([$this->camat, $this->mui, $lain] as $pelaku) {
            try {
                app(PutuskanVerifikasiKecamatan::class)->jalankan($u, $pelaku, 'disetujui', null);
                $this->fail('harus ditolak');
            } catch (AuthorizationException) {
                $this->assertSame(StatusUsulan::DiajukanDesa, $u->fresh()->status);
            }
        }

        $this->jadwal('verifikasi_kecamatan', false);
        $this->expectExceptionMessage('tidak dibuka');
        $this->verifikasi($u);
    }

    // --- rekomendasi Camat dan MUI -----------------------------------------------------------------------

    public function test_status_direkomendasikan_hanya_setelah_camat_dan_mui_keduanya(): void
    {
        $u = $this->usulan();
        $this->verifikasi($u);
        $r = app(BeriRekomendasiKecamatan::class);

        $r->jalankan($u->fresh(), $this->camat, 'camat', true, null);
        $this->assertSame(StatusUsulan::DiverifikasiKecamatan, $u->fresh()->status);

        try {
            $r->jalankan($u->fresh(), $this->camat, 'camat', true, null);
            $this->fail('dua kali');
        } catch (DomainException $e) {
            $this->assertStringContainsString('sudah tercatat', $e->getMessage());
        }

        $r->jalankan($u->fresh(), $this->mui, 'mui_kecamatan', true, null);
        $this->assertSame(StatusUsulan::DirekomendasikanKecamatan, $u->fresh()->status);
    }

    public function test_rekomendasi_hanya_pada_usulan_yang_sudah_diverifikasi_kasi_dan_sesuai_peran(): void
    {
        $u = $this->usulan();

        try {
            app(BeriRekomendasiKecamatan::class)->jalankan($u, $this->camat, 'camat', true, null);
            $this->fail('belum diverifikasi');
        } catch (DomainException $e) {
            $this->assertStringContainsString('diverifikasi Kasi', $e->getMessage());
        }

        $this->verifikasi($u);
        $this->expectException(AuthorizationException::class);
        app(BeriRekomendasiKecamatan::class)->jalankan($u->fresh(), $this->camat, 'mui_kecamatan', true, null);
    }

    public function test_mengembalikan_wajib_catatan_lalu_ajukan_ulang_memulai_putaran_baru(): void
    {
        $u = $this->usulan();
        $this->verifikasi($u);
        $r = app(BeriRekomendasiKecamatan::class);
        $r->jalankan($u->fresh(), $this->camat, 'camat', true, null);

        try {
            $r->jalankan($u->fresh(), $this->mui, 'mui_kecamatan', false, '');
            $this->fail('catatan wajib');
        } catch (DomainException) {
            $this->assertSame(StatusUsulan::DiverifikasiKecamatan, $u->fresh()->status);
        }

        $r->jalankan($u->fresh(), $this->mui, 'mui_kecamatan', false, 'Surat keterangan tidak jelas');
        $this->assertSame(StatusUsulan::PerluRevisi, $u->fresh()->status);
        $this->assertSame('diajukan_desa', $u->fresh()->kembali_ke_jenjang);

        app(AjukanUlangRevisi::class)->jalankan($u->fresh(), User::findOrFail($u->user_id));
        $this->assertSame(StatusUsulan::DiajukanDesa, $u->fresh()->status);
        $this->assertNull($u->fresh()->kembali_ke_jenjang);

        try {
            $r->jalankan($u->fresh(), $this->camat, 'camat', true, null);
            $this->fail('Kasi PMD harus memeriksa ulang dulu');
        } catch (DomainException) {
            $this->assertSame(StatusUsulan::DiajukanDesa, $u->fresh()->status);
        }

        // putaran baru: Kasi PMD memeriksa ulang, lalu keduanya harus merekomendasikan lagi
        $this->verifikasi($u->fresh());
        $r->jalankan($u->fresh(), $this->mui, 'mui_kecamatan', true, null);
        $this->assertSame(StatusUsulan::DiverifikasiKecamatan, $u->fresh()->status);
        $r->jalankan($u->fresh(), $this->camat, 'camat', true, null);
        $this->assertSame(StatusUsulan::DirekomendasikanKecamatan, $u->fresh()->status);
    }

    // --- pengajuan ulang oleh pemohon ----------------------------------------------------------------------

    public function test_ajukan_ulang_hanya_pemilik_dan_hanya_saat_perlu_revisi(): void
    {
        $u = $this->usulan();
        $pemohon = User::findOrFail($u->user_id);

        try {
            app(AjukanUlangRevisi::class)->jalankan($u->fresh(), $pemohon);
            $this->fail('bukan revisi');
        } catch (DomainException $e) {
            $this->assertStringContainsString('revisi', $e->getMessage());
        }

        app(PutuskanVerifikasiKecamatan::class)->jalankan($u, $this->kasi, 'perlu_revisi', 'Perbaiki');
        $this->expectException(AuthorizationException::class);
        app(AjukanUlangRevisi::class)->jalankan($u->fresh(), $this->kasi);
    }

    public function test_pemohon_mengajukan_ulang_lewat_web_dan_kembali_ke_kasi(): void
    {
        $u = $this->usulan();
        app(PutuskanVerifikasiKecamatan::class)->jalankan($u, $this->kasi, 'perlu_revisi', 'Perbaiki foto');
        $pemohon = User::findOrFail($u->user_id);

        $this->actingAs($pemohon)->get('/app/usulan')->assertOk()->assertSee('Ajukan ulang');
        $this->actingAs($pemohon)->post('/app/usulan/ajukan-ulang')->assertSessionHas('status');
        $this->assertSame(StatusUsulan::DiajukanDesa, $u->fresh()->status);
    }

    // --- rekap dan Berita Acara -----------------------------------------------------------------------------

    public function test_berita_acara_menunggu_semua_usulan_final_lalu_rekap_ditutup(): void
    {
        $a = $this->usulan();
        $b = $this->usulan('3603011501900002', 'b@contoh.test');
        $this->direkomendasikan($a);
        $ba = app(BuatBeritaAcara::class);

        try {
            $ba->jalankan($this->kasi, $this->tahun, ProgramInsentif::GuruNgaji);
            $this->fail('masih ada usulan belum final');
        } catch (DomainException $e) {
            $this->assertStringContainsString('belum berkeputusan', $e->getMessage());
        }

        app(PutuskanVerifikasiKecamatan::class)->jalankan($b, $this->kasi, 'ditolak', 'Tidak memenuhi syarat');
        $surat = $ba->jalankan($this->kasi, $this->tahun, ProgramInsentif::GuruNgaji);
        Storage::disk('private')->assertExists($surat->path_draf);
        Http::assertSent(fn ($r) => str_contains((string) $r->body(), 'Pemohon 01') && ! str_contains((string) $r->body(), 'Pemohon 02'));
        Http::assertSent(fn ($r) => str_contains((string) $r->body(), '360301******0001') && ! str_contains((string) $r->body(), '3603011501900001'));

        try {
            app(TutupRekapKecamatan::class)->jalankan($this->kasi, $this->tahun, ProgramInsentif::GuruNgaji);
            $this->fail('belum ada ttd');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Unggah', $e->getMessage());
        }

        foreach (['bukan pdf', $this->jpeg()] as $palsu) {
            try {
                app(UnggahBeritaAcara::class)->jalankan($this->kasi, $this->tahun, ProgramInsentif::GuruNgaji, $palsu);
                $this->fail('harus PDF');
            } catch (DomainException) {
                $this->assertTrue(true);
            }
        }

        app(UnggahBeritaAcara::class)->jalankan($this->kasi, $this->tahun, ProgramInsentif::GuruNgaji, self::PDF);
        $rekap = app(TutupRekapKecamatan::class)->jalankan($this->kasi, $this->tahun, ProgramInsentif::GuruNgaji);
        $this->assertTrue($rekap->ditutup());

        // setelah ditutup, keputusan kecamatan terkunci
        $c = $this->usulan('3603011501900003', 'c@contoh.test');
        $this->expectExceptionMessage('sudah ditutup');
        app(PutuskanVerifikasiKecamatan::class)->jalankan($c, $this->kasi, 'disetujui', null);
    }

    public function test_tutup_ditolak_bila_daftar_rekomendasi_berubah_setelah_ttd(): void
    {
        $a = $this->usulan();
        $this->direkomendasikan($a);
        app(BuatBeritaAcara::class)->jalankan($this->kasi, $this->tahun, ProgramInsentif::GuruNgaji);
        app(UnggahBeritaAcara::class)->jalankan($this->kasi, $this->tahun, ProgramInsentif::GuruNgaji, self::PDF);

        // usulan baru masuk dan direkomendasikan sebelum rekap ditutup -> daftar berubah
        $b = $this->usulan('3603011501900002', 'b@contoh.test');
        $this->direkomendasikan($b);

        $this->expectExceptionMessage('berubah');
        app(TutupRekapKecamatan::class)->jalankan($this->kasi, $this->tahun, ProgramInsentif::GuruNgaji);
    }

    public function test_tutup_ditolak_bila_ada_usulan_baru_belum_berkeputusan(): void
    {
        $a = $this->usulan();
        $this->direkomendasikan($a);
        app(BuatBeritaAcara::class)->jalankan($this->kasi, $this->tahun, ProgramInsentif::GuruNgaji);
        app(UnggahBeritaAcara::class)->jalankan($this->kasi, $this->tahun, ProgramInsentif::GuruNgaji, self::PDF);
        $this->usulan('3603011501900002', 'b@contoh.test');

        $this->expectExceptionMessage('belum berkeputusan');
        app(TutupRekapKecamatan::class)->jalankan($this->kasi, $this->tahun, ProgramInsentif::GuruNgaji);
    }

    public function test_hanya_kasi_yang_mengelola_rekap(): void
    {
        $a = $this->usulan();
        $this->direkomendasikan($a);

        $this->expectException(AuthorizationException::class);
        app(BuatBeritaAcara::class)->jalankan($this->camat, $this->tahun, ProgramInsentif::GuruNgaji);
    }

    // --- web -----------------------------------------------------------------------------------------------------

    public function test_daftar_dan_detail_hanya_kecamatan_sendiri_dan_nik_tersamar(): void
    {
        $a = $this->usulan();
        $lain = $this->petugas('kasi_kecamatan', $this->kecLain, 'lain@contoh.test');

        $this->actingAs($this->kasi)->get('/app/verifikasi-kecamatan')->assertOk()->assertSee('Pemohon 01');
        $this->actingAs($lain)->get('/app/verifikasi-kecamatan')->assertOk()->assertDontSee('Pemohon 01');
        $this->actingAs($this->kasi)->get("/app/verifikasi-kecamatan/{$a->ulid}")->assertOk()
            ->assertDontSee('3603011501900001')->assertSee('360301******0001')->assertSee('**** 0001')->assertSee('Keputusan verifikasi administrasi')
            ->assertSee('Jumlah murid')->assertDontSee('jumlah murid');
        $this->actingAs($lain)->get("/app/verifikasi-kecamatan/{$a->ulid}")->assertNotFound();
    }

    public function test_putuskan_dan_rekomendasi_lewat_web(): void
    {
        $a = $this->usulan();
        $this->actingAs($this->kasi)->post("/app/verifikasi-kecamatan/{$a->ulid}/putuskan", ['keputusan' => 'perlu_revisi', 'catatan' => ''])->assertSessionHas('galat');
        $this->actingAs($this->kasi)->post("/app/verifikasi-kecamatan/{$a->ulid}/putuskan", ['keputusan' => 'disetujui'])->assertSessionHas('status');
        $this->actingAs($this->camat)->get("/app/verifikasi-kecamatan/{$a->ulid}")->assertSee('Rekomendasi Camat');
        $this->actingAs($this->camat)->post("/app/verifikasi-kecamatan/{$a->ulid}/rekomendasi", ['keputusan' => 'merekomendasikan'])->assertSessionHas('status');
        $this->actingAs($this->mui)->post("/app/verifikasi-kecamatan/{$a->ulid}/rekomendasi", ['keputusan' => 'merekomendasikan'])->assertSessionHas('status');
        $this->assertSame(StatusUsulan::DirekomendasikanKecamatan, $a->fresh()->status);
    }

    public function test_pemohon_dan_operator_desa_tidak_mengakses_verifikasi_kecamatan(): void
    {
        $a = $this->usulan();
        $this->actingAs(User::findOrFail($a->user_id))->get('/app/verifikasi-kecamatan')->assertForbidden()
            ->assertSee('Cara meminta akses')->assertSee('operator desa/kelurahan');
        $op = app(BuatAkunPetugas::class)->jalankan(['nama' => 'Op', 'email' => 'op@contoh.test', 'peran' => 'operator_desa', 'wilayah_id' => $this->desa->id]);
        $op->forceFill(['status' => StatusAkun::Aktif])->save();
        $this->actingAs($op)->get('/app/verifikasi-kecamatan')->assertForbidden()
            ->assertSee('Pengelola Akun')->assertSee('Operator Desa/Kelurahan');
        $this->actingAs($this->camat)->get('/app/verifikasi-kecamatan/rekap/guru_ngaji')->assertForbidden();
    }

    public function test_alur_rekap_lewat_web_dan_berkas_ba_bertanda_tangan(): void
    {
        $a = $this->usulan();
        $this->direkomendasikan($a);
        $this->actingAs($this->kasi)->post('/app/verifikasi-kecamatan/rekap/guru_ngaji/berita-acara')->assertSessionHas('status');
        $this->actingAs($this->kasi)->post('/app/verifikasi-kecamatan/rekap/guru_ngaji/berita-acara/unggah', ['berita_acara' => UploadedFile::fake()->createWithContent('t.pdf', self::PDF)])->assertSessionHas('status');
        $this->actingAs($this->kasi)->get('/app/verifikasi-kecamatan/rekap/guru_ngaji')->assertOk()->assertSee('Sesuai daftar saat ini');

        $url = URL::temporarySignedRoute('berkas.berita-acara', now()->addMinutes(5), ['tahun' => $this->tahun->id, 'program' => 'guru_ngaji', 'jenis' => 'ttd']);
        $this->actingAs($this->kasi)->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertTrue(AuditLog::where('aksi', 'berita_acara.unduh')->where('user_id', $this->kasi->id)->exists());
        $this->actingAs($this->kasi)->get("/berkas/berita-acara/{$this->tahun->id}/guru_ngaji/ttd")->assertForbidden();
        $this->actingAs($this->petugas('kasi_kecamatan', $this->kecLain, 'lain@contoh.test'))->get($url)->assertNotFound();

        $this->actingAs($this->kasi)->post('/app/verifikasi-kecamatan/rekap/guru_ngaji/tutup')->assertSessionHas('status');
    }
}
