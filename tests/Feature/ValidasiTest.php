<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Akun\Actions\DaftarPemohon;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Usulan\Actions\KirimUsulan;
use App\Modules\Usulan\Actions\SetujuiPernyataan;
use App\Modules\Usulan\Actions\SiapkanDrafUsulan;
use App\Modules\Usulan\Actions\UnggahBerkasUsulan;
use App\Modules\Usulan\Enums\JenisBerkas;
use App\Modules\Usulan\Enums\JenisPernyataan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Validasi\Enums\StatusHasil;
use App\Modules\Validasi\Enums\TahapValidasi;
use App\Modules\Validasi\Jobs\ValidasiMassal;
use App\Modules\Validasi\Models\HasilValidasi;
use App\Modules\Validasi\Support\MesinValidasi;
use App\Modules\Wilayah\Actions\AturParameterAturan;
use App\Modules\Wilayah\Actions\SalinParameterBawaan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TahapJadwal;
use App\Modules\Wilayah\Enums\TindakanAturan;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Jadwal;
use App\Modules\Wilayah\Models\Kecamatan;
use App\Modules\Wilayah\Models\Kuota;
use App\Modules\Wilayah\Models\ParameterAturan;
use App\Modules\Wilayah\Models\TahunAnggaran;
use Database\Seeders\PermissionSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** E7: mesin validasi regulasi (US-7.1 sampai US-7.3, VAL-01..09, PRD 9). */
class ValidasiTest extends TestCase
{
    use RefreshDatabase;

    private DesaKelurahan $desa;

    private TahunAnggaran $tahun;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
        Notification::fake();
        $this->seed(PermissionSeeder::class);
        $kec = Kecamatan::create(['kode_kemendagri' => '360301', 'nama' => 'Balaraja']);
        $this->desa = DesaKelurahan::create(['kecamatan_id' => $kec->id, 'kode_kemendagri' => '3603012003', 'nama' => 'Cangkudu', 'jenis' => 'desa']);
        $this->tahun = TahunAnggaran::create(['tahun' => 2027, 'aktif' => true]);

