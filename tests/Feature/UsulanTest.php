<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Akun\Actions\BuatAkunPetugas;
use App\Modules\Akun\Actions\DaftarPemohon;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Akun\Support\BlindIndex;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Usulan\Actions\KirimUsulan;
use App\Modules\Usulan\Actions\SetujuiPernyataan;
use App\Modules\Usulan\Actions\SiapkanDrafUsulan;
use App\Modules\Usulan\Actions\UbahStatusUsulan;
use App\Modules\Usulan\Actions\UnggahBerkasUsulan;
use App\Modules\Usulan\Enums\JenisBerkas;
use App\Modules\Usulan\Enums\JenisPernyataan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Usulan\Notifications\StatusUsulanDiubah;
use App\Modules\Wilayah\Actions\AturParameterAturan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TahapJadwal;
use App\Modules\Wilayah\Enums\TindakanAturan;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Jadwal;
use App\Modules\Wilayah\Models\Kecamatan;
use App\Modules\Wilayah\Models\TahunAnggaran;
use Database\Seeders\PermissionSeeder;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** E6: usulan dan pemberkasan (US-6.1 sampai US-6.6, REG-01..13, VAL-02/03, PRD 8). */
class UsulanTest extends TestCase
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
        $this->bukaJadwal('guru_ngaji');
        $this->bukaJadwal('pemulasaran_jenazah');
    }

    private function bukaJadwal(string $program, bool $buka = true): void
    {
        Jadwal::updateOrCreate(
            ['tahun_anggaran_id' => $this->tahun->id, 'program' => $program, 'tahap' => TahapJadwal::Pendaftaran->value],
            $buka ? ['mulai' => now()->subDay(), 'selesai' => now()->addDays(5)] : ['mulai' => now()->subDays(9), 'selesai' => now()->subDays(2)],
        );
    }

    private function jpeg(int $w = 900, int $h = 600): string
    {
        $im = imagecreatetruecolor($w, $h);
        ob_start();
        imagejpeg($im);

        return (string) ob_get_clean();
    }

    private function pemohon(string $nik = '3603011501900001', string $surel = 'a@contoh.test', StatusAkun $status = StatusAkun::Terverifikasi, string $program = 'guru_ngaji'): User
    {
        $u = app(DaftarPemohon::class)->jalankan([
            'nik' => $nik, 'kk' => $nik, 'nama' => 'Pemohon', 'email' => $surel, 'desa_kelurahan_id' => $this->desa->id, 'program' => $program,
            'sandi' => 'KataSandi123', 'sandi_confirmation' => 'KataSandi123', 'setuju' => '1',
        ], $this->jpeg());
        $u->forceFill(['status' => $status, 'email_verified_at' => now()])->save();

        return $u;
    }

    /** Semua isian, 4 berkas lain, dan 2 pernyataan terpenuhi. */
    private function lengkapi(User $u): Usulan
    {
        $usulan = app(SiapkanDrafUsulan::class)->jalankan($u);
        $this->actingAs($u)->putJson('/app/usulan/draf', ['data_program' => ['lama_mengajar_tahun' => 5, 'jumlah_murid' => 20, 'tempat_mengajar' => 'Mushola Al-Ikhlas'], 'rekening_bjb' => '1234567890', 'npwp' => '123456789012345'])->assertOk();

        foreach ([JenisBerkas::PasFoto, JenisBerkas::SuratKeterangan, JenisBerkas::BukuTabungan, JenisBerkas::Npwp] as $j) {
            app(UnggahBerkasUsulan::class)->jalankan($usulan, $u, $j, $this->jpeg());
        }
        foreach (JenisPernyataan::untuk($usulan->program) as $p) {
            app(SetujuiPernyataan::class)->jalankan($usulan, $u, $p, '127.0.0.1');
        }

        return $usulan->fresh();
    }

    // --- draf ----------------------------------------------------------------------------------

    public function test_draf_dibuat_otomatis_dengan_program_dan_ktp_dari_akun(): void
    {
        $u = $this->pemohon();

        $this->actingAs($u)->get('/app/usulan')->assertOk()->assertSee('Usulan Guru Ngaji')->assertSee('Lama mengajar');

        $usulan = Usulan::firstOrFail();
        $this->assertSame(StatusUsulan::Draf, $usulan->status);
        $this->assertSame($u->id, $usulan->user_id);
        $this->assertSame($this->tahun->id, $usulan->tahun_anggaran_id);
        $this->assertTrue($usulan->berkas()->where('jenis', 'ktp')->exists(), 'KTP akun disalin otomatis');
        Storage::disk('private')->assertExists($usulan->berkas->first()->path);

        $this->actingAs($u)->get('/app/usulan')->assertOk();
        $this->assertSame(1, Usulan::count(), 'tidak membuat draf ganda');
    }

    public function test_pemohon_melihat_riwayat_tahun_lalu_dan_aksi_hanya_untuk_tahun_aktif(): void
    {
        $u = $this->pemohon();
        $lama = $this->lengkapi($u);
        app(KirimUsulan::class)->jalankan($lama, $u);
        $baru = TahunAnggaran::create(['tahun' => 2028]);
        $this->tahun->update(['aktif' => false]);
        $baru->update(['aktif' => true]);

        $this->actingAs($u)->putJson('/app/usulan/draf', ['data_program' => ['jumlah_murid' => 30]])->assertNotFound();

        $this->actingAs($u)->get('/app/usulan')->assertOk()
            ->assertSee('Usulan tahun sebelumnya')->assertSee('2027')->assertSee('Dikirim');
        $draf = Usulan::where('user_id', $u->id)->where('tahun_anggaran_id', $baru->id)->firstOrFail();

        $this->actingAs($u)->putJson('/app/usulan/draf', ['data_program' => ['jumlah_murid' => 30]])->assertOk();
        $this->assertSame(30, $draf->fresh()->data_program['jumlah_murid']);
        $this->assertSame(20, $lama->fresh()->data_program['jumlah_murid']);
    }

    public function test_draf_yang_tidak_dikirim_sampai_akhir_tahun_anggaran_menjadi_tidak_diajukan(): void
    {
        $this->travelTo(now()->setDate(2028, 1, 1)->setTime(0, 10));
        $u = $this->pemohon();
        $draf2027 = app(SiapkanDrafUsulan::class)->jalankan($u);
        $b = $this->pemohon('3603011501900002', 'b@contoh.test');
        $terkirim = $this->lengkapi($b);
        $terkirim->forceFill(['status' => StatusUsulan::Dikirim])->saveQuietly();
        $tahun2028 = TahunAnggaran::create(['tahun' => 2028]);
        $this->tahun->update(['aktif' => false]);
        $tahun2028->update(['aktif' => true]);
        $draf2028 = app(SiapkanDrafUsulan::class)->jalankan($u);

        $this->artisan('usulan:tutup-draf-akhir-tahun')->expectsOutputToContain('1 draf ditutup')->assertSuccessful();

        $this->assertSame(StatusUsulan::TidakDiajukan, $draf2027->fresh()->status);
        $this->assertSame('Draf tidak dikirim sampai akhir tahun anggaran.', $draf2027->riwayat()->latest('id')->value('catatan'));
        $this->assertSame(StatusUsulan::Dikirim, $terkirim->fresh()->status);
        $this->assertSame(StatusUsulan::Draf, $draf2028->fresh()->status);
    }

    public function test_cek_status_publik_memakai_nomor_usulan_dan_tanggal_lahir_tanpa_nik(): void
    {
        $u = $this->pemohon();
        $usulan = $this->lengkapi($u);
        $this->assertNull($usulan->nomor, 'draf belum bernomor');
        app(KirimUsulan::class)->jalankan($usulan, $u);
        $nomor = $usulan->fresh()->nomor;

        $this->assertSame(sprintf('GN-2027-%07d', $usulan->id), $nomor);
        $this->assertSame('1990-01-15', Pemohon::withoutGlobalScopes()->where('user_id', $u->id)->firstOrFail()->tanggal_lahir->toDateString());
        $this->actingAs($u)->get('/app/usulan')->assertSee($nomor);
        auth()->logout();

        $this->get('/cek-status')->assertOk()->assertSee('NIK tidak diminta');
        $this->post('/cek-status', ['nomor' => $nomor, 'tanggal_lahir' => '1990-01-16'])->assertSessionHasErrors(['nomor' => 'Nomor usulan atau tanggal lahir tidak cocok.']);
        $this->post('/cek-status', ['nomor' => 'GN-2027-9999999', 'tanggal_lahir' => '1990-01-15'])->assertSessionHasErrors(['nomor' => 'Nomor usulan atau tanggal lahir tidak cocok.']);

        $this->post('/cek-status', ['nomor' => strtolower($nomor), 'tanggal_lahir' => '1990-01-15'])->assertOk()
            ->assertSee($nomor)->assertSee('Dikirim, menunggu pemilihan desa/kelurahan')->assertSee('Cangkudu')->assertSee('Balaraja')
            ->assertDontSee('3603011501900001')->assertDontSee('Pemohon');
    }

    public function test_cek_status_dibatasi_per_nomor_dan_nik_perempuan_dikenali(): void
    {
        $u = $this->pemohon();
        $usulan = $this->lengkapi($u);
        app(KirimUsulan::class)->jalankan($usulan, $u);
        auth()->logout();

        foreach (range(1, 5) as $i) {
            $this->post('/cek-status', ['nomor' => $usulan->fresh()->nomor, 'tanggal_lahir' => '1990-02-0'.$i])->assertSessionHasErrors('nomor');
        }
        $this->post('/cek-status', ['nomor' => $usulan->fresh()->nomor, 'tanggal_lahir' => '1990-01-15'])->assertSessionHasErrors(['nomor']);
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('nomor'));

        $this->assertSame('1990-01-15', Pemohon::tanggalLahirDariNik('3603015501900001')?->toDateString());
        $this->assertSame('2004-12-31', Pemohon::tanggalLahirDariNik('3603017112040001')?->toDateString());
        $this->assertNull(Pemohon::tanggalLahirDariNik('3603013213900001'));
    }

    public function test_akun_menunggu_verifikasi_boleh_menyiapkan_draf_tetapi_tidak_mengirim(): void
    {
        $u = $this->pemohon(status: StatusAkun::MenungguVerifikasi);
        $usulan = $this->lengkapi($u);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('diverifikasi');
        app(KirimUsulan::class)->jalankan($usulan, $u);
    }

    public function test_akun_belum_lolos_otp_tidak_punya_draf(): void
    {
        $u = $this->pemohon(status: StatusAkun::MenungguOtp);

        $this->expectException(DomainException::class);
        app(SiapkanDrafUsulan::class)->jalankan($u);
    }

    public function test_formulir_pemulasaran_jenazah_berbeda_dari_guru_ngaji(): void
    {
        $u = $this->pemohon(program: 'pemulasaran_jenazah');

        $this->actingAs($u)->get('/app/usulan')->assertOk()->assertSee('Pengalaman')->assertSee('Wilayah layanan')->assertDontSee('Jumlah murid');
    }

    public function test_simpan_otomatis_menyimpan_isian_salah_format_dan_memberi_peringatan_per_isian(): void
    {
        $u = $this->pemohon();
        $usulan = app(SiapkanDrafUsulan::class)->jalankan($u);
        $isian = ['data_program' => ['lama_mengajar_tahun' => 5, 'jumlah_murid' => 'banyak', 'tempat_mengajar' => 'Mushola'], 'kk' => '3603011501900001', 'rekening_bjb' => 'abc', 'npwp' => '123'];

        $r = $this->actingAs($u)->putJson('/app/usulan/draf', $isian)->assertOk()->assertJsonStructure(['tersimpan_pada', 'peringatan']);
        $this->assertEqualsCanonicalizing(['data_program.jumlah_murid', 'rekening_bjb', 'npwp'], array_keys($r->json('peringatan')));
        $this->assertSame('Nomor rekening Bank BJB harus 8 sampai 20 digit angka.', $r->json('peringatan.rekening_bjb'));

        $this->assertSame('banyak', $usulan->fresh()->data_program['jumlah_murid']);
        $this->assertSame('Mushola', $usulan->fresh()->data_program['tempat_mengajar']);
        $this->assertSame('abc', Pemohon::withoutGlobalScopes()->firstOrFail()->rekening_bjb);

        $this->get('/app/usulan')->assertOk()->assertSee('value="banyak"', false)->assertSee('value="abc"', false)
            ->assertSee('Nomor rekening Bank BJB harus 8 sampai 20 digit angka.');

        $this->putJson('/app/usulan/draf', ['data_program' => ['jumlah_murid' => 20] + $isian['data_program'], 'kk' => '3603011501900001', 'rekening_bjb' => '1234567890', 'npwp' => '123456789012345'])
            ->assertOk()->assertJsonPath('peringatan', []);
    }

    public function test_simpan_otomatis_menolak_isian_bukan_teks_atau_terlalu_panjang(): void
    {
        $u = $this->pemohon();
        $usulan = app(SiapkanDrafUsulan::class)->jalankan($u);
        $this->actingAs($u)->putJson('/app/usulan/draf', ['data_program' => ['jumlah_murid' => 15]])->assertOk();

        $this->putJson('/app/usulan/draf', ['rekening_bjb' => ['x']])->assertStatus(422);
        $this->putJson('/app/usulan/draf', ['data_program' => ['tempat_mengajar' => str_repeat('a', 1001)]])->assertStatus(422);
        $this->assertSame(15, (int) $usulan->fresh()->data_program['jumlah_murid'], 'isian tidak sah tidak menimpa data');
    }

    public function test_rekening_dan_npwp_tersimpan_terenkripsi(): void
    {
        $u = $this->pemohon();
        app(SiapkanDrafUsulan::class)->jalankan($u);
        $this->actingAs($u)->putJson('/app/usulan/draf', ['rekening_bjb' => '1234567890', 'npwp' => '123456789012345'])->assertOk();

        $mentah = DB::table('pemohon')->first();
        $this->assertStringNotContainsString('1234567890', (string) $mentah->rekening_bjb);
        $this->assertStringNotContainsString('123456789012345', (string) $mentah->npwp);
    }

    public function test_akun_lama_tanpa_kk_mengisi_kk_di_halaman_usulan_dan_kk_wajib_saat_kirim(): void
    {
        $u = $this->pemohon();
        Pemohon::withoutGlobalScopes()->update(['kk' => null, 'kk_hmac' => null]);
        $usulan = $this->lengkapi($u);

        $this->actingAs($u)->get('/app/usulan')->assertOk()->assertSee('name="kk"', false)->assertSee('Nomor Kartu Keluarga (KK)');

        try {
            app(KirimUsulan::class)->jalankan($usulan, $u);
            $this->fail('Kirim tanpa KK harus ditolak');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Nomor KK', $e->getMessage());
        }

        $this->actingAs($u)->putJson('/app/usulan/draf', ['data_program' => ['lama_mengajar_tahun' => 5, 'jumlah_murid' => 20, 'tempat_mengajar' => 'Mushola Al-Ikhlas'], 'kk' => '3603 0102 0212 0009', 'rekening_bjb' => '1234567890', 'npwp' => '123456789012345'])->assertOk();
        $p = Pemohon::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('3603010202120009', $p->kk);
        $this->assertSame(BlindIndex::kk('3603010202120009'), $p->kk_hmac);

        app(KirimUsulan::class)->jalankan($usulan->fresh(), $u);
        $this->assertSame(StatusUsulan::Dikirim, $usulan->fresh()->status);
    }

    public function test_kk_dari_pendaftaran_tampil_di_halaman_usulan_dan_tidak_terhapus_draf_lain(): void
    {
        $u = $this->pemohon();
        $this->actingAs($u)->get('/app/usulan')->assertOk()->assertSee('value="3603011501900001"', false);

        $this->actingAs($u)->putJson('/app/usulan/draf', ['npwp' => '123456789012345'])->assertOk();
        $this->assertSame('3603011501900001', Pemohon::withoutGlobalScopes()->firstOrFail()->kk);
    }

    // --- berkas --------------------------------------------------------------------------------

    public function test_unggah_gambar_dikodekan_ulang_dan_disimpan_privat(): void
    {
        $u = $this->pemohon();
        $usulan = app(SiapkanDrafUsulan::class)->jalankan($u);

        $this->actingAs($u)->post('/app/usulan/berkas/pas_foto', ['berkas' => UploadedFile::fake()->createWithContent('f.jpg', $this->jpeg(3000, 2000))])->assertRedirect();

        $b = $usulan->berkas()->where('jenis', 'pas_foto')->firstOrFail();
        $this->assertSame('image/jpeg', $b->mime);
        $dim = getimagesizefromstring((string) Storage::disk('private')->get($b->path));
        $this->assertLessThanOrEqual(1600, max($dim[0], $dim[1]));
        $this->assertSame(hash('sha256', (string) Storage::disk('private')->get($b->path)), $b->sha256);
        $this->assertStringStartsWith('berkas-usulan/', $b->path);
    }

    public function test_pdf_diterima_dan_berkas_palsu_ditolak(): void
    {
        $u = $this->pemohon();
        $usulan = app(SiapkanDrafUsulan::class)->jalankan($u);
        $aksi = app(UnggahBerkasUsulan::class);

        $aksi->jalankan($usulan, $u, JenisBerkas::SuratKeterangan, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
        $this->assertSame('application/pdf', $usulan->berkas()->where('jenis', 'surat_keterangan')->firstOrFail()->mime);

        foreach (['<?php echo 1;', 'GIF89a bukan-gambar', str_repeat('x', 100), "MZ\x90\x00 exe"] as $palsu) {
            try {
                $aksi->jalankan($usulan, $u, JenisBerkas::Npwp, $palsu);
                $this->fail('harus ditolak');
            } catch (DomainException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertFalse($usulan->berkas()->where('jenis', 'npwp')->exists());
    }

    public function test_berkas_lebih_dari_2mb_setelah_olah_ditolak(): void
    {
        $u = $this->pemohon();
        $usulan = app(SiapkanDrafUsulan::class)->jalankan($u);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('2 MB');
        app(UnggahBerkasUsulan::class)->jalankan($usulan, $u, JenisBerkas::SuratKeterangan, "%PDF-1.4\n".str_repeat('a', 2 * 1024 * 1024 + 10));
    }

    public function test_ganti_berkas_menghapus_berkas_lama_dan_tidak_ada_yatim(): void
    {
        $u = $this->pemohon();
        $usulan = app(SiapkanDrafUsulan::class)->jalankan($u);
        $aksi = app(UnggahBerkasUsulan::class);

        $aksi->jalankan($usulan, $u, JenisBerkas::PasFoto, $this->jpeg(800, 500));
        $lama = $usulan->berkas()->where('jenis', 'pas_foto')->firstOrFail()->path;
        $aksi->jalankan($usulan, $u, JenisBerkas::PasFoto, $this->jpeg(700, 500));

        Storage::disk('private')->assertMissing($lama);
        $this->assertSame(1, $usulan->berkas()->where('jenis', 'pas_foto')->count());
        $this->assertCount($usulan->berkas()->count(), Storage::disk('private')->allFiles('berkas-usulan/'.$usulan->ulid), 'setiap berkas di disk punya baris');
    }

    public function test_jenis_berkas_tidak_dikenal_404(): void
    {
        $u = $this->pemohon();
        app(SiapkanDrafUsulan::class)->jalankan($u);

        $this->actingAs($u)->post('/app/usulan/berkas/lain', ['berkas' => UploadedFile::fake()->image('a.jpg')])->assertNotFound();
    }

    public function test_berkas_hanya_lewat_tautan_bertanda_tangan_dan_hanya_pemilik(): void
    {
        $a = $this->pemohon();
        $b = $this->pemohon('3603011501900002', 'b@contoh.test');
        $ua = app(SiapkanDrafUsulan::class)->jalankan($a);
        app(SiapkanDrafUsulan::class)->jalankan($b);
        $berkas = $ua->berkas()->firstOrFail();
        $url = URL::temporarySignedRoute('berkas.usulan', now()->addMinutes(5), ['berkas' => $berkas->ulid]);

        $this->get($url)->assertRedirect('/masuk');
        $this->actingAs($a)->get('/berkas/usulan/'.$berkas->ulid)->assertForbidden();
        $r = $this->actingAs($a)->get($url)->assertOk();
        $this->assertStringContainsString('no-store', (string) $r->headers->get('Cache-Control'));
        $this->assertNotNull(AuditLog::where('aksi', 'usulan.lihat_berkas')->first());

        $this->actingAs($b)->get($url)->assertNotFound();
    }

    // --- pernyataan ----------------------------------------------------------------------------

    public function test_persetujuan_menyimpan_versi_ip_dan_waktu(): void
    {
        $u = $this->pemohon();
        $usulan = app(SiapkanDrafUsulan::class)->jalankan($u);

        $this->actingAs($u)->post('/app/usulan/pernyataan', ['pernyataan' => ['kebenaran_data' => '1', 'privasi' => '1']])->assertRedirect();

        $this->assertSame(2, $usulan->pernyataan()->count());
        $p = $usulan->pernyataan()->first();
        $this->assertSame(JenisPernyataan::VERSI, $p->versi_teks);
        $this->assertNotNull($p->disetujui_pada);
        $this->assertNotNull($p->ip);

        $this->post('/app/usulan/pernyataan', ['pernyataan' => ['kebenaran_data' => '1']]);
        $this->assertSame(2, $usulan->pernyataan()->count(), 'persetujuan idempoten');
    }

    // --- kirim ---------------------------------------------------------------------------------

    public function test_kirim_berhasil_menulis_riwayat_nik_unik_audit_dan_notifikasi(): void
    {
        $u = $this->pemohon();
        $usulan = $this->lengkapi($u);

        $this->actingAs($u)->post('/app/usulan/kirim')->assertRedirect('/app/usulan');

        $usulan->refresh();
        $this->assertSame(StatusUsulan::Dikirim, $usulan->status);
        $this->assertNotNull($usulan->dikirim_pada);
        $this->assertSame(1, DB::table('usulan_nik_unik')->where('usulan_id', $usulan->id)->count());
        $this->assertSame(['draf', 'dikirim'], $usulan->riwayat()->orderBy('id')->get()->map(fn ($r) => $r->ke->value)->all());
        $this->assertNotNull(AuditLog::where('aksi', 'usulan.status')->latest('id')->first());
        Notification::assertSentTo($u, StatusUsulanDiubah::class);

        $this->get('/app/usulan')->assertOk()->assertSee('Riwayat status')->assertSee('Dikirim');
    }

    public function test_kirim_ditolak_bila_berkas_atau_isian_atau_pernyataan_kurang(): void
    {
        $u = $this->pemohon();
        $usulan = app(SiapkanDrafUsulan::class)->jalankan($u);
        $kirim = fn () => app(KirimUsulan::class)->jalankan($usulan, $u);

        foreach (['Isian belum lengkap'] as $pesan) {
            try {
                $kirim();
                $this->fail('harus ditolak');
            } catch (DomainException $e) {
                $this->assertStringContainsString($pesan, $e->getMessage());
            }
        }

        $this->actingAs($u)->putJson('/app/usulan/draf', ['data_program' => ['lama_mengajar_tahun' => 5, 'jumlah_murid' => 20, 'tempat_mengajar' => 'Mushola'], 'rekening_bjb' => '1234567890', 'npwp' => '123456789012345'])->assertOk();
        try {
            $kirim();
            $this->fail('harus ditolak');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Berkas belum lengkap', $e->getMessage());
        }

        foreach ([JenisBerkas::PasFoto, JenisBerkas::SuratKeterangan, JenisBerkas::BukuTabungan, JenisBerkas::Npwp] as $j) {
            app(UnggahBerkasUsulan::class)->jalankan($usulan, $u, $j, $this->jpeg());
        }
        try {
            $kirim();
            $this->fail('harus ditolak');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Setujui', $e->getMessage());
        }

        $this->assertSame(StatusUsulan::Draf, $usulan->fresh()->status);
        $this->assertSame(0, DB::table('usulan_nik_unik')->count());
    }

    public function test_kirim_ditolak_di_luar_jadwal_pendaftaran(): void
    {
        $u = $this->pemohon();
        $usulan = $this->lengkapi($u);
        $this->bukaJadwal('guru_ngaji', false);

        $this->actingAs($u)->post('/app/usulan/kirim')->assertSessionHasErrors('umum');
        $this->assertSame(StatusUsulan::Draf, $usulan->fresh()->status);

        Jadwal::where('program', 'guru_ngaji')->delete();
        $this->post('/app/usulan/kirim')->assertSessionHasErrors('umum');
    }

    public function test_kirim_dua_kali_ditolak(): void
    {
        $u = $this->pemohon();
        $usulan = $this->lengkapi($u);
        app(KirimUsulan::class)->jalankan($usulan, $u);

        $this->expectException(DomainException::class);
        app(KirimUsulan::class)->jalankan($usulan->fresh(), $u);
    }

    public function test_nik_ganda_pada_tahun_yang_sama_ditolak_oleh_basis_data(): void
    {
        $u = $this->pemohon();
        $usulan = $this->lengkapi($u);
        $pemohon = Pemohon::withoutGlobalScopes()->where('user_id', $u->id)->firstOrFail();
        // Usulan lain (program lain, pemohon lain) sudah memakai NIK yang sama pada tahun anggaran ini.
        $lain = $this->pemohon('3603011501900009', 'z@contoh.test', program: 'pemulasaran_jenazah');
        $usulanLain = app(SiapkanDrafUsulan::class)->jalankan($lain);
        DB::table('usulan_nik_unik')->insert(['usulan_id' => $usulanLain->id, 'nik_hmac' => $pemohon->nik_hmac, 'tahun_anggaran_id' => $this->tahun->id, 'created_at' => now(), 'updated_at' => now()]);
        foreach (['VAL-02', 'VAL-03'] as $kode) {
            app(AturParameterAturan::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji, $kode, TindakanAturan::Nonaktif);
        }

        try {
            app(KirimUsulan::class)->jalankan($usulan, $u);
            $this->fail('harus ditolak');
        } catch (DomainException $e) {
            $this->assertSame(KirimUsulan::GALAT_NIK_GANDA, $e->getMessage());
        }
        $this->assertSame(StatusUsulan::Draf, $usulan->fresh()->status);
    }

    public function test_usulan_terkirim_tidak_dapat_diubah_lagi(): void
    {
        $u = $this->pemohon();
        $usulan = $this->lengkapi($u);
        app(KirimUsulan::class)->jalankan($usulan, $u);

        $this->actingAs($u)->putJson('/app/usulan/draf', ['data_program' => ['jumlah_murid' => 99]])->assertStatus(409);
        $this->post('/app/usulan/berkas/npwp', ['berkas' => UploadedFile::fake()->createWithContent('f.jpg', $this->jpeg())])->assertSessionHasErrors(null, 'berkas');
        $this->assertSame(20, (int) $usulan->fresh()->data_program['jumlah_murid']);
    }

    // --- isolasi dan peran ---------------------------------------------------------------------

    public function test_pemohon_hanya_melihat_usulannya_sendiri(): void
    {
        $a = $this->pemohon();
        $b = $this->pemohon('3603011501900002', 'b@contoh.test');
        app(SiapkanDrafUsulan::class)->jalankan($a);
        $ub = app(SiapkanDrafUsulan::class)->jalankan($b);

        $this->actingAs($a);
        $this->assertSame(1, Usulan::count());
        $this->assertFalse(Usulan::where('id', $ub->id)->exists());
    }

    public function test_operator_desa_dan_petugas_lain_tidak_punya_akses_formulir(): void
    {
        $op = app(BuatAkunPetugas::class)->jalankan(['nama' => 'Op', 'email' => 'op@contoh.test', 'peran' => 'operator_desa', 'wilayah_id' => $this->desa->id]);
        $op->forceFill(['status' => StatusAkun::Aktif])->save();

        $this->actingAs($op);
        $this->assertContains($this->get('/app/usulan')->getStatusCode(), [302, 403]);
        $this->assertContains($this->putJson('/app/usulan/draf', [])->getStatusCode(), [302, 403]);
        $this->assertContains($this->post('/app/usulan/kirim')->getStatusCode(), [302, 403]);

        $this->expectException(AuthorizationException::class);
        app(SiapkanDrafUsulan::class)->jalankan($op);
    }

    public function test_pemohon_lain_tidak_dapat_mengirim_atau_mengubah_usulan_orang_lain(): void
    {
        $a = $this->pemohon();
        $b = $this->pemohon('3603011501900002', 'b@contoh.test');
        $ua = $this->lengkapi($a);

        $this->expectException(AuthorizationException::class);
        app(KirimUsulan::class)->jalankan($ua, $b);
    }

    public function test_tamu_diarahkan_ke_masuk(): void
    {
        $this->get('/app/usulan')->assertRedirect('/masuk');
        $this->putJson('/app/usulan/draf', [])->assertUnauthorized();
    }

    // --- state machine (PRD 8) -----------------------------------------------------------------

    /** @return array<string, array{0: StatusUsulan, 1: StatusUsulan, 2: bool}> */
    public static function transisi(): array
    {
        $sah = [
            'draf' => ['dikirim', 'tidak_diajukan'],
            'dikirim' => ['diajukan_desa', 'tidak_diajukan', 'perlu_revisi', 'ditolak'],
            'diajukan_desa' => ['diverifikasi_kecamatan', 'perlu_revisi', 'ditolak'],
            'diverifikasi_kecamatan' => ['direkomendasikan_kecamatan', 'perlu_revisi', 'ditolak'],
            'direkomendasikan_kecamatan' => ['divalidasi_kesra', 'diajukan_desa', 'perlu_revisi', 'ditolak'],
            'divalidasi_kesra' => ['disetujui_mui_kabupaten', 'diajukan_desa', 'perlu_revisi', 'ditolak'],
            'disetujui_mui_kabupaten' => ['nominatif', 'diajukan_desa', 'perlu_revisi', 'ditolak'],
            'nominatif' => ['sk_ditetapkan', 'disetujui_mui_kabupaten'],
            'perlu_revisi' => ['tidak_diajukan', 'dikirim', 'diajukan_desa', 'diverifikasi_kecamatan', 'direkomendasikan_kecamatan', 'divalidasi_kesra'],
            'tidak_diajukan' => [], 'sk_ditetapkan' => [], 'ditolak' => [],
        ];
        $data = [];
        foreach (StatusUsulan::cases() as $dari) {
            foreach (StatusUsulan::cases() as $ke) {
                $data["{$dari->value} -> {$ke->value}"] = [$dari, $ke, in_array($ke->value, $sah[$dari->value], true)];
            }
        }

        return $data;
    }

    /** @dataProvider transisi */
    #[DataProvider('transisi')]
    public function test_seluruh_pasangan_transisi(StatusUsulan $dari, StatusUsulan $ke, bool $sah): void
    {
        $this->assertSame($sah, $dari->bolehMenjadi($ke));
    }

    public function test_ubah_status_menolak_transisi_tidak_sah_dan_tidak_menulis_riwayat(): void
    {
        $u = $this->pemohon();
        $usulan = app(SiapkanDrafUsulan::class)->jalankan($u);

        try {
            app(UbahStatusUsulan::class)->jalankan($usulan, StatusUsulan::SkDitetapkan, $u);
            $this->fail('harus ditolak');
        } catch (DomainException) {
            $this->assertSame(StatusUsulan::Draf, $usulan->fresh()->status);
            $this->assertSame(1, $usulan->riwayat()->count());
        }
    }
}
