<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Akun\Actions\BuatAkunPetugas;
use App\Modules\Akun\Actions\DaftarPemohon;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Nominatif\Actions\BukaKunciNominatif;
use App\Modules\Nominatif\Actions\KunciDaftarNominatif;
use App\Modules\Sk\Actions\BuatDrafSk;
use App\Modules\Sk\Actions\UnggahSkBertandatangan;
use App\Modules\Sk\Actions\UnggahTemplatSk;
use App\Modules\Sk\Enums\JenisSk;
use App\Modules\Sk\Jobs\GenerateDrafSk;
use App\Modules\Sk\Models\DrafSk;
use App\Modules\Sk\Models\TemplatSk;
use App\Modules\Sk\Support\GeneratorSk;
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
use DomainException;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;

/** E11: draf SK, templat, SK bertanda tangan (US-11.1 sampai US-11.5, VKB-05). */
class SkTest extends TestCase
{
    use RefreshDatabase;

    private const PDF = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF";

    private int $statusPdf = 200;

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
        Http::fake(['gotenberg:3000/*' => fn () => Http::response($this->statusPdf === 200 ? self::PDF : 'galat', $this->statusPdf)]);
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

    private function draf(string $nomor = '100/Kep.1/2027'): DrafSk
    {
        $d = app(BuatDrafSk::class)->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji, $nomor);
        (new GenerateDrafSk($d->id))->handle(app(GeneratorSk::class));

