<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Akun\Actions\BuatAkunPetugas;
use App\Modules\Akun\Actions\DaftarPemohon;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Support\PeranPetugas;
use App\Modules\Audit\Filament\Resources\AuditLogResource;
use App\Modules\Audit\Filament\Resources\AuditLogResource\Pages\ListAuditLog;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Nominatif\Actions\BukaKunciNominatif;
use App\Modules\Nominatif\Actions\KunciDaftarNominatif;
use App\Modules\Notifikasi\Notifications\TindakanMenunggu;
use App\Modules\Sk\Actions\BuatDrafSk;
use App\Modules\Sk\Actions\UnggahSkBertandatangan;
use App\Modules\Sk\Jobs\GenerateDrafSk;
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
use App\Modules\Wilayah\Actions\AturJadwal;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TahapJadwal;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Jadwal;
use App\Modules\Wilayah\Models\Kecamatan;
use App\Modules\Wilayah\Models\Kuota;
use App\Modules\Wilayah\Models\NominalInsentif;
use App\Modules\Wilayah\Models\TahunAnggaran;
use Database\Seeders\PermissionSeeder;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** E12: pemberitahuan dalam aplikasi dan penelusuran audit (US-12.1, US-12.2). */
class NotifikasiAuditTest extends TestCase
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
        $this->admin->givePermissionTo(PeranPetugas::HAK_TAMBAHAN);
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

    private function pesan(User $u): array
    {
        return $u->notifications()->get()->map(fn ($n) => $n->data['judul'].'|'.$n->data['isi'])->all();
    }

    public function test_notifikasi_lebih_dari_12_bulan_dibersihkan_terjadwal(): void
    {
        $this->admin->notify(new TindakanMenunggu('Lama', 'x', '/app'));
        $this->travel(13)->months();
        $this->admin->notify(new TindakanMenunggu('Baru', 'x', '/app'));

        $this->artisan('notifikasi:bersihkan')->expectsOutputToContain('1 notifikasi lama dihapus')->assertSuccessful();

        $this->assertSame(['Baru'], $this->admin->notifications()->get()->map(fn ($n) => $n->data['judul'] ?? null)->all());
        $perintah = collect(Schedule::events())->map(fn ($e) => (string) $e->command)->implode("\n");
        foreach (['notifikasi:bersihkan', 'queue:prune-failed', 'auth:clear-resets', 'sanctum:prune-expired'] as $p) {
            $this->assertStringContainsString($p, $perintah);
        }
    }

    public function test_petugas_jenjang_berikutnya_diberi_tahu_pada_setiap_tahap(): void
    {
        $a = $this->usulan('3603011501900001', 'a@contoh.test');

        // Kasi (diajukan desa), camat dan MUI kecamatan (diverifikasi). Admin menunggu rekap ditutup.
        $this->assertCount(1, $this->kasi->notifications);
        $this->assertCount(1, $this->camat->notifications);
        $this->assertCount(1, $this->muiKec->notifications);
        $this->assertCount(0, $this->admin->notifications);
        $this->assertCount(0, $this->mui->notifications);

        $this->tutupRekap();
        $this->assertSame(['Rekap kecamatan ditutup|Rekap Kecamatan Balaraja (Guru Ngaji) ditutup: 1 usulan siap divalidasi.'], $this->pesan($this->admin->fresh()));
        app(ValidasiKabupaten::class)->jalankan($a, $this->admin, 'disetujui', null);
        $this->assertCount(1, $this->mui->fresh()->notifications);
        app(SetujuiMuiKabupaten::class)->jalankan($a->fresh(), $this->mui, true, null);
        $this->assertCount(2, $this->admin->fresh()->notifications);
    }

    public function test_operator_desa_diberi_tahu_saat_usulan_dikirim(): void
    {
        $operator = $this->petugas('operator_desa', 'op@contoh.test', $this->desa->id);
        $this->usulan('3603011501900001', 'a@contoh.test');

        $this->assertSame(['Usulan baru masuk|Status: Dikirim, menunggu pemilihan desa/kelurahan. Desa/Kelurahan Cangkudu.'], $this->pesan($operator));
    }

    public function test_aksi_massal_dikirim_sebagai_satu_ringkasan(): void
    {
        $a = $this->usulan('3603011501900001', 'a@contoh.test');
        $b = $this->usulan('3603011501900002', 'b@contoh.test');
        $this->tutupRekap();
        $this->actingAs($this->admin)->post('/app/verifikasi-kabupaten/massal', ['ulid' => [$a->ulid, $b->ulid]])->assertSessionHas('status');

        $this->assertSame(['Usulan menunggu persetujuan MUI|2 usulan divalidasi Kesra dan menunggu persetujuan MUI Kabupaten.'], $this->pesan($this->mui->fresh()));

        foreach ([$a, $b] as $u) {
            app(SetujuiMuiKabupaten::class)->jalankan($u->fresh(), $this->mui, true, null);
        }
        NominalInsentif::create(['tahun_anggaran_id' => $this->tahun->id, 'program' => 'guru_ngaji', 'nominal' => 300000]);
        $this->massal();
        app(KunciDaftarNominatif::class)->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji);
        $sebelum = $this->admin->notifications()->count();

        app(BukaKunciNominatif::class)->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji, 'Data rekening salah');

        $this->assertSame($sebelum + 1, $this->admin->notifications()->count());
        $this->assertContains('Kunci nominatif dibuka|Daftar nominatif Guru Ngaji 2027 dibuka kembali: 2 usulan kembali ke Disetujui MUI Kabupaten. Alasan: Data rekening salah', $this->pesan($this->admin->fresh()));
    }

    public function test_draf_sk_siap_dan_sk_ditetapkan_diberitahukan(): void
    {
        $operator = $this->petugas('operator_desa', 'op@contoh.test', $this->desa->id);
        $this->sampaiMui();
        NominalInsentif::create(['tahun_anggaran_id' => $this->tahun->id, 'program' => 'guru_ngaji', 'nominal' => 300000]);
        $this->massal();
        app(KunciDaftarNominatif::class)->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji);
        $d = app(BuatDrafSk::class)->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji, '100/Kep.1/2027');
        (new GenerateDrafSk($d->id))->handle(app(GeneratorSk::class));

        $this->assertContains('Draf SK siap|Draf SK nomor 100/Kep.1/2027 versi 1 siap diunduh.', $this->pesan($this->admin->fresh()));

        app(UnggahSkBertandatangan::class)->jalankan($this->admin, $d->fresh(), self::PDF);
        $this->assertContains('SK ditetapkan|SK 100/Kep.1/2027 ditetapkan: 2 penerima insentif dari desa/kelurahan Anda.', $this->pesan($operator->fresh()));
    }

    public function test_periode_dibuka_diumumkan_sekali_dan_lagi_bila_mulai_diubah(): void
    {
        $this->artisan('jadwal:umumkan-periode')->expectsOutputToContain('4 periode diumumkan')->assertSuccessful();
        $periode = fn (User $u) => collect($this->pesan($u->fresh()))->filter(fn ($p) => str_starts_with($p, 'Periode dibuka'))->count();

        $this->assertSame(2, $periode($this->kasi), 'verifikasi kecamatan dan klarifikasi');
        $this->assertSame(2, $periode($this->admin), 'validasi kabupaten dan klarifikasi');
        $this->assertSame(1, $periode($this->mui));

        $this->artisan('jadwal:umumkan-periode')->expectsOutputToContain('0 periode diumumkan');
        $kec = Jadwal::where('tahap', 'verifikasi_kecamatan')->firstOrFail();
        app(AturJadwal::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji, TahapJadwal::VerifikasiKecamatan, now()->subHour(), $kec->selesai);
        $this->artisan('jadwal:umumkan-periode')->expectsOutputToContain('1 periode diumumkan');
        $this->assertSame(3, $periode($this->kasi));
        $this->assertTrue(collect(Schedule::events())->contains(fn ($e) => str_contains((string) $e->command, 'jadwal:umumkan-periode')));
    }

    public function test_kecamatan_lain_tidak_diberi_tahu(): void
    {
        $lain = Kecamatan::create(['kode_kemendagri' => '360302', 'nama' => 'Jambe']);
        $kasiLain = $this->petugas('kasi_kecamatan', 'kasi2@contoh.test', $lain->id);
        $this->usulan('3603011501900001', 'a@contoh.test');

        $this->assertCount(0, $kasiLain->fresh()->notifications);
        $this->assertCount(1, $this->kasi->fresh()->notifications);
    }

    public function test_akun_nonaktif_tidak_diberi_tahu(): void
    {
        $this->kasi->forceFill(['status' => StatusAkun::Nonaktif])->save();
        $this->usulan('3603011501900001', 'a@contoh.test');

        $this->assertCount(0, $this->kasi->fresh()->notifications);
    }

    public function test_pemohon_menerima_pemberitahuan_dalam_aplikasi(): void
    {
        $a = $this->usulan('3603011501900001', 'a@contoh.test');
        $pemohon = $a->pengguna;

        $this->assertTrue(collect($this->pesan($pemohon))->contains(fn ($p) => str_contains($p, 'Status usulan berubah')));
    }

    public function test_halaman_notifikasi_hanya_menampilkan_milik_sendiri_dan_menandai_terbaca(): void
    {
        $this->usulan('3603011501900001', 'a@contoh.test');
        $n = $this->kasi->notifications()->first();

        $this->actingAs($this->kasi)->get('/app/notifikasi')->assertOk()->assertSee('Usulan menunggu tindakan');
        $this->actingAs($this->admin)->get('/app/notifikasi')->assertOk();
        $this->actingAs($this->camat)->post("/app/notifikasi/{$n->id}/baca")->assertNotFound();
        $this->assertNull($n->fresh()->read_at);

        $this->actingAs($this->kasi)->post("/app/notifikasi/{$n->id}/baca")->assertRedirect('/app/verifikasi-kecamatan');
        $this->assertNotNull($n->fresh()->read_at);
    }

    public function test_tautan_eksternal_tidak_diikuti(): void
    {
        $this->usulan('3603011501900001', 'a@contoh.test');
        $n = $this->kasi->notifications()->first();
        $data = $n->data;
        $data['tautan'] = 'https://jahat.example/x';
        $n->forceFill(['data' => $data])->save();

        $r = $this->actingAs($this->kasi)->post("/app/notifikasi/{$n->id}/baca");
        $r->assertRedirect(route('app.notifikasi'));

        $data['tautan'] = '/admin/konten/1/edit';
        $n->forceFill(['data' => $data])->save();
        $this->actingAs($this->kasi)->post("/app/notifikasi/{$n->id}/baca")->assertRedirect('/admin/konten/1/edit');
    }

    public function test_tandai_semua_terbaca_hanya_untuk_diri_sendiri(): void
    {
        $this->usulan('3603011501900001', 'a@contoh.test');
        $this->actingAs($this->kasi)->post('/app/notifikasi/baca-semua')->assertRedirect();

        $this->assertSame(0, $this->kasi->unreadNotifications()->count());
        $this->assertGreaterThan(0, $this->camat->unreadNotifications()->count());
    }

    public function test_lonceng_menampilkan_jumlah_belum_dibaca(): void
    {
        $this->usulan('3603011501900001', 'a@contoh.test');

        $this->actingAs($this->kasi)->get('/app')->assertSee('Pemberitahuan, 1 belum dibaca');
    }

    public function test_notifikasi_butuh_login(): void
    {
        $this->get('/app/notifikasi')->assertRedirect();
    }

    // --- audit ----------------------------------------------------------------------------------------------

    public function test_penelusuran_audit_hanya_untuk_pemegang_hak_lihat_audit(): void
    {
        AuditLog::create(['aksi' => 'uji.aksi', 'user_id' => $this->admin->id]);
        Filament::setCurrentPanel('admin');

        foreach ([$this->kasi, $this->mui, $this->camat] as $u) {
            $this->actingAs($u)->get('/admin/jejak-audit')->assertForbidden();
        }

        $this->actingAs($this->admin)->get('/admin/jejak-audit')->assertOk();
        Livewire::actingAs($this->admin)->test(ListAuditLog::class)->assertCanSeeTableRecords(AuditLog::where('aksi', 'uji.aksi')->get());
    }

    public function test_audit_tidak_dapat_diubah_lewat_panel(): void
    {
        $log = AuditLog::create(['aksi' => 'uji.aksi']);

        $this->assertFalse($this->admin->can('update', $log));
        $this->assertFalse($this->admin->can('delete', $log));
        $this->assertFalse($this->admin->can('create', AuditLog::class));
        $this->assertTrue($this->admin->can('view', $log));
        foreach ([$this->kasi, $this->camat, $this->mui] as $u) {
            $this->assertFalse($u->can('viewAny', AuditLog::class));
            $this->assertFalse($u->can('view', $log));
        }
    }

    public function test_filter_entitas_pada_audit(): void
    {
        $a = AuditLog::create(['aksi' => 'x.a', 'entitas' => 'usulan', 'entitas_id' => '1']);
        $b = AuditLog::create(['aksi' => 'x.b', 'entitas' => 'berkas', 'entitas_id' => '2']);
        Filament::setCurrentPanel('admin');

        Livewire::actingAs($this->admin)->test(ListAuditLog::class)
            ->filterTable('entitas', 'usulan')
            ->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b]);
    }

    public function test_batas_tanggal_audit_menyaring_sesuai_rentang(): void
    {
        $lama = AuditLog::create(['aksi' => 'x.lama', 'created_at' => '2026-01-10 10:00:00']);
        $tengah = AuditLog::create(['aksi' => 'x.tengah', 'created_at' => '2026-01-20 23:59:00']);
        $baru = AuditLog::create(['aksi' => 'x.baru', 'created_at' => '2026-02-01 00:00:00']);
        $ambil = fn (?string $dari, ?string $sampai) => AuditLogResource::batasiTanggal(AuditLog::query()->where('aksi', 'like', 'x.%'), $dari, $sampai)->orderBy('id')->pluck('aksi')->all();

        $this->assertSame(['x.lama', 'x.tengah', 'x.baru'], $ambil(null, null));
        $this->assertSame(['x.tengah', 'x.baru'], $ambil('2026-01-20', null));
        $this->assertSame(['x.lama', 'x.tengah'], $ambil(null, '2026-01-20'));
        $this->assertSame(['x.tengah'], $ambil('2026-01-15', '2026-01-20'));
        $this->assertNotNull($lama->id + $baru->id);
    }

    public function test_aksi_lihat_detail_audit_tersedia(): void
    {
        $log = AuditLog::create(['aksi' => 'x.detail', 'data_sesudah' => ['kunci' => 'nilai-uji']]);
        Filament::setCurrentPanel('admin');

        Livewire::actingAs($this->admin)->test(ListAuditLog::class)
            ->assertTableActionExists('view')->assertTableActionVisible('view', $log);
    }
}
