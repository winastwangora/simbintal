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
use App\Modules\Usulan\Actions\UnggahBerkasUsulan;
use App\Modules\Usulan\Enums\JenisBerkas;
use App\Modules\Usulan\Enums\JenisPernyataan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Validasi\Models\HasilValidasi;
use App\Modules\Verifikasi\Actions\AjukanUsulanDesa;
use App\Modules\Verifikasi\Actions\BatalPilihUsulanDesa;
use App\Modules\Verifikasi\Actions\BuatSuratPengantar;
use App\Modules\Verifikasi\Actions\KembalikanUsulanDesa;
use App\Modules\Verifikasi\Actions\PilihUsulanDesa;
use App\Modules\Verifikasi\Actions\TutupPemilihanDesa;
use App\Modules\Verifikasi\Actions\UnggahSuratPengantar;
use App\Modules\Verifikasi\Exceptions\KuotaPenuhException;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Jadwal;
use App\Modules\Wilayah\Models\Kecamatan;
use App\Modules\Wilayah\Models\Kuota;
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

/** E8: verifikasi desa/kelurahan (US-8.1 sampai US-8.4, VDS-01..04, NFR-04). */
class VerifikasiDesaTest extends TestCase
{
    use RefreshDatabase;

    private DesaKelurahan $desa;

    private DesaKelurahan $desaLain;

    private TahunAnggaran $tahun;

    private User $op;

    private int $statusPdf = 200;