        return $d->fresh();
    }

    public function test_draf_dibuat_dengan_tiga_format_dan_nik_tersamar(): void
    {
        $this->terkunci();
        $d = $this->draf();

        $this->assertSame('selesai', $d->status);
        $this->assertSame(JenisSk::KeputusanSekda, $d->jenis_sk);
        foreach ([$d->path_docx, $d->path_xlsx, $d->path_pdf] as $p) {
            Storage::disk('private')->assertExists($p);
        }
        $xlsx = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($xlsx, Storage::disk('private')->get($d->path_xlsx));
        $nilai = json_encode(IOFactory::load($xlsx)->getActiveSheet()->toArray());
        @unlink($xlsx);
        $this->assertStringContainsString('360301', $nilai);
        $this->assertStringNotContainsString('3603011501900001', $nilai);
        $this->assertStringContainsString('300.000', $nilai);
        $this->assertStringContainsString('100\\/Kep.1\\/2027', $nilai);
    }

    public function test_draf_butuh_nominatif_terkunci_dan_admin(): void
    {
        NominalInsentif::updateOrCreate(['tahun_anggaran_id' => $this->tahun->id, 'program' => 'guru_ngaji'], ['nominal' => 300000]);

        try {
            app(BuatDrafSk::class)->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji, 'X/1');
            $this->fail('belum terkunci');
        } catch (DomainException $e) {
            $this->assertStringContainsString('dikunci', $e->getMessage());
        }

        $this->terkunci();
        foreach ([$this->mui, $this->kasi] as $pelaku) {
            try {
                app(BuatDrafSk::class)->jalankan($pelaku, $this->tahun, ProgramInsentif::GuruNgaji, 'X/1');
                $this->fail('harus ditolak');
            } catch (AuthorizationException) {
                $this->assertSame(0, DrafSk::count());
            }
        }

        $this->expectExceptionMessage('Nomor SK');
        app(BuatDrafSk::class)->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji, '  ');
    }

    public function test_kunci_dan_draf_ditolak_bila_nominal_belum_ditetapkan(): void
    {
        $this->sampaiMui();
        $this->massal();

        try {
            app(KunciDaftarNominatif::class)->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji);
            $this->fail('nominal belum ditetapkan');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Nominal insentif', $e->getMessage());
            $this->assertSame(2, Usulan::withoutGlobalScopes()->where('status', StatusUsulan::DisetujuiMuiKabupaten->value)->count());
        }

        NominalInsentif::create(['tahun_anggaran_id' => $this->tahun->id, 'program' => 'guru_ngaji', 'nominal' => 300000]);
        app(KunciDaftarNominatif::class)->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji);
        $d = app(BuatDrafSk::class)->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji, 'A/1');
        NominalInsentif::query()->delete();

        (new GenerateDrafSk($d->id))->handle(app(GeneratorSk::class));
        $this->assertSame('gagal', $d->fresh()->status);
        $this->assertStringContainsString('Nominal insentif', (string) $d->fresh()->pesan_galat);

        $this->expectExceptionMessage('Nominal insentif');
        app(BuatDrafSk::class)->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji, 'B/2');
    }

    public function test_versi_naik_dan_versi_lama_tetap_ada(): void
    {
        $this->terkunci();
        $a = $this->draf('A/1');
        $b = $this->draf('B/2');

        $this->assertSame([1, 2], [$a->versi, $b->versi]);
        Storage::disk('private')->assertExists($a->path_pdf);
        Storage::disk('private')->assertExists($b->path_pdf);
        $this->assertNotSame($a->path_pdf, $b->path_pdf);
    }

    public function test_kegagalan_pdf_menandai_draf_gagal(): void
    {
        $this->terkunci();
        $this->statusPdf = 500;
        $d = $this->draf();

        $this->assertSame('gagal', $d->status);
        $this->assertStringContainsString('PDF', (string) $d->pesan_galat);
    }

    public function test_kegagalan_layanan_pdf_dicoba_ulang_sampai_tiga_kali(): void
    {
        $this->terkunci();
        $this->statusPdf = 500;
        $d = app(BuatDrafSk::class)->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji, 'A/1');

        $job = (new GenerateDrafSk($d->id))->withFakeQueueInteractions();
        $job->handle(app(GeneratorSk::class));
        $job->assertReleased(60);
        $this->assertSame('menunggu', $d->fresh()->status);

        $job = (new GenerateDrafSk($d->id))->withFakeQueueInteractions();
        $job->job->attempts = 3;
        $job->handle(app(GeneratorSk::class));
        $job->assertNotReleased();
        $this->assertSame('gagal', $d->fresh()->status);
        $this->assertSame(3, $job->tries);
    }

    public function test_templat_docx_berversi_dan_dipakai(): void
    {
        $this->terkunci();
        $w = new PhpWord;
        $sec = $w->addSection();
        $sec->addText('SK ${nomor_sk} tahun ${tahun}');
        $t = $sec->addTable();
        $t->addRow();
        foreach (['no', 'nama', 'nik'] as $k) {
            $t->addCell(2000)->addText('${'.$k.'}');
        }
        $tmp = tempnam(sys_get_temp_dir(), 'w');
        \PhpOffice\PhpWord\IOFactory::createWriter($w, 'Word2007')->save($tmp);
        $isi = (string) file_get_contents($tmp);
        @unlink($tmp);

        $aksi = app(UnggahTemplatSk::class);
        $aksi->jalankan($this->admin, JenisSk::KeputusanSekda, 'docx', $isi);
        $t2 = $aksi->jalankan($this->admin, JenisSk::KeputusanSekda, 'docx', $isi);

        $this->assertSame(2, $t2->versi);
        $this->assertSame(1, TemplatSk::where('aktif', true)->count());

        $d = $this->draf('Z/9');
        $zip = new \ZipArchive;
        $tmp = tempnam(sys_get_temp_dir(), 'd');
        file_put_contents($tmp, Storage::disk('private')->get($d->path_docx));
        $zip->open($tmp);
        $xml = $zip->getFromName('word/document.xml');
        @unlink($tmp);
        $this->assertStringContainsString('Z/9', $xml);
        $this->assertStringContainsString('360301', $xml);
        $this->assertStringNotContainsString('${', $xml);
    }

    public function test_templat_tidak_valid_ditolak(): void
    {
        foreach ([['docx', 'bukan zip'], ['docx', "PK\x03\x04rusak"], ['pdf', 'x']] as [$f, $isi]) {
            try {
                app(UnggahTemplatSk::class)->jalankan($this->admin, JenisSk::KeputusanSekda, $f, $isi);
                $this->fail('harus ditolak');
            } catch (DomainException) {
                $this->assertSame(0, TemplatSk::count());
            }
        }

        $this->expectException(AuthorizationException::class);
        app(UnggahTemplatSk::class)->jalankan($this->mui, JenisSk::KeputusanSekda, 'docx', 'x');
    }

    public function test_sk_bertanda_tangan_menetapkan_usulan(): void
    {
        $this->terkunci();
        $d = $this->draf();

        foreach (['bukan pdf', str_repeat('a', 11 * 1024 * 1024)] as $isi) {
            try {
                app(UnggahSkBertandatangan::class)->jalankan($this->admin, $d, $isi);
                $this->fail('harus ditolak');
            } catch (DomainException) {
                $this->assertNull($d->fresh()->path_sk_ttd);
            }
        }

        $this->assertSame(2, app(UnggahSkBertandatangan::class)->jalankan($this->admin, $d, self::PDF));
        $this->assertSame(2, Usulan::withoutGlobalScopes()->where('status', 'sk_ditetapkan')->count());
        Storage::disk('private')->assertExists($d->fresh()->path_sk_ttd);

        $this->expectExceptionMessage('sudah diunggah');
        app(UnggahSkBertandatangan::class)->jalankan($this->admin, $d->fresh(), self::PDF);
    }

    public function test_buka_kunci_menandai_draf_usang_dan_menolak_unggah(): void
    {
        $this->terkunci();
        $d = $this->draf();
        app(BukaKunciNominatif::class)->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji, 'Koreksi');

        $this->assertTrue($d->fresh()->usang);
        $this->expectExceptionMessage('usang');
        app(UnggahSkBertandatangan::class)->jalankan($this->admin, $d->fresh(), self::PDF);
    }

    public function test_hanya_draf_terbaru_dapat_ditetapkan_dan_peran_ditegakkan(): void
    {
        $this->terkunci();
        $a = $this->draf('A/1');
        $this->draf('B/2');

        try {
            app(UnggahSkBertandatangan::class)->jalankan($this->mui, $a, self::PDF);
            $this->fail('peran');
        } catch (AuthorizationException) {
        }

        $this->expectExceptionMessage('lebih baru');
        app(UnggahSkBertandatangan::class)->jalankan($this->admin, $a, self::PDF);
    }

    public function test_unduh_berkas_perlu_url_bertanda_tangan_dan_admin(): void
    {
        $this->terkunci();
        $d = $this->draf();
        $url = URL::temporarySignedRoute('berkas.sk', now()->addMinutes(5), ['draf' => $d->id, 'jenis' => 'pdf']);

        $this->actingAs($this->admin)->get("/berkas/sk/{$d->id}/pdf")->assertForbidden();
        $this->actingAs($this->mui)->get($url)->assertForbidden();
        $r = $this->actingAs($this->admin)->get($url)->assertOk();
        $this->assertStringContainsString('no-store', (string) $r->headers->get('Cache-Control'));
        $this->assertSame('nosniff', $r->headers->get('X-Content-Type-Options'));
        $this->actingAs($this->admin)->get(URL::temporarySignedRoute('berkas.sk', now()->addMinutes(5), ['draf' => $d->id, 'jenis' => 'ttd']))->assertNotFound();
    }

    public function test_halaman_sk_tampil_untuk_admin_saja(): void
    {
        $this->terkunci();
        $this->draf();

        $this->actingAs($this->admin)->get('/app/sk/guru_ngaji')->assertOk()->assertSee('Keputusan Sekretaris Daerah')->assertSee('Versi 1');
        $this->actingAs($this->mui)->get('/app/sk/guru_ngaji')->assertForbidden();
        $this->actingAs($this->admin)->post('/app/sk/guru_ngaji/draf', ['nomor_sk' => 'N/1'])->assertRedirect();
        $this->assertSame(2, DrafSk::count());
    }
}
