<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Akun\Actions\BuatAkunPetugas;
use App\Modules\Akun\Actions\DaftarPemohon;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Nominatif\Actions\BukaKunciNominatif;
use App\Modules\Nominatif\Actions\KunciDaftarNominatif;
use App\Modules\Nominatif\Models\DaftarNominatif;
use App\Modules\Usulan\Actions\AjukanUlangRevisi;
use App\Modules\Usulan\Actions\KirimUsulan;
use App\Modules\Usulan\Actions\SetujuiPernyataan;
use App\Modules\Usulan\Actions\SiapkanDrafUsulan;
use App\Modules\Usulan\Actions\UbahStatusUsulan;
use App\Modules\Usulan\Actions\UnggahBerkasUsulan;
use App\Modules\Usulan\Enums\JenisBerkas;
use App\Modules\Usulan\Enums\JenisPernyataan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\PenerimaTahunLalu;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Validasi\Jobs\ValidasiMassal;
use App\Modules\Validasi\Models\HasilValidasi;
use App\Modules\Validasi\Support\MesinValidasi;
use App\Modules\Verifikasi\Actions\BeriRekomendasiKecamatan;
use App\Modules\Verifikasi\Actions\BuatBeritaAcara;
use App\Modules\Verifikasi\Actions\KirimKlarifikasi;
use App\Modules\Verifikasi\Actions\PutuskanVerifikasiKecamatan;
use App\Modules\Verifikasi\Actions\SetujuiMuiKabupaten;
use App\Modules\Verifikasi\Actions\TutupRekapKecamatan;
use App\Modules\Verifikasi\Actions\UnggahBeritaAcara;
use App\Modules\Verifikasi\Actions\ValidasiKabupaten;
use App\Modules\Verifikasi\Models\RekapKecamatan;
use App\Modules\Verifikasi\Support\KonteksKecamatan;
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
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** E10: validasi kabupaten, persetujuan MUI, kunci/buka nominatif, klarifikasi (US-10.1 sampai US-10.5, VKB-01..06). */
class ValidasiKabupatenTest extends TestCase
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
        NominalInsentif::create(['tahun_anggaran_id' => $this->tahun->id, 'program' => 'guru_ngaji', 'nominal' => 300000]);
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

    private function pemohonDraf(string $nik, string $surel): User
    {
        $u = app(DaftarPemohon::class)->jalankan([
            'nik' => $nik, 'kk' => $nik, 'nama' => 'Pemohon '.substr($nik, -2), 'email' => $surel, 'desa_kelurahan_id' => $this->desa->id, 'program' => 'guru_ngaji',
            'sandi' => 'KataSandi123', 'sandi_confirmation' => 'KataSandi123', 'setuju' => '1',
        ], $this->jpeg());
        $u->forceFill(['status' => StatusAkun::Terverifikasi, 'email_verified_at' => now()])->save();
        app(SiapkanDrafUsulan::class)->jalankan($u);

        return $u;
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

    // --- validasi Kesra -----------------------------------------------------------------------------------

    public function test_validasi_membutuhkan_rekap_kecamatan_ditutup(): void
    {
        $a = $this->usulan('3603011501900001', 'a@contoh.test');

        $this->expectExceptionMessage('belum ditutup');
        app(ValidasiKabupaten::class)->jalankan($a, $this->admin, 'disetujui', null);
    }

    public function test_berita_acara_bertanda_tangan_saja_belum_cukup_rekap_harus_ditutup(): void
    {
        $a = $this->usulan('3603011501900001', 'a@contoh.test');
        app(BuatBeritaAcara::class)->jalankan($this->kasi, $this->tahun, ProgramInsentif::GuruNgaji);
        app(UnggahBeritaAcara::class)->jalankan($this->kasi, $this->tahun, ProgramInsentif::GuruNgaji, self::PDF);

        $this->expectExceptionMessage('belum ditutup');
        app(ValidasiKabupaten::class)->jalankan($a, $this->admin, 'disetujui', null);
    }

    public function test_admin_memvalidasi_usulan_dari_rekap_tertutup(): void
    {
        $a = $this->usulan('3603011501900001', 'a@contoh.test');
        $this->tutupRekap();
        app(ValidasiKabupaten::class)->jalankan($a, $this->admin, 'disetujui', null);

        $this->assertSame(StatusUsulan::DivalidasiKesra, $a->fresh()->status);
    }

    public function test_revisi_dan_tolak_wajib_catatan(): void
    {
        $a = $this->usulan('3603011501900001', 'a@contoh.test');
        $b = $this->usulan('3603011501900002', 'b@contoh.test');
        $this->tutupRekap();
        $aksi = app(ValidasiKabupaten::class);

        foreach (['perlu_revisi', 'ditolak'] as $k) {
            try {
                $aksi->jalankan($a, $this->admin, $k, '');
                $this->fail('catatan wajib');
            } catch (DomainException) {
                $this->assertSame(StatusUsulan::DirekomendasikanKecamatan, $a->fresh()->status);
            }
        }

        $aksi->jalankan($a, $this->admin, 'perlu_revisi', 'Cek ulang rekening');
        $this->assertSame('direkomendasikan_kecamatan', $a->fresh()->kembali_ke_jenjang);
        $aksi->jalankan($b, $this->admin, 'ditolak', 'Ganda');
        $this->assertSame(StatusUsulan::Ditolak, $b->fresh()->status);
    }

    public function test_peran_dan_jadwal_validasi_ditegakkan(): void
    {
        $a = $this->usulan('3603011501900001', 'a@contoh.test');
        $this->tutupRekap();

        foreach ([$this->mui, $this->kasi, $this->camat] as $pelaku) {
            try {
                app(ValidasiKabupaten::class)->jalankan($a, $pelaku, 'disetujui', null);
                $this->fail('harus ditolak');
            } catch (AuthorizationException) {
                $this->assertSame(StatusUsulan::DirekomendasikanKecamatan, $a->fresh()->status);
            }
        }

        $this->jadwal('validasi_kabupaten', false);
        $this->expectExceptionMessage('tidak dibuka');
        app(ValidasiKabupaten::class)->jalankan($a, $this->admin, 'disetujui', null);
    }

    // --- MUI Kabupaten ------------------------------------------------------------------------------------

    public function test_mui_hanya_menyetujui_usulan_yang_sudah_divalidasi_kesra(): void
    {
        $a = $this->usulan('3603011501900001', 'a@contoh.test');
        $this->tutupRekap();

        try {
            app(SetujuiMuiKabupaten::class)->jalankan($a, $this->mui, true, null);
            $this->fail('belum divalidasi');
        } catch (DomainException $e) {
            $this->assertStringContainsString('divalidasi', $e->getMessage());
        }

        app(ValidasiKabupaten::class)->jalankan($a, $this->admin, 'disetujui', null);
        app(SetujuiMuiKabupaten::class)->jalankan($a->fresh(), $this->mui, true, null);
        $this->assertSame(StatusUsulan::DisetujuiMuiKabupaten, $a->fresh()->status);
    }

    public function test_mui_mengembalikan_wajib_catatan_dan_admin_tidak_boleh_menyetujui_atas_nama_mui(): void
    {
        $a = $this->usulan('3603011501900001', 'a@contoh.test');
        $this->tutupRekap();
        app(ValidasiKabupaten::class)->jalankan($a, $this->admin, 'disetujui', null);

        try {
            app(SetujuiMuiKabupaten::class)->jalankan($a->fresh(), $this->mui, false, ' ');
            $this->fail('catatan wajib');
        } catch (DomainException) {
            $this->assertSame(StatusUsulan::DivalidasiKesra, $a->fresh()->status);
        }

        try {
            app(SetujuiMuiKabupaten::class)->jalankan($a->fresh(), $this->admin, true, null);
            $this->fail('peran salah');
        } catch (AuthorizationException) {
            $this->assertSame(StatusUsulan::DivalidasiKesra, $a->fresh()->status);
        }

        app(SetujuiMuiKabupaten::class)->jalankan($a->fresh(), $this->mui, false, 'Perlu dilengkapi');
        $this->assertSame(StatusUsulan::PerluRevisi, $a->fresh()->status);
        $this->assertSame('direkomendasikan_kecamatan', $a->fresh()->kembali_ke_jenjang);

        app(AjukanUlangRevisi::class)->jalankan($a->fresh(), User::findOrFail($a->user_id));
        $this->assertSame(StatusUsulan::DirekomendasikanKecamatan, $a->fresh()->status);

        try {
            app(SetujuiMuiKabupaten::class)->jalankan($a->fresh(), $this->mui, true, null);
            $this->fail('Tim Kesra harus memvalidasi ulang dulu');
        } catch (DomainException) {
            $this->assertSame(StatusUsulan::DirekomendasikanKecamatan, $a->fresh()->status);
        }

        app(ValidasiKabupaten::class)->jalankan($a->fresh(), $this->admin, 'disetujui', null);
        app(SetujuiMuiKabupaten::class)->jalankan($a->fresh(), $this->mui, true, null);
        $this->assertSame(StatusUsulan::DisetujuiMuiKabupaten, $a->fresh()->status);
    }

    // --- kunci nominatif ----------------------------------------------------------------------------------

    public function test_kunci_butuh_validasi_massal_yang_lebih_baru_dari_perubahan_usulan(): void
    {
        $this->sampaiMui();
        $kunci = app(KunciDaftarNominatif::class);

        try {
            $kunci->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji);
            $this->fail('belum ada validasi massal');
        } catch (DomainException $e) {
            $this->assertStringContainsString('validasi massal', $e->getMessage());
        }

        $this->massal();
        $this->travel(5)->seconds();
        Usulan::withoutGlobalScopes()->first()?->touch();

        $this->expectExceptionMessage('validasi massal');
        $kunci->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji);
    }

    public function test_simpan_draf_dan_revisi_pemohon_tidak_memaksa_validasi_massal_diulang(): void
    {
        $a = $this->usulan('3603011501900001', 'a@contoh.test');
        $b = $this->usulan('3603011501900002', 'b@contoh.test');
        $this->tutupRekap();
        app(ValidasiKabupaten::class)->jalankan($a, $this->admin, 'disetujui', null);
        app(SetujuiMuiKabupaten::class)->jalankan($a->fresh(), $this->mui, true, null);
        app(ValidasiKabupaten::class)->jalankan($b, $this->admin, 'perlu_revisi', 'Perlu dilengkapi');
        $draf = $this->pemohonDraf('3603011501900003', 'c@contoh.test');
        $this->massal();
        $this->travel(5)->seconds();

        $isian = ['data_program' => ['lama_mengajar_tahun' => 6, 'jumlah_murid' => 21, 'tempat_mengajar' => 'Masjid'], 'rekening_bjb' => '1234567890', 'npwp' => '123456789012345'];
        $this->actingAs($draf)->putJson('/app/usulan/draf', $isian)->assertOk();
        $this->actingAs(User::findOrFail($b->user_id))->putJson('/app/usulan/draf', $isian)->assertOk();

        $this->assertSame(1, app(KunciDaftarNominatif::class)->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji));
        $this->assertSame(StatusUsulan::Nominatif, $a->fresh()->status);
    }

    public function test_kunci_mengubah_status_usulan_menjadi_nominatif_dan_mengaudit(): void
    {
        [$a, $b] = $this->sampaiMui();
        $this->massal();

        $this->assertSame(2, app(KunciDaftarNominatif::class)->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji));
        $this->assertSame(StatusUsulan::Nominatif, $a->fresh()->status);
        $this->assertSame(StatusUsulan::Nominatif, $b->fresh()->status);
        $this->assertTrue(DaftarNominatif::firstOrFail()->terkunci);
        $this->assertTrue(AuditLog::where('aksi', 'nominatif.kunci')->exists());

        $this->expectExceptionMessage('sudah dikunci');
        app(KunciDaftarNominatif::class)->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji);
    }

    public function test_kunci_ditolak_bila_ada_blokir_atau_kuota_terlampaui_atau_peran_salah(): void
    {
        [$a] = $this->sampaiMui();
        $this->massal();
        $kunci = app(KunciDaftarNominatif::class);

        try {
            $kunci->jalankan($this->mui, $this->tahun, ProgramInsentif::GuruNgaji);
            $this->fail('peran salah');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        Kuota::query()->update(['jumlah' => 1]);
        try {
            $kunci->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji);
            $this->fail('kuota terlampaui');
        } catch (DomainException $e) {
            $this->assertStringContainsString('kuota', $e->getMessage());
        }

        Kuota::query()->update(['jumlah' => 5]);
        HasilValidasi::updateOrCreate(['usulan_id' => $a->id, 'kode_aturan' => 'VAL-04'], ['tahap' => 'massal', 'hasil' => 'diblokir', 'tindakan' => 'blokir', 'pesan' => 'KK ganda', 'dijalankan_pada' => now()]);
        $this->expectExceptionMessage('blokir');
        $kunci->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji);
    }

    public function test_usulan_nominatif_tidak_dapat_diubah_lewat_jalur_pemohon(): void
    {
        [$a] = $this->sampaiMui();
        $this->massal();
        app(KunciDaftarNominatif::class)->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji);

        $pemohon = User::findOrFail($a->user_id);
        $this->actingAs($pemohon)->putJson('/app/usulan/draf', ['data_program' => ['jumlah_murid' => 99]])->assertStatus(409);
        $this->expectExceptionMessage('tidak dapat diubah');
        app(UbahStatusUsulan::class)->jalankan($a->fresh(), StatusUsulan::PerluRevisi, $this->admin, 'x');
    }

    public function test_buka_kunci_wajib_alasan_dan_mengembalikan_status(): void
    {
        [$a, $b] = $this->sampaiMui();
        $this->massal();
        app(KunciDaftarNominatif::class)->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji);
        $buka = app(BukaKunciNominatif::class);

        try {
            $buka->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji, ' ');
            $this->fail('alasan wajib');
        } catch (DomainException) {
            $this->assertTrue(DaftarNominatif::firstOrFail()->terkunci);
        }

        $this->assertSame(2, $buka->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji, 'Ada NIK salah ketik'));
        $this->assertSame(StatusUsulan::DisetujuiMuiKabupaten, $a->fresh()->status);
        $this->assertFalse(DaftarNominatif::firstOrFail()->terkunci);
        $this->assertNull(DaftarNominatif::firstOrFail()->validasi_massal_pada, 'validasi massal wajib diulang');
        $audit = AuditLog::where('aksi', 'nominatif.buka_kunci')->firstOrFail();
        $this->assertStringContainsString('NIK salah ketik', json_encode($audit->getAttributes()));

        $this->expectExceptionMessage('tidak sedang dikunci');
        $buka->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji, 'lagi');
    }

    public function test_buka_kunci_ditolak_bila_sk_sudah_ditetapkan_atau_peran_salah(): void
    {
        [$a] = $this->sampaiMui();
        $this->massal();
        app(KunciDaftarNominatif::class)->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji);

        try {
            app(BukaKunciNominatif::class)->jalankan($this->mui, $this->tahun, ProgramInsentif::GuruNgaji, 'x');
            $this->fail('peran salah');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        app(UbahStatusUsulan::class)->jalankan($a->fresh(), StatusUsulan::SkDitetapkan, $this->admin);
        $this->expectExceptionMessage('SK sudah ditetapkan');
        app(BukaKunciNominatif::class)->jalankan($this->admin, $this->tahun, ProgramInsentif::GuruNgaji, 'x');
    }

    // --- klarifikasi -------------------------------------------------------------------------------------

    public function test_klarifikasi_kembali_ke_kasi_tanpa_membuka_rekap_dan_tidak_membekukan_kecamatan(): void
    {
        $a = $this->usulan('3603011501900001', 'a@contoh.test');
        $b = $this->usulan('3603011501900002', 'b@contoh.test');
        $this->tutupRekap();
        app(ValidasiKabupaten::class)->jalankan($a, $this->admin, 'disetujui', null);
        app(SetujuiMuiKabupaten::class)->jalankan($a->fresh(), $this->mui, true, null);

        app(KirimKlarifikasi::class)->jalankan($a->fresh(), $this->admin, 'Mohon klarifikasi alamat');

        $this->assertSame(StatusUsulan::DiajukanDesa, $a->fresh()->status);
        $this->assertNull($a->fresh()->kembali_ke_jenjang);
        $this->assertTrue(RekapKecamatan::firstOrFail()->ditutup());
        $this->assertTrue(KonteksKecamatan::dalamKlarifikasi($a->fresh()));

        app(ValidasiKabupaten::class)->jalankan($b, $this->admin, 'disetujui', null);
        $this->assertSame(StatusUsulan::DivalidasiKesra, $b->fresh()->status);

        $this->jadwal('verifikasi_kecamatan', false);
        app(PutuskanVerifikasiKecamatan::class)->jalankan($a->fresh(), $this->kasi, 'disetujui', null);
        app(BeriRekomendasiKecamatan::class)->jalankan($a->fresh(), $this->camat, 'camat', true, null);
        app(BeriRekomendasiKecamatan::class)->jalankan($a->fresh(), $this->muiKec, 'mui_kecamatan', true, null);

        $this->assertSame(StatusUsulan::DirekomendasikanKecamatan, $a->fresh()->status);
        $this->assertFalse(KonteksKecamatan::dalamKlarifikasi($a->fresh()));
        app(ValidasiKabupaten::class)->jalankan($a->fresh(), $this->admin, 'disetujui', null);
        $this->assertSame(StatusUsulan::DivalidasiKesra, $a->fresh()->status);
    }

    public function test_usulan_klarifikasi_diputuskan_kecamatan_hanya_dalam_masa_klarifikasi(): void
    {
        $a = $this->usulan('3603011501900001', 'a@contoh.test');
        $b = $this->usulan('3603011501900002', 'b@contoh.test');
        $this->tutupRekap();
        app(KirimKlarifikasi::class)->jalankan($a, $this->admin, 'Mohon klarifikasi alamat');

        $this->actingAs($this->kasi)->get("/app/verifikasi-kecamatan/{$a->ulid}")->assertOk()
            ->assertSee('Mohon klarifikasi alamat')->assertSee('Keputusan verifikasi administrasi');

        app(UbahStatusUsulan::class)->jalankan($b->fresh(), StatusUsulan::PerluRevisi, $this->admin, 'x');
        app(UbahStatusUsulan::class)->jalankan($b->fresh(), StatusUsulan::DiajukanDesa, $this->admin, 'x');

        try {
            app(PutuskanVerifikasiKecamatan::class)->jalankan($b->fresh(), $this->kasi, 'disetujui', null);
            $this->fail('usulan di luar klarifikasi tetap terikat rekap');
        } catch (DomainException $e) {
            $this->assertStringContainsString('sudah ditutup', $e->getMessage());
        }

        $this->jadwal('klarifikasi', false);
        $this->actingAs($this->kasi)->get("/app/verifikasi-kecamatan/{$a->ulid}")->assertOk()->assertDontSee('Keputusan verifikasi administrasi');
        $this->expectExceptionMessage('tidak dibuka');
        app(PutuskanVerifikasiKecamatan::class)->jalankan($a->fresh(), $this->kasi, 'disetujui', null);
    }

    public function test_klarifikasi_hanya_dalam_masa_klarifikasi_dengan_catatan_dan_belum_nominatif(): void
    {
        $a = $this->usulan('3603011501900001', 'a@contoh.test');
        $this->tutupRekap();

        try {
            app(KirimKlarifikasi::class)->jalankan($a, $this->admin, ' ');
            $this->fail('catatan wajib');
        } catch (DomainException) {
            $this->assertSame(StatusUsulan::DirekomendasikanKecamatan, $a->fresh()->status);
        }

        $this->jadwal('klarifikasi', false);
        $this->expectExceptionMessage('tidak dibuka');
        app(KirimKlarifikasi::class)->jalankan($a, $this->admin, 'catatan');
    }

    // --- web ---------------------------------------------------------------------------------------------

    public function test_daftar_detail_dan_persetujuan_massal_lewat_web(): void
    {
        $a = $this->usulan('3603011501900001', 'a@contoh.test');
        $b = $this->usulan('3603011501900002', 'b@contoh.test');
        $this->tutupRekap();

        $this->actingAs($this->admin)->get('/app/verifikasi-kabupaten')->assertOk()->assertSee('Pemohon 01')->assertSee('Validasi usulan terpilih');
        $this->actingAs($this->admin)->get("/app/verifikasi-kabupaten/{$a->ulid}")->assertOk()
            ->assertDontSee('3603011501900001')->assertSee('360301******0001')->assertSee('Keputusan validasi Kesra')
            ->assertSee('Lama mengajar (tahun)')->assertDontSee('lama mengajar tahun');
        $this->actingAs($this->admin)->post('/app/verifikasi-kabupaten/massal', ['ulid' => [$a->ulid, $b->ulid]])->assertSessionHas('status');
        $this->assertSame(2, Usulan::withoutGlobalScopes()->where('status', 'divalidasi_kesra')->count());

        $this->actingAs($this->mui)->get('/app/verifikasi-kabupaten')->assertOk()->assertSee('Pemohon 01');
        $this->actingAs($this->mui)->post("/app/verifikasi-kabupaten/{$a->ulid}/mui", ['keputusan' => 'disetujui'])->assertSessionHas('status');
        $this->assertSame(StatusUsulan::DisetujuiMuiKabupaten, $a->fresh()->status);
    }

    public function test_temuan_duplikasi_tampil_dan_dapat_digugurkan_dengan_alasan(): void
    {
        $a = $this->usulan('3603011501900001', 'a@contoh.test');
        $b = $this->usulan('3603011501900002', 'b@contoh.test');
        $this->tutupRekap();
        Pemohon::withoutGlobalScopes()->whereIn('id', [$a->pemohon_id, $b->pemohon_id])->update(['kk_hmac' => str_repeat('a', 64)]);
        $this->massal();

        $this->actingAs($this->admin)->get('/app/verifikasi-kabupaten/temuan/guru_ngaji')->assertOk()
            ->assertSee('KK sama')->assertSee('Balaraja / Cangkudu')->assertSee('Gugurkan')->assertDontSee('3603011501900001');
        $this->actingAs($this->mui)->get('/app/verifikasi-kabupaten/temuan/guru_ngaji')->assertOk()->assertSee('Hanya Tim Verifikator Kesra');

        $this->actingAs($this->admin)->post("/app/verifikasi-kabupaten/{$a->ulid}/gugurkan", ['alasan' => 'abc'])->assertSessionHas('galat');
        $this->assertSame(StatusUsulan::DirekomendasikanKecamatan, $a->fresh()->status);
        $this->actingAs($this->mui)->post("/app/verifikasi-kabupaten/{$a->ulid}/gugurkan", ['alasan' => 'Suami dan istri dalam satu KK'])->assertForbidden();

        $this->actingAs($this->admin)->post("/app/verifikasi-kabupaten/{$a->ulid}/gugurkan", ['alasan' => 'Suami dan istri dalam satu KK'])->assertSessionHas('status');
        $this->assertSame(StatusUsulan::Ditolak, $a->fresh()->status);
        $this->assertTrue(AuditLog::where('aksi', 'usulan.gugurkan')->exists());

        $this->massal();
        $this->actingAs($this->admin)->get('/app/verifikasi-kabupaten/temuan/guru_ngaji')->assertOk()->assertSee('Tidak ada temuan terbuka');
    }

    public function test_detail_menandai_penerima_tahun_lalu_dari_data_impor(): void
    {
        $a = $this->usulan('3603011501900001', 'a@contoh.test');
        $this->tutupRekap();
        PenerimaTahunLalu::create(['tahun' => 2026, 'program' => 'guru_ngaji', 'nik_hmac' => Pemohon::withoutGlobalScopes()->findOrFail($a->pemohon_id)->nik_hmac, 'nama' => 'Pemohon 01', 'desa_kelurahan_id' => $this->desa->id, 'nominal' => 3600000]);

        $this->actingAs($this->admin)->get("/app/verifikasi-kabupaten/{$a->ulid}")->assertOk()
            ->assertSee('Tercatat sebagai penerima tahun sebelumnya')->assertSee('Guru Ngaji 2026 (Rp3.600.000)');
    }

    public function test_massal_mengabaikan_usulan_yang_gagal_tanpa_menggagalkan_lainnya(): void
    {
        $a = $this->usulan('3603011501900001', 'a@contoh.test');
        $b = $this->usulan('3603011501900002', 'b@contoh.test');
        $this->tutupRekap();
        app(ValidasiKabupaten::class)->jalankan($b, $this->admin, 'disetujui', null);

        $this->actingAs($this->admin)->post('/app/verifikasi-kabupaten/massal', ['ulid' => [$a->ulid, $b->ulid]])->assertSessionHas('status', '1 usulan divalidasi.')->assertSessionHas('galat');
    }

    public function test_validasi_massal_dijadwalkan_dari_web_dan_progres_json(): void
    {
        Queue::fake();
        $this->actingAs($this->admin)->post('/app/verifikasi-kabupaten/nominatif/guru_ngaji/validasi-massal')->assertSessionHas('status');
        Queue::assertPushedOn('berat', ValidasiMassal::class);
        $this->actingAs($this->mui)->post('/app/verifikasi-kabupaten/nominatif/guru_ngaji/validasi-massal')->assertForbidden();
        $this->actingAs($this->admin)->getJson('/app/verifikasi-kabupaten/nominatif/guru_ngaji/progres')->assertOk()->assertJsonStructure(['total', 'selesai', 'status']);
    }

    public function test_kunci_dan_buka_kunci_lewat_web_dan_halaman_nominatif(): void
    {
        $this->sampaiMui();
        $this->massal();
        $this->actingAs($this->admin)->post('/app/verifikasi-kabupaten/nominatif/guru_ngaji/kunci')->assertSessionHas('status');
        $this->actingAs($this->admin)->get('/app/verifikasi-kabupaten/nominatif/guru_ngaji')->assertOk()->assertSee('Terkunci pada')->assertSee('Alasan membuka kunci');
        $this->actingAs($this->admin)->post('/app/verifikasi-kabupaten/nominatif/guru_ngaji/buka-kunci', ['alasan' => ''])->assertSessionHasErrors('alasan');
        $this->actingAs($this->admin)->post('/app/verifikasi-kabupaten/nominatif/guru_ngaji/buka-kunci', ['alasan' => 'Koreksi data'])->assertSessionHas('status');
        $this->assertFalse(DaftarNominatif::firstOrFail()->terkunci);
    }

    public function test_pemohon_dan_petugas_kecamatan_tidak_mengakses_validasi_kabupaten(): void
    {
        $a = $this->usulan('3603011501900001', 'a@contoh.test');

        foreach ([User::findOrFail($a->user_id), $this->kasi, $this->camat] as $pelaku) {
            $this->actingAs($pelaku)->get('/app/verifikasi-kabupaten')->assertForbidden();
            $this->actingAs($pelaku)->get("/app/verifikasi-kabupaten/{$a->ulid}")->assertForbidden();
        }
    }
}
