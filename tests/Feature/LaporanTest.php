<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Akun\Actions\BuatAkunPetugas;
use App\Modules\Akun\Actions\DaftarPemohon;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Laporan\Actions\MintaEksporLaporan;
use App\Modules\Laporan\Jobs\BuatEksporLaporan;
use App\Modules\Laporan\Models\EksporLaporan;
use App\Modules\Laporan\Support\PenulisEkspor;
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
use App\Modules\Wilayah\Models\TahunAnggaran;
use Database\Seeders\PermissionSeeder;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/** E12: rekap laporan, dasbor pimpinan, ekspor (US-12.3, US-12.4). */
class LaporanTest extends TestCase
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

    private function pimpinan(): User
    {
        return $this->petugas('pimpinan', 'pimpinan@contoh.test');
    }

    private function ekspor(string $format = 'csv', ?ProgramInsentif $program = null): EksporLaporan
    {
        return app(MintaEksporLaporan::class)->jalankan($this->admin, $this->tahun, $program, $format);
    }

    public function test_rekap_dihitung_per_status_program_dan_kecamatan(): void
    {
        $this->usulan('3603011501900001', 'a@contoh.test');
        $this->usulan('3603011501900002', 'b@contoh.test');

        $r = $this->actingAs($this->admin)->get('/app/laporan')->assertOk();
        $r->assertSee('Total usulan: 2')->assertSee('Direkomendasikan kecamatan')->assertSee('Balaraja')->assertSee('Guru Ngaji');
    }

    public function test_rekap_dibatasi_wilayah_petugas(): void
    {
        $this->usulan('3603011501900001', 'a@contoh.test');
        $lain = Kecamatan::create(['kode_kemendagri' => '360302', 'nama' => 'Jambe']);
        $kasiLain = $this->petugas('kasi_kecamatan', 'kasi2@contoh.test', $lain->id);

        $this->actingAs($kasiLain)->get('/app/laporan')->assertOk()->assertSee('Total usulan: 0')->assertDontSee('Balaraja');
        $this->actingAs($this->kasi)->get('/app/laporan')->assertSee('Total usulan: 1');
    }

    public function test_filter_program_pada_rekap(): void
    {
        $this->usulan('3603011501900001', 'a@contoh.test');

        $this->actingAs($this->admin)->get('/app/laporan?program=pemulasaran_jenazah')->assertSee('Total usulan: 0');
        $this->actingAs($this->admin)->get('/app/laporan?program=guru_ngaji')->assertSee('Total usulan: 1');
    }

    public function test_laporan_dan_dasbor_dapat_membuka_tahun_anggaran_lama(): void
    {
        $this->usulan('3603011501900001', 'a@contoh.test');
        $lama = $this->tahun;
        $lama->update(['aktif' => false]);
        TahunAnggaran::create(['tahun' => 2028, 'aktif' => true]);

        $this->actingAs($this->admin)->get('/app/laporan')->assertOk()->assertSee('Total usulan: 0');
        $this->actingAs($this->admin)->get("/app/laporan?tahun_anggaran={$lama->id}")->assertOk()
            ->assertSee('Total usulan: 1')->assertSee('Tahun anggaran '.$lama->tahun);
        $this->actingAs($this->pimpinan())->get("/app/dasbor?tahun_anggaran={$lama->id}")->assertOk()->assertSee('Balaraja');

        $this->actingAs($this->admin)->post('/app/laporan/ekspor', ['format' => 'csv', 'tahun_anggaran' => $lama->id])->assertRedirect();
        $this->assertSame($lama->id, EksporLaporan::latest('id')->firstOrFail()->tahun_anggaran_id);
    }

    public function test_dasbor_hanya_untuk_pimpinan(): void
    {
        $this->usulan('3603011501900001', 'a@contoh.test');

        $this->actingAs($this->pimpinan())->get('/app/dasbor')->assertOk()->assertSee('Dasbor pimpinan')->assertSee('Balaraja');
        foreach ([$this->kasi, $this->admin, $this->mui] as $u) {
            $this->actingAs($u)->get('/app/dasbor')->assertForbidden();
        }
    }

    public function test_pimpinan_melihat_laporan_tetapi_tanpa_ekspor(): void
    {
        $p = $this->pimpinan();
        $this->actingAs($p)->get('/app/laporan')->assertOk()->assertDontSee('Buat ekspor');
        $this->actingAs($p)->post('/app/laporan/ekspor', ['format' => 'csv'])->assertForbidden();
        $this->assertSame(0, EksporLaporan::count());
    }

    public function test_ekspor_csv_berisi_data_tersamar_saja(): void
    {
        $this->usulan('3603011501900001', 'a@contoh.test');
        $e = $this->ekspor('csv');

        $this->assertSame('selesai', $e->status);
        $this->assertSame(1, $e->jumlah);
        $isi = Storage::disk('private')->get($e->path);
        $this->assertStringContainsString('360301******0001', $isi);
        $this->assertStringContainsString('Pemohon 01', $isi);
        $this->assertStringNotContainsString('3603011501900001', $isi);
        $this->assertStringNotContainsString('1234567890', $isi);
        $this->assertStringContainsString('Direkomendasikan kecamatan', $isi);
    }

    public function test_ekspor_xlsx_dapat_dibaca_dan_tersamar(): void
    {
        $this->usulan('3603011501900001', 'a@contoh.test');
        $this->usulan('3603011501900002', 'b@contoh.test');
        $e = $this->ekspor('xlsx', ProgramInsentif::GuruNgaji);
        $tmp = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($tmp, Storage::disk('private')->get($e->path));
        $baris = IOFactory::load($tmp)->getActiveSheet()->toArray();
        @unlink($tmp);

        $this->assertSame(PenulisEkspor::KOLOM, $baris[0]);
        $this->assertCount(3, $baris);
        $this->assertSame('360301******0001', $baris[1][6]);
        $this->assertSame('2027', $baris[1][1]);
    }

    public function test_ekspor_tanpa_data_program_lain_kosong(): void
    {
        $this->usulan('3603011501900001', 'a@contoh.test');

        $this->assertSame(0, $this->ekspor('csv', ProgramInsentif::PemulasaranJenazah)->jumlah);
    }

    public function test_ekspor_besar_masuk_antrean_lalu_selesai(): void
    {
        $this->usulan('3603011501900001', 'a@contoh.test');
        $this->usulan('3603011501900002', 'b@contoh.test');
        config(['simbintal.ekspor_ambang_antrean' => 1]);
        Queue::fake();
        $e = $this->ekspor('csv');

        $this->assertSame('menunggu', $e->status);
        Queue::assertPushed(BuatEksporLaporan::class);
        (new BuatEksporLaporan($e->id))->handle(app(PenulisEkspor::class));
        $this->assertSame('selesai', $e->fresh()->status);
        $this->assertSame(2, $e->fresh()->jumlah);
    }

    public function test_ambang_antrean_tepat_tidak_diantrekan(): void
    {
        $this->usulan('3603011501900001', 'a@contoh.test');
        config(['simbintal.ekspor_ambang_antrean' => 1]);
        Queue::fake();

        $this->assertSame('selesai', $this->ekspor('csv')->status);
        Queue::assertNothingPushed();
    }

    public function test_ekspor_peran_dan_format_ditegakkan(): void
    {
        foreach ([$this->kasi, $this->mui, $this->camat] as $u) {
            try {
                app(MintaEksporLaporan::class)->jalankan($u, $this->tahun, null, 'csv');
                $this->fail('harus ditolak');
            } catch (AuthorizationException) {
                $this->assertSame(0, EksporLaporan::count());
            }
        }

        $this->expectExceptionMessage('XLSX atau CSV');
        $this->ekspor('pdf');
    }

    public function test_ekspor_dicatat_di_audit(): void
    {
        $this->ekspor('csv');

        $this->assertTrue(AuditLog::where('aksi', 'laporan.ekspor')->exists());
    }

    public function test_unduh_hanya_pemilik_dengan_url_bertanda_tangan(): void
    {
        $this->usulan('3603011501900001', 'a@contoh.test');
        $e = $this->ekspor('csv');
        $url = URL::temporarySignedRoute('berkas.ekspor', now()->addMinutes(5), ['ekspor' => $e->id]);
        $admin2 = $this->petugas('admin_kesra', 'admin2@contoh.test');

        $this->actingAs($this->admin)->get("/berkas/ekspor/{$e->id}")->assertForbidden();
        $this->actingAs($admin2)->get($url)->assertNotFound();
        $r = $this->actingAs($this->admin)->get($url)->assertOk();
        $this->assertStringContainsString('no-store', (string) $r->headers->get('Cache-Control'));
        $this->assertSame('nosniff', $r->headers->get('X-Content-Type-Options'));
    }

    public function test_rumus_berbahaya_dinetralkan(): void
    {
        foreach (['=1+1', '+1', '-1', '@SUM(A1)'] as $v) {
            $this->assertSame("'".$v, PenulisEkspor::aman($v));
        }
        $this->assertSame('Budi', PenulisEkspor::aman('Budi'));
        $this->assertSame('', PenulisEkspor::aman(''));
    }

    public function test_laporan_butuh_login(): void
    {
        $this->get('/app/laporan')->assertRedirect();
        $this->get('/app/dasbor')->assertRedirect();
    }
}
