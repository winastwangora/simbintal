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
            'nik' => $nik, 'kk' => $nik, 'nama' => 'Pemohon', 'email' => $surel, 'desa_kelurahan_id' => $this->desa->id, 'program' => $program,
            'sandi' => 'KataSandi123', 'sandi_confirmation' => 'KataSandi123', 'setuju' => '1',
        ], $this->jpeg());
        $u->forceFill(['status' => StatusAkun::Terverifikasi, 'email_verified_at' => now()])->save();

        return $u;
    }

    /** @param  array<string, mixed>|null  $data */
    private function lengkapi(User $u, ?array $data = null): Usulan
    {
        $usulan = app(SiapkanDrafUsulan::class)->jalankan($u);
        $data ??= $usulan->program === ProgramInsentif::GuruNgaji
            ? ['lama_mengajar_tahun' => 5, 'jumlah_murid' => 20, 'tempat_mengajar' => 'Mushola']
            : ['pengalaman' => 'Memandikan jenazah sejak 2015', 'wilayah_layanan' => 'Cangkudu'];
        $this->actingAs($u)->putJson('/app/usulan/draf', ['data_program' => $data, 'rekening_bjb' => '1234567890', 'npwp' => '123456789012345'])->assertOk();

        foreach ([JenisBerkas::PasFoto, JenisBerkas::SuratKeterangan, JenisBerkas::BukuTabungan, JenisBerkas::Npwp] as $j) {
            app(UnggahBerkasUsulan::class)->jalankan($usulan, $u, $j, $this->jpeg());
        }
        foreach (JenisPernyataan::untuk($usulan->program) as $p) {
            app(SetujuiPernyataan::class)->jalankan($usulan, $u, $p, '127.0.0.1');
        }

        return $usulan->fresh();
    }

    private function hasil(Usulan $u, string $kode): HasilValidasi
    {
        return HasilValidasi::where('usulan_id', $u->id)->where('kode_aturan', $kode)->firstOrFail();
    }

    private function kuota(?int $jumlah = 12, int $terpilih = 0, string $program = 'guru_ngaji'): void
    {
        Kuota::unguarded(fn () => Kuota::create(['desa_kelurahan_id' => $this->desa->id, 'tahun_anggaran_id' => $this->tahun->id, 'program' => $program, 'jumlah' => $jumlah, 'terpilih' => $terpilih]));
    }

    public function test_usulan_sah_lolos_dan_pernyataan_perlu_pemeriksaan_manusia(): void
    {
        $this->kuota();
        $usulan = $this->lengkapi($this->pemohon());
        app(MesinValidasi::class)->jalankan($usulan, TahapValidasi::Input);

        foreach (['VAL-01', 'VAL-02', 'VAL-03', 'VAL-05', 'VAL-06', 'VAL-09'] as $k) {
            $this->assertSame(StatusHasil::Lolos, $this->hasil($usulan, $k)->hasil, $k);
        }
        $this->assertSame(StatusHasil::PerluManusia, $this->hasil($usulan, 'VAL-08')->hasil);
        $this->assertStringContainsString('bantuan sejenis', $this->hasil($usulan, 'VAL-08')->pesan);
        $this->assertSame(0, HasilValidasi::where('usulan_id', $usulan->id)->where('kode_aturan', 'VAL-07')->count(), 'VAL-07 hanya Pemulasaran Jenazah');
    }

    public function test_val06_syarat_guru_ngaji_memakai_nilai_parameter(): void
    {
        $usulan = $this->lengkapi($this->pemohon(), ['lama_mengajar_tahun' => 0, 'jumlah_murid' => 20, 'tempat_mengajar' => 'Mushola']);
        $h = app(MesinValidasi::class)->jalankan($usulan, TahapValidasi::Input)->firstWhere('kode_aturan', 'VAL-06');
        $this->assertSame(StatusHasil::Diblokir, $h->hasil);
        $this->assertStringContainsString('Perbup 30/2020', $h->pesan);

        $usulan->forceFill(['data_program' => ['lama_mengajar_tahun' => 3, 'jumlah_murid' => 9, 'tempat_mengajar' => 'Mushola']])->save();
        $this->assertSame(StatusHasil::Diblokir, app(MesinValidasi::class)->jalankan($usulan, TahapValidasi::Input)->firstWhere('kode_aturan', 'VAL-06')->hasil);

        app(AturParameterAturan::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji, 'VAL-06', TindakanAturan::Blokir, ['lama_mengajar_min' => '1', 'murid_min' => '5']);
        $this->assertSame(StatusHasil::Lolos, app(MesinValidasi::class)->jalankan($usulan, TahapValidasi::Input)->firstWhere('kode_aturan', 'VAL-06')->hasil);
        $this->assertSame(['lama_mengajar_min' => 1, 'murid_min' => 10], ParameterAturan::where('kode_aturan', 'VAL-06')->where('program', 'pemulasaran_jenazah')->firstOrFail()->nilai);
    }

    public function test_val07_pernyataan_bukan_ketua_rt_rw_hanya_untuk_pemulasaran(): void
    {
        $u = $this->pemohon(program: 'pemulasaran_jenazah');
        $usulan = $this->lengkapi($u);
        $hasil = app(MesinValidasi::class)->jalankan($usulan, TahapValidasi::Input);

        $this->assertSame(StatusHasil::PerluManusia, $hasil->firstWhere('kode_aturan', 'VAL-07')->hasil);
        $this->assertStringContainsString('Ketua RT/RW', $hasil->firstWhere('kode_aturan', 'VAL-07')->pesan);
        $this->assertNull($hasil->firstWhere('kode_aturan', 'VAL-06'), 'VAL-06 hanya Guru Ngaji');

        $gn = $this->pemohon('3603011501900002', 'b@contoh.test');
        $draf = app(SiapkanDrafUsulan::class)->jalankan($gn);
        $this->expectException(DomainException::class);
        app(SetujuiPernyataan::class)->jalankan($draf, $gn, JenisPernyataan::BukanKetuaRtRw, '127.0.0.1');
    }

    public function test_val09_memblokir_bila_berkas_wajib_belum_lengkap(): void
    {
        $usulan = $this->lengkapi($this->pemohon());
        $usulan->berkas()->where('jenis', JenisBerkas::Npwp->value)->delete();

        $h = app(MesinValidasi::class)->jalankan($usulan->fresh(), TahapValidasi::Input)->firstWhere('kode_aturan', 'VAL-09');

        $this->assertSame(StatusHasil::Diblokir, $h->hasil);
        $this->assertStringContainsString('NPWP', $h->pesan);
    }

    public function test_kirim_wajib_menyetujui_pernyataan_bantuan_sejenis(): void
    {
        $u = $this->pemohon();
        $usulan = $this->lengkapi($u);
        $usulan->pernyataan()->where('jenis', JenisPernyataan::TidakMenerimaBantuan->value)->delete();

        $this->expectExceptionMessage('bantuan sejenis');
        app(KirimUsulan::class)->jalankan($usulan->fresh(), $u);
    }

    public function test_val01_menerima_nik_dari_kecamatan_lain_di_kabupaten_tangerang(): void
    {
        $usulan = $this->lengkapi($this->pemohon());
        Pemohon::withoutGlobalScopes()->firstOrFail()->forceFill(['nik' => '3603021501900001'])->save();

        $h = app(MesinValidasi::class)->jalankan($usulan, TahapValidasi::Input)->firstWhere('kode_aturan', 'VAL-01');

        $this->assertSame(StatusHasil::Lolos, $h->hasil);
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
        $this->assertSame(StatusHasil::PerluManusia, $hasil->firstWhere('kode_aturan', 'VAL-08')->hasil);
        $this->assertTrue(MesinValidasi::adaBlokir($hasil));
    }

    public function test_kirim_diblokir_bila_aturan_blokir_gagal_dan_hasil_tampil_di_halaman(): void
    {
        $u = $this->pemohon();
        $usulan = $this->lengkapi($u);
        Pemohon::withoutGlobalScopes()->firstOrFail()->forceFill(['nik' => '3671011501900001'])->save();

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

    public function test_parameter_aturan_tetap_utuh_saat_dibaca_ulang_dari_cache(): void
    {
        config(['cache.default' => 'database']);
        $u = $this->pemohon();
        $usulan = $this->lengkapi($u);

        $this->actingAs($u)->get('/app/usulan')->assertOk();
        $this->get('/app/usulan')->assertOk();

        $aktif = ParameterAturan::aktif($this->tahun->id, ProgramInsentif::GuruNgaji);
        $this->assertContainsOnlyInstancesOf(ParameterAturan::class, $aktif);
        $this->assertTrue($aktif['VAL-06']->exists);
        $this->assertSame(TindakanAturan::Blokir, $aktif['VAL-06']->tindakan);
        $this->assertSame(['lama_mengajar_min' => 1, 'murid_min' => 10], $aktif['VAL-06']->nilai);

        app(KirimUsulan::class)->jalankan($usulan->fresh(), $u);
        $this->assertSame(StatusUsulan::Dikirim, $usulan->fresh()->status);
    }

    public function test_aturan_nonaktif_tidak_dijalankan_dan_tindakan_tandai_tidak_memblokir(): void
    {
        $u = $this->pemohon();
        $usulan = $this->lengkapi($u);
        Pemohon::withoutGlobalScopes()->firstOrFail()->forceFill(['nik' => '3671011501900001'])->save();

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

    public function test_val05_menandai_bila_kuota_belum_ditetapkan_seperti_pemilihan_desa(): void
    {
        $usulan = $this->lengkapi($this->pemohon());
        $h = app(MesinValidasi::class)->jalankan($usulan, TahapValidasi::Input)->firstWhere('kode_aturan', 'VAL-05');

        $this->assertSame(StatusHasil::Ditandai, $h->hasil);
        $this->assertStringContainsString('belum ditetapkan', $h->pesan);

        $this->kuota(null);
        $this->assertSame(StatusHasil::Lolos, app(MesinValidasi::class)->jalankan($usulan, TahapValidasi::Input)->firstWhere('kode_aturan', 'VAL-05')->hasil);
    }

    public function test_val05_menandai_bila_kuota_desa_penuh(): void
    {
        $usulan = $this->lengkapi($this->pemohon());
        $this->kuota(2, 2);

        $this->assertSame(StatusHasil::Ditandai, app(MesinValidasi::class)->jalankan($usulan, TahapValidasi::Input)->firstWhere('kode_aturan', 'VAL-05')->hasil);

        Kuota::query()->update(['terpilih' => 1]);
        $this->assertSame(StatusHasil::Lolos, app(MesinValidasi::class)->jalankan($usulan, TahapValidasi::Input)->firstWhere('kode_aturan', 'VAL-05')->hasil);
    }

    public function test_val08_gagal_bila_pernyataan_belum_disetujui(): void
    {
        $u = $this->pemohon();
        $usulan = app(SiapkanDrafUsulan::class)->jalankan($u);

        $h = app(MesinValidasi::class)->jalankan($usulan, TahapValidasi::Input);
        $this->assertSame(StatusHasil::Ditandai, $h->firstWhere('kode_aturan', 'VAL-08')->hasil);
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

        $this->assertSame(10 * 8, HasilValidasi::where('tahap', TahapValidasi::Massal->value)->count());
        $this->assertLessThan(10 * 10, $kueri);
        Cache::flush();
    }

    public function test_validasi_massal_berjalan_di_antrean_berat(): void
    {
        $this->assertSame('berat', (new ValidasiMassal(1, 'guru_ngaji'))->queue);
    }
}