    private const PDF = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF";

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
        Notification::fake();
        config(['simbintal.gotenberg_url' => 'http://gotenberg:3000']);
        Http::fake(['gotenberg:3000/*' => fn () => Http::response($this->statusPdf === 200 ? self::PDF : 'galat', $this->statusPdf)]);
        $this->seed(PermissionSeeder::class);
        $kec = Kecamatan::create(['kode_kemendagri' => '360301', 'nama' => 'Balaraja']);
        $this->desa = DesaKelurahan::create(['kecamatan_id' => $kec->id, 'kode_kemendagri' => '3603012003', 'nama' => 'Cangkudu', 'jenis' => 'desa']);
        $this->desaLain = DesaKelurahan::create(['kecamatan_id' => $kec->id, 'kode_kemendagri' => '3603012004', 'nama' => 'Lain', 'jenis' => 'desa']);
        $this->tahun = TahunAnggaran::create(['tahun' => 2027, 'aktif' => true]);
        $this->jadwal('pendaftaran', true);
        $this->jadwal('verifikasi_desa', true);
        $this->kuota($this->desa, 2);
        $this->op = $this->operator($this->desa);
    }

    private function jadwal(string $tahap, bool $buka): void
    {
        Jadwal::updateOrCreate(
            ['tahun_anggaran_id' => $this->tahun->id, 'program' => 'guru_ngaji', 'tahap' => $tahap],
            $buka ? ['mulai' => now()->subDay(), 'selesai' => now()->addDays(5)] : ['mulai' => now()->subDays(9), 'selesai' => now()->subDays(2)],
        );
    }

    private function kuota(DesaKelurahan $desa, ?int $jumlah): void
    {
        Kuota::unguarded(fn () => Kuota::updateOrCreate(['desa_kelurahan_id' => $desa->id, 'tahun_anggaran_id' => $this->tahun->id, 'program' => 'guru_ngaji'], ['jumlah' => $jumlah, 'terpilih' => 0]));
    }

    private function operator(DesaKelurahan $desa, string $surel = 'op@contoh.test'): User
    {
        $u = app(BuatAkunPetugas::class)->jalankan(['nama' => 'Operator', 'email' => $surel, 'peran' => 'operator_desa', 'wilayah_id' => $desa->id]);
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

    /** Usulan berstatus dikirim dari pemohon terverifikasi di desa tertentu. */
    private function usulanDikirim(string $nik, string $surel, ?DesaKelurahan $desa = null): Usulan
    {
        $u = app(DaftarPemohon::class)->jalankan([
            'nik' => $nik, 'kk' => $nik, 'nama' => 'Pemohon '.substr($nik, -2), 'email' => $surel, 'desa_kelurahan_id' => ($desa ?? $this->desa)->id, 'program' => 'guru_ngaji',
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

        return app(KirimUsulan::class)->jalankan($usulan->fresh(), $u);
    }

    private function tiga(): array
    {
        return [
            $this->usulanDikirim('3603011501900001', 'a@contoh.test'),
            $this->usulanDikirim('3603011501900002', 'b@contoh.test'),
            $this->usulanDikirim('3603011501900003', 'c@contoh.test'),
        ];
    }

    private function kuotaRow(): Kuota
    {
        return Kuota::where('desa_kelurahan_id', $this->desa->id)->firstOrFail();
    }

    // --- pemilihan kuota -------------------------------------------------------------------------

    public function test_memilih_dalam_kuota_menaikkan_penghitung_dan_mengaudit(): void
    {
        [$a] = $this->tiga();
        app(PilihUsulanDesa::class)->jalankan($a, $this->op);

        $this->assertTrue($a->fresh()->terpilih_desa);
        $this->assertSame(1, $this->kuotaRow()->terpilih);
        $this->assertTrue(AuditLog::where('aksi', 'usulan.pilih_desa')->exists());
    }

    public function test_pilihan_melebihi_kuota_ditolak(): void
    {
        [$a, $b, $c] = $this->tiga();
        $aksi = app(PilihUsulanDesa::class);
        $aksi->jalankan($a, $this->op);
        $aksi->jalankan($b, $this->op);

        $this->expectException(KuotaPenuhException::class);

        try {
            $aksi->jalankan($c, $this->op);
        } finally {
            $this->assertSame(2, $this->kuotaRow()->terpilih);
            $this->assertFalse($c->fresh()->terpilih_desa);
        }
    }

    public function test_batal_pilih_mengembalikan_kuota(): void
    {
        [$a, $b, $c] = $this->tiga();
        $pilih = app(PilihUsulanDesa::class);
        $pilih->jalankan($a, $this->op);
        $pilih->jalankan($b, $this->op);
        app(BatalPilihUsulanDesa::class)->jalankan($a, $this->op);

        $this->assertSame(1, $this->kuotaRow()->terpilih);
        $pilih->jalankan($c, $this->op);
        $this->assertSame(2, $this->kuotaRow()->terpilih);
    }

    public function test_pilih_dua_kali_dan_batal_tanpa_pilih_ditolak(): void
    {
        [$a] = $this->tiga();
        app(PilihUsulanDesa::class)->jalankan($a, $this->op);

        $this->expectException(DomainException::class);
        app(PilihUsulanDesa::class)->jalankan($a->fresh(), $this->op);
    }

    public function test_batal_pilih_usulan_yang_tidak_dipilih_ditolak(): void
    {
        [$a] = $this->tiga();

        $this->expectException(DomainException::class);
        app(BatalPilihUsulanDesa::class)->jalankan($a, $this->op);
    }

    public function test_kuota_tanpa_batas_tetap_dihitung(): void
    {
        $this->kuota($this->desa, null);
        [$a, $b, $c] = $this->tiga();
        $pilih = app(PilihUsulanDesa::class);
        foreach ([$a, $b, $c] as $u) {
            $pilih->jalankan($u, $this->op);
        }

        $this->assertSame(3, $this->kuotaRow()->terpilih);
    }

    public function test_kuota_belum_ditetapkan_menolak_pilihan(): void
    {
        [$a] = $this->tiga();
        Kuota::query()->delete();

        $this->expectExceptionMessage('belum ditetapkan');
        app(PilihUsulanDesa::class)->jalankan($a, $this->op);
    }

    public function test_usulan_dengan_hasil_blokir_tidak_dapat_dipilih(): void
    {
        [$a] = $this->tiga();
        HasilValidasi::updateOrCreate(['usulan_id' => $a->id, 'kode_aturan' => 'VAL-04'], ['tahap' => 'kirim', 'hasil' => 'diblokir', 'tindakan' => 'blokir', 'pesan' => 'KK ganda', 'dijalankan_pada' => now()]);

        $this->expectExceptionMessage('blokir');
        app(PilihUsulanDesa::class)->jalankan($a, $this->op);
    }

    public function test_di_luar_jadwal_verifikasi_desa_ditolak(): void
    {
        [$a] = $this->tiga();
        $this->jadwal('verifikasi_desa', false);

        $this->expectExceptionMessage('tidak dibuka');
        app(PilihUsulanDesa::class)->jalankan($a, $this->op);
    }

    public function test_operator_desa_lain_dan_peran_lain_ditolak_oleh_action(): void
    {
        [$a] = $this->tiga();

        try {
            app(PilihUsulanDesa::class)->jalankan($a, $this->operator($this->desaLain, 'lain@contoh.test'));
            $this->fail('harus ditolak');
        } catch (AuthorizationException) {
            $this->assertSame(0, $this->kuotaRow()->terpilih);
        }

        $admin = app(BuatAkunPetugas::class)->jalankan(['nama' => 'Adm', 'email' => 'adm@contoh.test', 'peran' => 'admin_kesra']);
        $this->expectException(AuthorizationException::class);
        app(PilihUsulanDesa::class)->jalankan($a, $admin);
    }

    // --- surat pengantar & ajuan -------------------------------------------------------------------

    private function siapAjukan(): array
    {
        [$a, $b, $c] = $this->tiga();
        app(PilihUsulanDesa::class)->jalankan($a, $this->op);
        app(PilihUsulanDesa::class)->jalankan($b, $this->op);

        return [$a, $b, $c];
    }

    public function test_surat_dibuat_dari_daftar_terpilih_lewat_gotenberg(): void
    {
        $this->siapAjukan();
        $surat = app(BuatSuratPengantar::class)->jalankan($this->op, $this->tahun, ProgramInsentif::GuruNgaji);

        Storage::disk('private')->assertExists($surat->path_draf);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/forms/chromium/convert/html') && str_contains((string) $r->body(), 'Pemohon 01') && str_contains((string) $r->body(), 'Pemohon 02') && ! str_contains((string) $r->body(), 'Pemohon 03'));
        Http::assertSent(fn ($r) => str_contains((string) $r->body(), '360301******0001') && ! str_contains((string) $r->body(), '3603011501900001'));
    }

    public function test_surat_tanpa_usulan_terpilih_ditolak(): void
    {
        $this->tiga();
        $this->expectExceptionMessage('minimal satu');
        app(BuatSuratPengantar::class)->jalankan($this->op, $this->tahun, ProgramInsentif::GuruNgaji);
    }

    public function test_gotenberg_gagal_atau_belum_dikonfigurasi_ditolak(): void
    {
        $this->siapAjukan();
        $this->statusPdf = 500;

        try {
            app(BuatSuratPengantar::class)->jalankan($this->op, $this->tahun, ProgramInsentif::GuruNgaji);
            $this->fail('harus gagal');
        } catch (DomainException $e) {
            $this->assertStringContainsString('gagal', $e->getMessage());
        }

        config(['simbintal.gotenberg_url' => null]);
        $this->expectExceptionMessage('GOTENBERG_URL');
        app(BuatSuratPengantar::class)->jalankan($this->op, $this->tahun, ProgramInsentif::GuruNgaji);
    }

    public function test_unggah_ttd_harus_pdf_sah_dan_untuk_draf_terbaru(): void
    {
        [$a, , $c] = $this->siapAjukan();
        $buat = app(BuatSuratPengantar::class);
        $unggah = app(UnggahSuratPengantar::class);

        try {
            $unggah->jalankan($this->op, $this->tahun, ProgramInsentif::GuruNgaji, self::PDF);
            $this->fail('belum ada draf');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Buat dan cetak', $e->getMessage());
        }

        $buat->jalankan($this->op, $this->tahun, ProgramInsentif::GuruNgaji);

        foreach (['bukan pdf', str_repeat('a', 10), $this->jpeg()] as $palsu) {
            try {
                $unggah->jalankan($this->op, $this->tahun, ProgramInsentif::GuruNgaji, $palsu);
                $this->fail('harus ditolak');
            } catch (DomainException) {
                $this->assertTrue(true);
            }
        }

        try {
            $unggah->jalankan($this->op, $this->tahun, ProgramInsentif::GuruNgaji, self::PDF.str_repeat('a', 5 * 1024 * 1024));
            $this->fail('terlalu besar');
        } catch (DomainException $e) {
            $this->assertStringContainsString('5 MB', $e->getMessage());
        }

        // daftar berubah setelah draf dibuat -> draf usang
        app(BatalPilihUsulanDesa::class)->jalankan($a, $this->op);
        app(PilihUsulanDesa::class)->jalankan($c, $this->op);
        $this->expectExceptionMessage('berubah');
        $unggah->jalankan($this->op, $this->tahun, ProgramInsentif::GuruNgaji, self::PDF);
    }

    public function test_ajukan_membutuhkan_ttd_yang_sesuai_lalu_mengubah_status_dan_mengunci(): void
    {
        [$a, $b, $c] = $this->siapAjukan();
        $ajukan = app(AjukanUsulanDesa::class);

        try {
            $ajukan->jalankan($this->op, $this->tahun, ProgramInsentif::GuruNgaji);
            $this->fail('belum ada surat');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Unggah surat', $e->getMessage());
        }

        app(BuatSuratPengantar::class)->jalankan($this->op, $this->tahun, ProgramInsentif::GuruNgaji);
        app(UnggahSuratPengantar::class)->jalankan($this->op, $this->tahun, ProgramInsentif::GuruNgaji, self::PDF);

        $this->assertSame(2, $ajukan->jalankan($this->op, $this->tahun, ProgramInsentif::GuruNgaji));
        $this->assertSame(StatusUsulan::DiajukanDesa, $a->fresh()->status);
        $this->assertSame(StatusUsulan::DiajukanDesa, $b->fresh()->status);
        $this->assertSame(StatusUsulan::Dikirim, $c->fresh()->status);

        try {
            $ajukan->jalankan($this->op, $this->tahun, ProgramInsentif::GuruNgaji);
            $this->fail('dua kali');
        } catch (DomainException $e) {
            $this->assertStringContainsString('sudah diajukan', $e->getMessage());
        }

        $this->expectExceptionMessage('sudah diajukan');
        app(PilihUsulanDesa::class)->jalankan($c, $this->op);
    }

    public function test_ajukan_ditolak_bila_daftar_berubah_setelah_ttd(): void
    {
        [$a, , $c] = $this->siapAjukan();
        app(BuatSuratPengantar::class)->jalankan($this->op, $this->tahun, ProgramInsentif::GuruNgaji);
        app(UnggahSuratPengantar::class)->jalankan($this->op, $this->tahun, ProgramInsentif::GuruNgaji, self::PDF);
        app(BatalPilihUsulanDesa::class)->jalankan($a, $this->op);
        app(PilihUsulanDesa::class)->jalankan($c, $this->op);

        $this->expectExceptionMessage('berubah');
        app(AjukanUsulanDesa::class)->jalankan($this->op, $this->tahun, ProgramInsentif::GuruNgaji);
    }

    // --- penutupan ---------------------------------------------------------------------------------

    public function test_tutup_pemilihan_oleh_operator_hanya_memindahkan_yang_tidak_terpilih(): void
    {
        [$a, $b, $c] = $this->siapAjukan();

        $this->assertSame(1, app(TutupPemilihanDesa::class)->jalankan($this->desa->id, $this->tahun->id, ProgramInsentif::GuruNgaji, $this->op));
        $this->assertSame(StatusUsulan::TidakDiajukan, $c->fresh()->status);
        $this->assertSame(StatusUsulan::Dikirim, $a->fresh()->status);
        $this->assertSame(StatusUsulan::Dikirim, $b->fresh()->status);
    }

    public function test_sistem_menutup_hanya_setelah_batas_akhir_dan_hanya_desa_yang_bersangkutan(): void
    {
        [, , $c] = $this->siapAjukan();
        $lain = $this->usulanDikirim('3603011501900009', 'z@contoh.test', $this->desaLain);

        try {
            app(TutupPemilihanDesa::class)->jalankan($this->desa->id, $this->tahun->id, ProgramInsentif::GuruNgaji, null);
            $this->fail('belum lewat');
        } catch (DomainException) {
            $this->assertSame(StatusUsulan::Dikirim, $c->fresh()->status);
        }

        $this->jadwal('verifikasi_desa', false);
        $this->artisan('usulan:tutup-pemilihan-desa')->assertSuccessful();

        $this->assertSame(StatusUsulan::TidakDiajukan, $c->fresh()->status);
        $this->assertSame(StatusUsulan::TidakDiajukan, $lain->fresh()->status);
        $this->assertSame(2, Usulan::withoutGlobalScopes()->where('status', 'dikirim')->count(), 'terpilih tetap dikirim');
    }

    public function test_desa_mengembalikan_usulan_ke_pemohon_dengan_catatan_dan_melepas_kuota(): void
    {
        [$a] = $this->tiga();
        app(PilihUsulanDesa::class)->jalankan($a, $this->op);
        $this->assertSame(1, $this->kuotaRow()->terpilih);

        $this->actingAs($this->op)->get("/app/verifikasi-desa/{$a->ulid}")->assertOk()->assertSee('Kembalikan ke pemohon');
        $this->actingAs($this->op)->post("/app/verifikasi-desa/{$a->ulid}/kembalikan", ['catatan' => 'abc'])->assertSessionHas('galat');
        $this->actingAs($this->op)->post("/app/verifikasi-desa/{$a->ulid}/kembalikan", ['catatan' => 'Foto KTP-el buram, unggah ulang.'])->assertSessionHas('status');

        $a->refresh();
        $this->assertSame(StatusUsulan::PerluRevisi, $a->status);
        $this->assertFalse($a->terpilih_desa);
        $this->assertSame(0, $this->kuotaRow()->terpilih);
        $this->assertSame('Foto KTP-el buram, unggah ulang.', $a->riwayat()->latest('id')->value('catatan'));

        app(AjukanUlangRevisi::class)->jalankan($a, $a->pengguna);
        $this->assertSame(StatusUsulan::Dikirim, $a->fresh()->status, 'kembali ke antrean desa');
    }

    public function test_desa_tidak_dapat_mengembalikan_setelah_diajukan_atau_di_luar_jadwal_atau_desa_lain(): void
    {
        $lain = $this->usulanDikirim('3603011501900009', 'z@contoh.test', $this->desaLain);
        try {
            app(KembalikanUsulanDesa::class)->jalankan($lain, $this->op, 'Data tidak sesuai');
            $this->fail('desa lain');
        } catch (AuthorizationException) {
            $this->assertSame(StatusUsulan::Dikirim, $lain->fresh()->status);
        }

        [$a] = $this->tiga();
        $this->jadwal('verifikasi_desa', false);

        try {
            app(KembalikanUsulanDesa::class)->jalankan($a, $this->op, 'Data tidak sesuai');
            $this->fail('di luar jadwal');
        } catch (DomainException) {
            $this->assertSame(StatusUsulan::Dikirim, $a->fresh()->status);
        }
    }

    public function test_revisi_desa_yang_tidak_diajukan_ulang_ditutup_bersama_pemilihan(): void
    {
        [$a] = $this->tiga();
        app(KembalikanUsulanDesa::class)->jalankan($a, $this->op, 'Lengkapi surat keterangan');

        $this->jadwal('verifikasi_desa', false);
        $this->artisan('usulan:tutup-pemilihan-desa')->assertSuccessful();

        $this->assertSame(StatusUsulan::TidakDiajukan, $a->fresh()->status);
        $this->assertNull($a->fresh()->kembali_ke_jenjang);
    }

    // --- antarmuka web -----------------------------------------------------------------------------

    public function test_daftar_hanya_memuat_usulan_desa_sendiri_dan_menampilkan_kuota(): void
    {
        $this->tiga();
        $this->usulanDikirim('3603011501900009', 'z@contoh.test', $this->desaLain);

        $this->actingAs($this->op)->get('/app/verifikasi-desa')->assertOk()
            ->assertSee('Pemohon 01')->assertSee('Pemohon 03')->assertDontSee('Pemohon 09')
            ->assertSee('0 / 2');
    }

    public function test_beranda_operator_meringkas_usulan_hanya_di_desanya(): void
    {
        $this->usulanDikirim('3603011501900001', 'x@contoh.test');
        $this->usulanDikirim('3603011501900003', 'y@contoh.test');
        $this->usulanDikirim('3603011501900009', 'z@contoh.test', $this->desaLain);

        $this->actingAs($this->op)->get('/app')->assertOk()
            ->assertSeeInOrder(['Total usulan', 'tabular-nums">2</p>', 'Dalam proses', 'tabular-nums">2</p>', 'Disetujui', 'tabular-nums">0</p>'], false)
            ->assertSee('aria-current="page"', false);
    }

    public function test_detail_menampilkan_nik_penuh_mengaudit_dan_menyembunyikan_usulan_desa_lain(): void
    {
        [$a] = $this->tiga();
        $lain = $this->usulanDikirim('3603011501900009', 'z@contoh.test', $this->desaLain);

        $this->actingAs($this->op)->get("/app/verifikasi-desa/{$a->ulid}")->assertOk()->assertSee('3603011501900001')
            ->assertSee('Nomor KK')->assertSee('**** 0001')
            ->assertSee('Tempat mengajar')->assertDontSee('tempat mengajar');
        $audit = AuditLog::where('aksi', 'usulan.lihat_nik')->firstOrFail();
        $this->assertStringNotContainsString('3603011501900001', json_encode($audit->getAttributes()));

        $this->actingAs($this->op)->get("/app/verifikasi-desa/{$lain->ulid}")->assertNotFound();
        $this->actingAs($this->op)->post("/app/verifikasi-desa/{$lain->ulid}/pilih")->assertNotFound();
    }

    public function test_pilih_dan_batal_lewat_web_dan_kuota_penuh_menampilkan_galat(): void
    {
        [$a, $b, $c] = $this->tiga();
        $this->actingAs($this->op)->post("/app/verifikasi-desa/{$a->ulid}/pilih")->assertSessionHas('status');
        $this->actingAs($this->op)->post("/app/verifikasi-desa/{$b->ulid}/pilih")->assertSessionHas('status');
        $this->actingAs($this->op)->post("/app/verifikasi-desa/{$c->ulid}/pilih")->assertSessionHas('galat');
        $this->assertSame(2, $this->kuotaRow()->terpilih);

        $this->actingAs($this->op)->post("/app/verifikasi-desa/{$a->ulid}/batal")->assertSessionHas('status');
        $this->assertSame(1, $this->kuotaRow()->terpilih);
    }

    public function test_alur_surat_lewat_web_dan_berkas_hanya_lewat_tautan_bertanda_tangan(): void
    {
        $this->siapAjukan();
        $this->actingAs($this->op)->post('/app/verifikasi-desa/surat/guru_ngaji/buat')->assertSessionHas('status');
        $this->actingAs($this->op)->post('/app/verifikasi-desa/surat/guru_ngaji/unggah', ['surat' => UploadedFile::fake()->createWithContent('t.pdf', self::PDF)])->assertSessionHas('status');
        $this->actingAs($this->op)->get('/app/verifikasi-desa/surat/guru_ngaji')->assertOk()->assertSee('sesuai daftar saat ini');

        $url = URL::temporarySignedRoute('berkas.surat', now()->addMinutes(5), ['tahun' => $this->tahun->id, 'program' => 'guru_ngaji', 'jenis' => 'ttd']);
        $this->actingAs($this->op)->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertTrue(AuditLog::where('aksi', 'surat_pengantar.unduh')->where('user_id', $this->op->id)->exists());
        $this->actingAs($this->op)->get("/berkas/surat/{$this->tahun->id}/guru_ngaji/ttd")->assertForbidden();
        $this->actingAs($this->operator($this->desaLain, 'lain@contoh.test'))->get($url)->assertNotFound();

        $this->actingAs($this->op)->post('/app/verifikasi-desa/surat/guru_ngaji/ajukan')->assertSessionHas('status');
        $this->assertSame(2, Usulan::withoutGlobalScopes()->where('status', 'diajukan_desa')->count());
    }

    public function test_pemohon_dan_admin_tidak_mengakses_verifikasi_desa(): void
    {
        [$a] = $this->tiga();
        $pemohon = User::findOrFail($a->user_id);
        $this->actingAs($pemohon)->get('/app/verifikasi-desa')->assertForbidden();

        $admin = app(BuatAkunPetugas::class)->jalankan(['nama' => 'Adm', 'email' => 'adm@contoh.test', 'peran' => 'admin_kesra']);
        $admin->forceFill(['status' => StatusAkun::Aktif])->save();
        $this->assertContains($this->actingAs($admin)->get('/app/verifikasi-desa')->getStatusCode(), [302, 403]);
    }
}