        foreach (ProgramInsentif::cases() as $p) {
            Jadwal::create(['tahun_anggaran_id' => $this->tahun->id, 'program' => $p->value, 'tahap' => TahapJadwal::Pendaftaran->value, 'mulai' => now()->subDay(), 'selesai' => now()->addDays(5)]);
            app(SalinParameterBawaan::class)->jalankan($this->tahun->id, $p);
        }
    }

    private function jpeg(): string
    {
        $im = imagecreatetruecolor(900, 600);
        ob_start();
        imagejpeg($im);

        return (string) ob_get_clean();
    }

    private function pemohon(string $nik = '3603011501900001', string $surel = 'a@contoh.test', string $program = 'guru_ngaji'): User
    {
        $u = app(DaftarPemohon::class)->jalankan([
            'nik' => $nik, 'nama' => 'Pemohon', 'email' => $surel, 'desa_kelurahan_id' => $this->desa->id, 'program' => $program,
            'sandi' => 'KataSandi123', 'sandi_confirmation' => 'KataSandi123', 'setuju' => '1',
        ], $this->jpeg());
        $u->forceFill(['status' => StatusAkun::Terverifikasi, 'email_verified_at' => now()])->save();

        return $u;
    }

    private function lengkapi(User $u): Usulan
    {
        $usulan = app(SiapkanDrafUsulan::class)->jalankan($u);
        $this->actingAs($u)->putJson('/app/usulan/draf', ['data_program' => ['lama_mengajar_tahun' => 5, 'jumlah_murid' => 20, 'tempat_mengajar' => 'Mushola'], 'rekening_bjb' => '1234567890', 'npwp' => '123456789012345'])->assertOk();

        foreach ([JenisBerkas::PasFoto, JenisBerkas::SuratKeterangan, JenisBerkas::BukuTabungan, JenisBerkas::Npwp] as $j) {
            app(UnggahBerkasUsulan::class)->jalankan($usulan, $u, $j, $this->jpeg());
        }
        foreach (JenisPernyataan::cases() as $p) {
            app(SetujuiPernyataan::class)->jalankan($usulan, $u, $p, '127.0.0.1');
        }

        return $usulan->fresh();
    }

    private function hasil(Usulan $u, string $kode): HasilValidasi
    {
        return HasilValidasi::where('usulan_id', $u->id)->where('kode_aturan', $kode)->firstOrFail();
    }

    public function test_usulan_sah_lolos_dan_pernyataan_perlu_pemeriksaan_manusia(): void
    {
        $usulan = $this->lengkapi($this->pemohon());
        app(MesinValidasi::class)->jalankan($usulan, TahapValidasi::Input);

        foreach (['VAL-01', 'VAL-02', 'VAL-03', 'VAL-05'] as $k) {
            $this->assertSame(StatusHasil::Lolos, $this->hasil($usulan, $k)->hasil, $k);
        }
        $this->assertSame(StatusHasil::PerluManusia, $this->hasil($usulan, 'VAL-07')->hasil);
        $this->assertSame(StatusHasil::PerluManusia, $this->hasil($usulan, 'VAL-08')->hasil);
        $this->assertSame(0, HasilValidasi::where('usulan_id', $usulan->id)->whereIn('kode_aturan', ['VAL-06', 'VAL-09'])->count());
    }

    public function test_val01_menolak_nik_dengan_kode_kecamatan_salah(): void
    {
        $usulan = $this->lengkapi($this->pemohon());
        Pemohon::withoutGlobalScopes()->firstOrFail()->forceFill(['nik' => '3603021501900001'])->save();

        $h = app(MesinValidasi::class)->jalankan($usulan, TahapValidasi::Input)->firstWhere('kode_aturan', 'VAL-01');

        $this->assertSame(StatusHasil::Diblokir, $h->hasil);
        $this->assertStringContainsString('kecamatan', $h->pesan);
    }

    public function test_val01_menolak_awalan_dan_panjang_salah(): void
    {
        $usulan = $this->lengkapi($this->pemohon());
        $p = Pemohon::withoutGlobalScopes()->firstOrFail();

        foreach (['3671011501900001', '36030115019000'] as $nik) {
            $p->forceFill(['nik' => $nik])->save();
            $this->assertSame(StatusHasil::Diblokir, app(MesinValidasi::class)->jalankan($usulan, TahapValidasi::Input)->firstWhere('kode_aturan', 'VAL-01')->hasil, $nik);
        }
    }

    public function test_aturan_berjalan_dengan_tindakan_bawaan_bila_parameter_belum_diatur(): void
    {
        ParameterAturan::query()->delete();
        $usulan = $this->lengkapi($this->pemohon());
        Pemohon::withoutGlobalScopes()->firstOrFail()->forceFill(['nik' => '3671011501900001'])->save();

        $hasil = app(MesinValidasi::class)->jalankan($usulan, TahapValidasi::Input);

        $this->assertSame(0, ParameterAturan::count());
        $this->assertSame(StatusHasil::Diblokir, $hasil->firstWhere('kode_aturan', 'VAL-01')->hasil);
        $this->assertSame(StatusHasil::PerluManusia, $hasil->firstWhere('kode_aturan', 'VAL-07')->hasil);
        $this->assertTrue(MesinValidasi::adaBlokir($hasil));
    }

    public function test_kirim_diblokir_bila_aturan_blokir_gagal_dan_hasil_tampil_di_halaman(): void
    {
        $u = $this->pemohon();
        $usulan = $this->lengkapi($u);
        Pemohon::withoutGlobalScopes()->firstOrFail()->forceFill(['nik' => '3603021501900001'])->save();

        $this->actingAs($u)->get('/app/usulan')->assertOk()->assertSee('Pemeriksaan data')->assertSee('VAL-01');

        try {
            app(KirimUsulan::class)->jalankan($usulan, $u);
            $this->fail('harus diblokir');
        } catch (DomainException $e) {
            $this->assertStringContainsString('VAL-01', $e->getMessage());
        }

        $this->assertSame(StatusUsulan::Draf, $usulan->fresh()->status);
        $this->assertSame(0, \DB::table('usulan_nik_unik')->count());
    }

    public function test_aturan_nonaktif_tidak_dijalankan_dan_tindakan_tandai_tidak_memblokir(): void
    {
        $u = $this->pemohon();
        $usulan = $this->lengkapi($u);
        Pemohon::withoutGlobalScopes()->firstOrFail()->forceFill(['nik' => '3603021501900001'])->save();

        app(AturParameterAturan::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji, 'VAL-01', TindakanAturan::Tandai);
        $h = app(MesinValidasi::class)->jalankan($usulan, TahapValidasi::Input)->firstWhere('kode_aturan', 'VAL-01');
        $this->assertSame(StatusHasil::Ditandai, $h->hasil);

        app(KirimUsulan::class)->jalankan($usulan, $u);
        $this->assertSame(StatusUsulan::Dikirim, $usulan->fresh()->status);

        app(AturParameterAturan::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji, 'VAL-01', TindakanAturan::Nonaktif);
        app(MesinValidasi::class)->jalankan($usulan->fresh(), TahapValidasi::Massal);
        $this->assertSame(0, HasilValidasi::where('usulan_id', $usulan->id)->where('kode_aturan', 'VAL-01')->count());
    }

    public function test_val02_dan_val03_menandai_nik_ganda_pada_program_sama_dan_lain(): void
    {
        $a = $this->pemohon();
        $ua = $this->lengkapi($a);
        app(KirimUsulan::class)->jalankan($ua, $a);

        $b = $this->pemohon('3603011501900002', 'b@contoh.test');
        $ub = $this->lengkapi($b);
        // NIK pada usulan A tercatat di indeks unik sama dengan NIK B (mis. NIK dikoreksi petugas setelah kirim)
        \DB::table('usulan_nik_unik')->where('usulan_id', $ua->id)->update(['nik_hmac' => Pemohon::withoutGlobalScopes()->where('user_id', $b->id)->value('nik_hmac')]);

        $this->assertSame(StatusHasil::Diblokir, app(MesinValidasi::class)->jalankan($ub, TahapValidasi::Input)->firstWhere('kode_aturan', 'VAL-02')->hasil);
        $this->assertSame(StatusHasil::Lolos, $this->hasil($ub, 'VAL-03')->hasil);

        \DB::table('usulan')->where('id', $ub->id)->update(['program' => 'pemulasaran_jenazah']);
        app(MesinValidasi::class)->jalankan($ub->fresh(), TahapValidasi::Input);
        $this->assertSame(StatusHasil::Lolos, $this->hasil($ub, 'VAL-02')->hasil);
        $this->assertSame(StatusHasil::Diblokir, $this->hasil($ub, 'VAL-03')->hasil);
    }

    public function test_val04_kk_ganda_blokir_guru_ngaji_dan_tandai_pemulasaran(): void
    {
        $a = $this->pemohon();
        $ua = $this->lengkapi($a);
        app(KirimUsulan::class)->jalankan($ua, $a);
        $b = $this->pemohon('3603011501900002', 'b@contoh.test');
        $ub = $this->lengkapi($b);

        Pemohon::withoutGlobalScopes()->whereIn('user_id', [$a->id, $b->id])->update(['kk_hmac' => str_repeat('a', 64)]);
        $this->assertSame(StatusHasil::Diblokir, app(MesinValidasi::class)->jalankan($ub, TahapValidasi::Input)->firstWhere('kode_aturan', 'VAL-04')->hasil);

        \DB::table('usulan')->whereIn('id', [$ua->id, $ub->id])->update(['program' => 'pemulasaran_jenazah']);
        $this->assertSame(StatusHasil::Ditandai, app(MesinValidasi::class)->jalankan($ub->fresh(), TahapValidasi::Input)->firstWhere('kode_aturan', 'VAL-04')->hasil);
    }

    public function test_val04_tanpa_kk_perlu_pemeriksaan_manusia(): void
    {
        $usulan = $this->lengkapi($this->pemohon());
        Pemohon::withoutGlobalScopes()->update(['kk_hmac' => null]);

        $this->assertSame(StatusHasil::PerluManusia, app(MesinValidasi::class)->jalankan($usulan, TahapValidasi::Input)->firstWhere('kode_aturan', 'VAL-04')->hasil);
    }

    public function test_val05_menandai_bila_kuota_desa_penuh(): void
    {
        $usulan = $this->lengkapi($this->pemohon());
        Kuota::unguarded(fn () => Kuota::create(['desa_kelurahan_id' => $this->desa->id, 'tahun_anggaran_id' => $this->tahun->id, 'program' => 'guru_ngaji', 'jumlah' => 2, 'terpilih' => 2]));

        $this->assertSame(StatusHasil::Ditandai, app(MesinValidasi::class)->jalankan($usulan, TahapValidasi::Input)->firstWhere('kode_aturan', 'VAL-05')->hasil);

        Kuota::query()->update(['terpilih' => 1]);
        $this->assertSame(StatusHasil::Lolos, app(MesinValidasi::class)->jalankan($usulan, TahapValidasi::Input)->firstWhere('kode_aturan', 'VAL-05')->hasil);
    }

    public function test_val07_gagal_bila_pernyataan_belum_disetujui(): void
    {
        $u = $this->pemohon();
        $usulan = app(SiapkanDrafUsulan::class)->jalankan($u);

        $h = app(MesinValidasi::class)->jalankan($usulan, TahapValidasi::Input);
        $this->assertSame(StatusHasil::Ditandai, $h->firstWhere('kode_aturan', 'VAL-07')->hasil);
    }

    public function test_hasil_di_upsert_per_usulan_per_kode_dan_mencatat_tahap(): void
    {
        $usulan = $this->lengkapi($this->pemohon());
        $mesin = app(MesinValidasi::class);
        $mesin->jalankan($usulan, TahapValidasi::Input);
        $n = HasilValidasi::count();
        $mesin->jalankan($usulan, TahapValidasi::Kirim);

        $this->assertSame($n, HasilValidasi::count());
        $this->assertSame(TahapValidasi::Kirim, $this->hasil($usulan, 'VAL-01')->tahap);
    }

    public function test_validasi_massal_memproses_usulan_terkirim_dan_mencatat_progres(): void
    {
        $a = $this->pemohon();
        app(KirimUsulan::class)->jalankan($this->lengkapi($a), $a);
        $draf = $this->lengkapi($this->pemohon('3603011501900002', 'b@contoh.test'));
        HasilValidasi::query()->delete();

        (new ValidasiMassal($this->tahun->id, 'guru_ngaji'))->handle(app(MesinValidasi::class));

        $this->assertSame(['total' => 1, 'selesai' => 1, 'status' => 'selesai'], ValidasiMassal::progres($this->tahun->id, 'guru_ngaji'));
        $this->assertGreaterThan(0, HasilValidasi::count());
        $this->assertSame(0, HasilValidasi::where('usulan_id', $draf->id)->count(), 'draf tidak ikut');
        $this->assertSame(TahapValidasi::Massal, HasilValidasi::firstOrFail()->tahap);
        Cache::flush();
    }

    public function test_validasi_massal_tidak_berkueri_per_aturan_per_usulan(): void
    {
        foreach (range(1, 10) as $i) {
            $this->lengkapi($this->pemohon(sprintf('36030115019%05d', $i), "u{$i}@contoh.test"))->forceFill(['status' => StatusUsulan::Dikirim])->saveQuietly();
        }
        $kueri = 0;
        DB::listen(function () use (&$kueri) {
            $kueri++;
        });

        (new ValidasiMassal($this->tahun->id, 'guru_ngaji'))->handle(app(MesinValidasi::class));

        $this->assertSame(10 * 7, HasilValidasi::where('tahap', TahapValidasi::Massal->value)->count());
        $this->assertLessThan(10 * 10, $kueri);
        Cache::flush();
    }

    public function test_validasi_massal_berjalan_di_antrean_berat(): void
    {
        $this->assertSame('berat', (new ValidasiMassal(1, 'guru_ngaji'))->queue);
    }
}
