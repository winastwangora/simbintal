<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Validasi\Support\KatalogAturan;
use App\Modules\Wilayah\Actions\AktifkanTahunAnggaran;
use App\Modules\Wilayah\Actions\AturJadwal;
use App\Modules\Wilayah\Actions\AturKuota;
use App\Modules\Wilayah\Actions\AturKuotaMassal;
use App\Modules\Wilayah\Actions\AturNominal;
use App\Modules\Wilayah\Actions\AturParameterAturan;
use App\Modules\Wilayah\Actions\IsiKuotaBawaan;
use App\Modules\Wilayah\Actions\PeriksaJadwal;
use App\Modules\Wilayah\Actions\SalinParameterBawaan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TahapJadwal;
use App\Modules\Wilayah\Enums\TindakanAturan;
use App\Modules\Wilayah\Exceptions\DiLuarJadwal;
use App\Modules\Wilayah\Filament\Resources\JadwalResource\Pages\ManageJadwal;
use App\Modules\Wilayah\Filament\Resources\KuotaResource\Pages\ManageKuota;
use App\Modules\Wilayah\Filament\Resources\NominalInsentifResource\Pages\ManageNominalInsentif;
use App\Modules\Wilayah\Filament\Resources\ParameterAturanResource\Pages\ManageParameterAturan;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Jadwal;
use App\Modules\Wilayah\Models\Kecamatan;
use App\Modules\Wilayah\Models\Kuota;
use App\Modules\Wilayah\Models\NominalInsentif;
use App\Modules\Wilayah\Models\ParameterAturan;
use App\Modules\Wilayah\Models\TahunAnggaran;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\WilayahDemoSeeder;
use DomainException;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** MD-03, MD-04, MD-07 (US-2.3, US-2.4, US-2.5). */
class PengaturanTest extends TestCase
{
    use RefreshDatabase;

    private TahunAnggaran $tahun;

    private DesaKelurahan $desa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $kec = Kecamatan::create(['kode_kemendagri' => '360301', 'nama' => 'Kec A']);
        $this->desa = DesaKelurahan::create(['kecamatan_id' => $kec->id, 'kode_kemendagri' => '3603012001', 'nama' => 'Desa A', 'jenis' => 'desa']);
        $this->tahun = TahunAnggaran::create(['tahun' => 2026, 'aktif' => true]);
    }

    private function admin(): User
    {
        $u = User::factory()->create();
        $u->assignRole('admin_kesra');

        return $u;
    }

    private function kuota(?int $jumlah = 12, ProgramInsentif $p = ProgramInsentif::GuruNgaji): Kuota
    {
        return app(AturKuota::class)->jalankan($this->desa->id, $this->tahun->id, $p, $jumlah);
    }

    // --- Zona waktu -----------------------------------------------------------------------------

    public function test_aplikasi_memakai_zona_waktu_wib(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('+07:00', now()->format('P'));
    }

    // --- Kuota (MD-03) --------------------------------------------------------------------------

    public function test_kuota_guru_ngaji_dan_pemulasaran_tanpa_batas(): void
    {
        $gn = $this->kuota(12);
        $pj = $this->kuota(null, ProgramInsentif::PemulasaranJenazah);

        $this->assertSame(12, $gn->jumlah);
        $this->assertSame(12, $gn->sisa());
        $this->assertFalse($gn->penuh());
        $this->assertNull($pj->jumlah);
        $this->assertNull($pj->sisa());
        $this->assertFalse($pj->penuh(), 'tanpa batas tidak pernah penuh');
    }

    public function test_kuota_guru_ngaji_wajib_diisi(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('wajib diisi');
        $this->kuota(null);
    }

    #[DataProvider('kuotaTidakSah')]
    public function test_kuota_di_luar_rentang_ditolak(int $jumlah): void
    {
        $this->expectException(DomainException::class);
        $this->kuota($jumlah);
    }

    /** @return array<string, array{0: int}> */
    public static function kuotaTidakSah(): array
    {
        return ['negatif' => [-1], 'terlalu besar' => [1001]];
    }

    public function test_kuota_upsert_satu_baris_per_desa_program_tahun(): void
    {
        $this->kuota(12);
        $this->kuota(15);

        $this->assertSame(1, Kuota::count());
        $this->assertSame(15, Kuota::first()?->jumlah);
    }

    public function test_kuota_tidak_boleh_diturunkan_di_bawah_yang_sudah_terpilih(): void
    {
        $k = $this->kuota(12);
        DB::table('kuota')->where('id', $k->id)->update(['terpilih' => 8]);

        $this->kuota(8); // sama dengan terpilih: boleh
        $this->assertSame(8, Kuota::first()?->jumlah);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('sudah terpilih (8)');
        $this->kuota(7);
    }

    public function test_terpilih_tidak_dapat_diubah_lewat_mass_assignment(): void
    {
        $k = Kuota::create(['desa_kelurahan_id' => $this->desa->id, 'tahun_anggaran_id' => $this->tahun->id, 'program' => 'guru_ngaji', 'jumlah' => 12, 'terpilih' => 99]);

        $this->assertSame(0, $k->fresh()?->terpilih);
    }

    public function test_basis_data_menolak_kuota_ganda(): void
    {
        $this->kuota();

        $this->expectException(QueryException::class);
        DB::table('kuota')->insert(['desa_kelurahan_id' => $this->desa->id, 'tahun_anggaran_id' => $this->tahun->id, 'program' => 'guru_ngaji', 'jumlah' => 5, 'terpilih' => 0]);
    }

    public function test_kuota_bawaan_mengisi_semua_desa_aktif_tanpa_menimpa(): void
    {
        $this->seed(WilayahDemoSeeder::class);
        $dipakai = DesaKelurahan::where('kode_kemendagri', '!=', $this->desa->kode_kemendagri)->first();
        DesaKelurahan::whereKey($dipakai?->id)->update(['aktif' => false]);
        $this->kuota(20); // Admin sudah menetapkan 20 untuk desa ini

        $baru = app(IsiKuotaBawaan::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji);

        $aktif = DesaKelurahan::where('aktif', true)->count();
        $this->assertSame($aktif - 1, $baru, 'desa yang sudah punya kuota dan desa nonaktif dilewati');
        $this->assertSame(20, Kuota::where('desa_kelurahan_id', $this->desa->id)->value('jumlah'), 'tidak menimpa');
        $this->assertSame(12, Kuota::where('program', 'guru_ngaji')->where('desa_kelurahan_id', '!=', $this->desa->id)->first()?->jumlah);
        $this->assertSame(0, Kuota::where('desa_kelurahan_id', $dipakai?->id)->count());

        // Idempoten.
        $this->assertSame(0, app(IsiKuotaBawaan::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji));
    }

    public function test_kuota_bawaan_pemulasaran_tanpa_batas(): void
    {
        app(IsiKuotaBawaan::class)->jalankan($this->tahun->id, ProgramInsentif::PemulasaranJenazah);

        $this->assertNull(Kuota::first()?->jumlah);
        $this->assertSame(1, Kuota::count());
    }

    public function test_kuota_bawaan_274_desa_tiga_ribu_dua_ratus_delapan_puluh_delapan(): void
    {
        $this->seed(WilayahDemoSeeder::class);
        Kuota::query()->delete();

        app(IsiKuotaBawaan::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji);

        $this->assertSame(275, Kuota::count(), '274 desa demo + 1 desa uji');
        $this->assertSame(275 * 12, (int) Kuota::sum('jumlah'));
    }

    // --- Nominal (MD-03, O-06) ------------------------------------------------------------------

    public function test_nominal_per_program_per_tahun(): void
    {
        app(AturNominal::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji, 300000);
        app(AturNominal::class)->jalankan($this->tahun->id, ProgramInsentif::PemulasaranJenazah, 500000);
        app(AturNominal::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji, 350000);

        $this->assertSame(2, NominalInsentif::count());
        $this->assertSame(350000, NominalInsentif::where('program', 'guru_ngaji')->value('nominal'));

        $log = AuditLog::where('aksi', 'pengaturan.nominal')->latest('id')->firstOrFail();
        $this->assertSame(300000, $log->data_sebelum['nominal']);
        $this->assertSame(350000, $log->data_sesudah['nominal']);
    }

    #[DataProvider('nominalTidakSah')]
    public function test_nominal_tidak_sah_ditolak(int $nominal): void
    {
        $this->expectException(DomainException::class);
        app(AturNominal::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji, $nominal);
    }

    /** @return array<string, array{0: int}> */
    public static function nominalTidakSah(): array
    {
        return ['nol' => [0], 'negatif' => [-5], 'tidak wajar' => [100_000_001]];
    }

    // --- Parameter aturan (MD-04, VAL-P1) -------------------------------------------------------

    public function test_katalog_memuat_val_01_sampai_09_dan_default_sesuai_prd(): void
    {
        $this->assertSame(['VAL-01', 'VAL-02', 'VAL-03', 'VAL-04', 'VAL-05', 'VAL-06', 'VAL-07', 'VAL-08', 'VAL-09'], KatalogAturan::kode());
        $this->assertSame(TindakanAturan::Blokir, KatalogAturan::tindakanBawaan('VAL-04', ProgramInsentif::GuruNgaji));
        $this->assertSame(TindakanAturan::Tandai, KatalogAturan::tindakanBawaan('VAL-04', ProgramInsentif::PemulasaranJenazah));
        $this->assertSame(TindakanAturan::Tandai, KatalogAturan::tindakanBawaan('VAL-05', ProgramInsentif::GuruNgaji), 'VAL-05: saat input hanya menandai');
        $this->assertSame(TindakanAturan::Blokir, KatalogAturan::tindakanBawaan('VAL-01', ProgramInsentif::GuruNgaji));
    }

    public function test_mengatur_nilai_dan_tindakan_tanpa_ubah_kode(): void
    {
        $p = app(AturParameterAturan::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji, 'VAL-06', TindakanAturan::Blokir, ['minimal_murid' => 5]);

        $this->assertSame(TindakanAturan::Blokir, $p->tindakan);
        $this->assertSame(['minimal_murid' => 5], $p->fresh()?->nilai);

        app(AturParameterAturan::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji, 'VAL-06', TindakanAturan::Tandai, ['minimal_murid' => 10]);

        $this->assertSame(1, ParameterAturan::count());
        $this->assertSame(['minimal_murid' => 10], ParameterAturan::first()?->nilai);
    }

    public function test_kode_dan_nilai_tidak_sah_ditolak(): void
    {
        foreach ([
            fn () => app(AturParameterAturan::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji, 'VAL-99', TindakanAturan::Blokir),
            fn () => app(AturParameterAturan::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji, 'VAL-01', TindakanAturan::Blokir, [0 => 'x']),
            fn () => app(AturParameterAturan::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji, 'VAL-01', TindakanAturan::Blokir, ['a' => ['b']]),
            fn () => app(AturParameterAturan::class)->jalankan(9999, ProgramInsentif::GuruNgaji, 'VAL-01', TindakanAturan::Blokir),
        ] as $coba) {
            try {
                $coba();
                $this->fail('harus ditolak');
            } catch (DomainException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(0, ParameterAturan::count());
    }

    public function test_parameter_per_program_dan_tahun_terpisah(): void
    {
        $t2 = TahunAnggaran::create(['tahun' => 2027]);
        $aksi = app(AturParameterAturan::class);
        $aksi->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji, 'VAL-04', TindakanAturan::Blokir);
        $aksi->jalankan($this->tahun->id, ProgramInsentif::PemulasaranJenazah, 'VAL-04', TindakanAturan::Tandai);
        $aksi->jalankan($t2->id, ProgramInsentif::GuruNgaji, 'VAL-04', TindakanAturan::Nonaktif);

        $this->assertSame(3, ParameterAturan::count());
    }

    public function test_parameter_bawaan_tidak_menimpa_yang_sudah_diatur(): void
    {
        app(AturParameterAturan::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji, 'VAL-01', TindakanAturan::Nonaktif);

        $baru = app(SalinParameterBawaan::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji);

        $this->assertSame(8, $baru);
        $this->assertSame(9, ParameterAturan::count());
        $this->assertSame(TindakanAturan::Nonaktif, ParameterAturan::where('kode_aturan', 'VAL-01')->first()?->tindakan);
        $this->assertSame(0, app(SalinParameterBawaan::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji));
    }

    public function test_tahun_anggaran_baru_langsung_berisi_parameter_bawaan(): void
    {
        $t = app(AktifkanTahunAnggaran::class)->buat(2027);

        $this->assertSame(count(KatalogAturan::kode()) * count(ProgramInsentif::cases()), ParameterAturan::where('tahun_anggaran_id', $t->id)->count());
        $pj = ParameterAturan::where('tahun_anggaran_id', $t->id)->where('program', ProgramInsentif::PemulasaranJenazah->value)->where('kode_aturan', 'VAL-04')->first();
        $this->assertSame(TindakanAturan::Tandai, $pj?->tindakan);
    }

    public function test_mengaktifkan_tahun_anggaran_melengkapi_parameter_tanpa_menimpa(): void
    {
        $t = TahunAnggaran::create(['tahun' => 2027]);
        app(AturParameterAturan::class)->jalankan($t->id, ProgramInsentif::GuruNgaji, 'VAL-01', TindakanAturan::Nonaktif);

        app(AktifkanTahunAnggaran::class)->jalankan($t);

        $this->assertSame(count(KatalogAturan::kode()) * count(ProgramInsentif::cases()), ParameterAturan::where('tahun_anggaran_id', $t->id)->count());
        $this->assertSame(TindakanAturan::Nonaktif, ParameterAturan::where('tahun_anggaran_id', $t->id)->where('program', 'guru_ngaji')->where('kode_aturan', 'VAL-01')->first()?->tindakan);
    }

    public function test_tahun_anggaran_lewat_dibuat_tanpa_parameter(): void
    {
        $t = app(AktifkanTahunAnggaran::class)->buat(2025);

        $this->assertSame(0, ParameterAturan::where('tahun_anggaran_id', $t->id)->count());
    }

    public function test_migrasi_melengkapi_parameter_tahun_anggaran_yang_sudah_ada(): void
    {
        app(AturParameterAturan::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji, 'VAL-01', TindakanAturan::Nonaktif);

        (require base_path('app/Modules/Wilayah/Database/migrations/2026_12_12_000100_lengkapi_parameter_aturan_bawaan.php'))->up();

        $this->assertSame(count(KatalogAturan::kode()) * count(ProgramInsentif::cases()), ParameterAturan::where('tahun_anggaran_id', $this->tahun->id)->count());
        $this->assertSame(TindakanAturan::Nonaktif, ParameterAturan::where('program', 'guru_ngaji')->where('kode_aturan', 'VAL-01')->first()?->tindakan);
        $this->assertSame(['lama_mengajar_min' => 1, 'murid_min' => 10], ParameterAturan::where('program', 'guru_ngaji')->where('kode_aturan', 'VAL-06')->first()?->nilai);
        $this->assertSame(KatalogAturan::kode(), ParameterAturan::aktif($this->tahun->id, ProgramInsentif::PemulasaranJenazah)->filter->exists->keys()->sort()->values()->all());
    }

    public function test_parameter_aktif_membuang_nonaktif_dan_di_cache_per_tahun(): void
    {
        $aksi = app(AturParameterAturan::class);
        $aksi->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji, 'VAL-01', TindakanAturan::Blokir);
        $aksi->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji, 'VAL-02', TindakanAturan::Nonaktif);

        $aktif = ParameterAturan::aktif($this->tahun->id, ProgramInsentif::GuruNgaji);
        $this->assertEqualsCanonicalizing(array_values(array_diff(KatalogAturan::kode(), ['VAL-02'])), $aktif->keys()->all());
        $this->assertTrue($aktif->get('VAL-01')->exists);
        $this->assertFalse($aktif->get('VAL-03')->exists);
        $this->assertSame(TindakanAturan::Blokir, $aktif->get('VAL-03')->tindakan);

        // Masuk cache: perubahan lewat jalur normal membersihkannya.
        $this->assertTrue(Cache::has("parameter_aturan:baris:{$this->tahun->id}:guru_ngaji"));
        $aksi->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji, 'VAL-02', TindakanAturan::Blokir);
        $this->assertFalse(Cache::has("parameter_aturan:baris:{$this->tahun->id}:guru_ngaji"));
        $this->assertEqualsCanonicalizing(KatalogAturan::kode(), ParameterAturan::aktif($this->tahun->id, ProgramInsentif::GuruNgaji)->keys()->all());
    }

    // --- Jadwal (MD-07) -------------------------------------------------------------------------

    private function jadwal(string $mulai, string $selesai, TahapJadwal $tahap = TahapJadwal::Pendaftaran, ProgramInsentif $p = ProgramInsentif::GuruNgaji): Jadwal
    {
        return app(AturJadwal::class)->jalankan($this->tahun->id, $p, $tahap, Carbon::parse($mulai), Carbon::parse($selesai));
    }

    public function test_jadwal_selesai_harus_setelah_mulai(): void
    {
        foreach ([['2026-12-10 08:00', '2026-12-10 08:00'], ['2026-12-10 08:00', '2026-12-09 08:00']] as [$m, $s]) {
            try {
                $this->jadwal($m, $s);
                $this->fail('harus ditolak');
            } catch (DomainException $e) {
                $this->assertStringContainsString('setelah waktu mulai', $e->getMessage());
            }
        }
    }

    public function test_jadwal_satu_baris_per_tahap_dan_dapat_diubah(): void
    {
        $this->jadwal('2026-12-01 08:00', '2026-12-10 17:00');
        $this->jadwal('2026-12-02 08:00', '2026-12-12 17:00');

        $this->assertSame(1, Jadwal::count());
        $this->assertSame('2026-12-12 17:00:00', Jadwal::first()?->selesai->toDateTimeString());
    }

    public function test_pendaftaran_dalam_jadwal_diterima_di_luar_ditolak(): void
    {
        $this->jadwal('2026-12-10 08:00', '2026-12-20 17:00');
        $periksa = app(PeriksaJadwal::class);

        $periksa->pastikan(ProgramInsentif::GuruNgaji, TahapJadwal::Pendaftaran, Carbon::parse('2026-12-15 12:00'));
        $this->assertTrue($periksa->terbuka(ProgramInsentif::GuruNgaji, TahapJadwal::Pendaftaran, Carbon::parse('2026-12-15 12:00')));

        $this->expectException(DiLuarJadwal::class);
        $this->expectExceptionMessage('belum dibuka');
        $periksa->pastikan(ProgramInsentif::GuruNgaji, TahapJadwal::Pendaftaran, Carbon::parse('2026-12-09 23:59'));
    }

    public function test_setelah_ditutup_ditolak_dengan_pesan_waktu_tutup(): void
    {
        $this->jadwal('2026-12-10 08:00', '2026-12-20 17:00');

        $this->expectException(DiLuarJadwal::class);
        $this->expectExceptionMessage('sudah ditutup');
        app(PeriksaJadwal::class)->pastikan(ProgramInsentif::GuruNgaji, TahapJadwal::Pendaftaran, Carbon::parse('2026-12-20 17:01'));
    }

    public function test_batas_awal_dan_akhir_inklusif(): void
    {
        $this->jadwal('2026-12-10 08:00:00', '2026-12-20 17:00:00');
        $periksa = app(PeriksaJadwal::class);

        $this->assertTrue($periksa->terbuka(ProgramInsentif::GuruNgaji, TahapJadwal::Pendaftaran, Carbon::parse('2026-12-10 08:00:00')));
        $this->assertTrue($periksa->terbuka(ProgramInsentif::GuruNgaji, TahapJadwal::Pendaftaran, Carbon::parse('2026-12-20 17:00:00')));
        $this->assertFalse($periksa->terbuka(ProgramInsentif::GuruNgaji, TahapJadwal::Pendaftaran, Carbon::parse('2026-12-09 23:59:59')));
        $this->assertFalse($periksa->terbuka(ProgramInsentif::GuruNgaji, TahapJadwal::Pendaftaran, Carbon::parse('2026-12-20 17:00:01')));
    }

    public function test_gagal_tertutup_tanpa_jadwal_atau_tanpa_tahun_aktif(): void
    {
        $periksa = app(PeriksaJadwal::class);

        $this->assertFalse($periksa->terbuka(ProgramInsentif::GuruNgaji, TahapJadwal::Pendaftaran));
        try {
            $periksa->pastikan(ProgramInsentif::GuruNgaji, TahapJadwal::Pendaftaran);
            $this->fail('tanpa jadwal harus tertutup');
        } catch (DiLuarJadwal $e) {
            $this->assertStringContainsString('belum ditetapkan', $e->getMessage());
        }

        $this->tahun->update(['aktif' => false]);
        $this->jadwal('2026-12-01 08:00', '2026-12-31 17:00');
        $this->assertFalse($periksa->terbuka(ProgramInsentif::GuruNgaji, TahapJadwal::Pendaftaran, Carbon::parse('2026-12-15')));
        $this->expectException(DiLuarJadwal::class);
        $this->expectExceptionMessage('tahun anggaran aktif');
        $periksa->pastikan(ProgramInsentif::GuruNgaji, TahapJadwal::Pendaftaran, Carbon::parse('2026-12-15'));
    }

    public function test_jadwal_terpisah_per_program_dan_per_tahap(): void
    {
        $this->jadwal('2026-12-01 08:00', '2026-12-31 17:00', TahapJadwal::Pendaftaran, ProgramInsentif::GuruNgaji);
        $periksa = app(PeriksaJadwal::class);
        $saat = Carbon::parse('2026-12-15 12:00');

        $this->assertTrue($periksa->terbuka(ProgramInsentif::GuruNgaji, TahapJadwal::Pendaftaran, $saat));
        $this->assertFalse($periksa->terbuka(ProgramInsentif::PemulasaranJenazah, TahapJadwal::Pendaftaran, $saat));
        $this->assertFalse($periksa->terbuka(ProgramInsentif::GuruNgaji, TahapJadwal::VerifikasiDesa, $saat));
    }

    public function test_jadwal_tahun_anggaran_lain_tidak_berlaku(): void
    {
        $lama = TahunAnggaran::create(['tahun' => 2025]);
        Jadwal::create(['tahun_anggaran_id' => $lama->id, 'program' => 'guru_ngaji', 'tahap' => 'pendaftaran', 'mulai' => Carbon::parse('2026-12-01'), 'selesai' => Carbon::parse('2026-12-31')]);

        $this->assertFalse(app(PeriksaJadwal::class)->terbuka(ProgramInsentif::GuruNgaji, TahapJadwal::Pendaftaran, Carbon::parse('2026-12-15')));
    }

    public function test_batas_akhir_jadwal_harus_berurutan_antartahap(): void
    {
        $this->jadwal('2026-12-01 08:00', '2026-12-20 17:00');

        foreach ([
            fn () => $this->jadwal('2026-12-01 08:00', '2026-12-15 17:00', TahapJadwal::VerifikasiDesa),
            fn () => $this->jadwal('2026-12-01 08:00', '2026-12-19 17:00', TahapJadwal::Klarifikasi),
        ] as $atur) {
            try {
                $atur();
                $this->fail('batas akhir sebelum pendaftaran harus ditolak');
            } catch (DomainException $e) {
                $this->assertStringContainsString('tidak boleh sebelum batas akhir Pendaftaran', $e->getMessage());
            }
        }

        $this->jadwal('2026-12-21 08:00', '2026-12-31 17:00', TahapJadwal::VerifikasiDesa);
        $this->jadwal('2027-01-01 08:00', '2027-01-15 17:00', TahapJadwal::VerifikasiKecamatan);

        try {
            $this->jadwal('2026-12-01 08:00', '2027-01-05 17:00');
            $this->fail('pendaftaran tidak boleh berakhir setelah batas desa');
        } catch (DomainException $e) {
            $this->assertStringContainsString('tidak boleh setelah batas akhir Verifikasi desa', $e->getMessage());
        }

        $this->expectExceptionMessage('tidak boleh sebelum batas akhir Verifikasi kecamatan');
        $this->jadwal('2027-01-02 08:00', '2027-01-10 17:00', TahapJadwal::ValidasiKabupaten);
    }

    public function test_pengaturan_tahun_anggaran_yang_sudah_lewat_tidak_dapat_diubah(): void
    {
        $lama = TahunAnggaran::create(['tahun' => 2025]);
        $desa = DesaKelurahan::firstOrFail();

        foreach ([
            fn () => app(AturJadwal::class)->jalankan($lama->id, ProgramInsentif::GuruNgaji, TahapJadwal::Pendaftaran, Carbon::parse('2025-01-01'), Carbon::parse('2025-01-31')),
            fn () => app(AturKuota::class)->jalankan($desa->id, $lama->id, ProgramInsentif::GuruNgaji, 12),
            fn () => app(AturNominal::class)->jalankan($lama->id, ProgramInsentif::GuruNgaji, 300000),
            fn () => app(AturParameterAturan::class)->jalankan($lama->id, ProgramInsentif::GuruNgaji, 'VAL-01', TindakanAturan::Tandai),
            fn () => app(IsiKuotaBawaan::class)->jalankan($lama->id, ProgramInsentif::GuruNgaji),
        ] as $i => $atur) {
            try {
                $atur();
                $this->fail("aksi {$i} harus ditolak");
            } catch (DomainException $e) {
                $this->assertStringContainsString('sudah lewat', $e->getMessage());
            }
        }

        $berikut = TahunAnggaran::create(['tahun' => 2027]);
        app(AturNominal::class)->jalankan($berikut->id, ProgramInsentif::GuruNgaji, 300000);
        $this->assertSame(1, NominalInsentif::where('tahun_anggaran_id', $berikut->id)->count());
    }

    public function test_sedang_berlangsung_memakai_waktu_sekarang(): void
    {
        $j = $this->jadwal('2026-12-10 08:00', '2026-12-20 17:00');

        $this->travelTo(Carbon::parse('2026-12-15 12:00'));
        $this->assertTrue($j->fresh()?->sedangBerlangsung());

        $this->travelTo(Carbon::parse('2026-12-21 00:00'));
        $this->assertFalse($j->fresh()?->sedangBerlangsung());
    }

    // --- Audit dan akses ------------------------------------------------------------------------

    public function test_semua_pengaturan_tercatat_di_audit(): void
    {
        $this->actingAs($this->admin());
        $this->kuota();
        app(AturNominal::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji, 300000);
        app(AturParameterAturan::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji, 'VAL-01', TindakanAturan::Blokir);
        $this->jadwal('2026-12-01 08:00', '2026-12-31 17:00');
        app(IsiKuotaBawaan::class)->jalankan($this->tahun->id, ProgramInsentif::GuruNgaji);

        $this->assertEqualsCanonicalizing(
            ['pengaturan.kuota', 'pengaturan.nominal', 'pengaturan.parameter_aturan', 'pengaturan.jadwal', 'pengaturan.kuota_bawaan'],
            AuditLog::pluck('aksi')->all(),
        );
    }

    public function test_hanya_pengelola_yang_mengakses_halaman_pengaturan(): void
    {
        foreach ([ManageKuota::class, ManageNominalInsentif::class, ManageParameterAturan::class, ManageJadwal::class] as $halaman) {
            $this->actingAs($this->admin());
            Livewire::test($halaman)->assertSuccessful();

            foreach (['operator_desa', 'kasi_kecamatan', 'camat', 'mui_kecamatan', 'mui_kabupaten', 'pimpinan', 'pemohon'] as $i => $peran) {
                $u = User::factory()->create(['email' => "x{$i}{$halaman}@c.test"]);
                $u->assignRole($peran);
                $this->actingAs($u);
                Livewire::test($halaman)->assertForbidden();
            }
        }
    }

    public function test_pembaca_master_tidak_boleh_mengubah_parameter(): void
    {
        $pembaca = User::factory()->create();
        $pembaca->givePermissionTo('lihat-master');

        $this->assertTrue($pembaca->can('viewAny', ParameterAturan::class));
        $this->assertFalse($pembaca->can('create', ParameterAturan::class));
        $this->assertFalse($this->admin()->can('delete', new ParameterAturan));
    }

    // --- Antarmuka ------------------------------------------------------------------------------

    public function test_form_mengatur_kuota_nominal_parameter_jadwal(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(ManageKuota::class)
            ->callAction('create', ['tahun_anggaran_id' => $this->tahun->id, 'program' => 'guru_ngaji', 'desa_kelurahan_id' => $this->desa->id, 'jumlah' => 12])
            ->assertHasNoActionErrors();
        $this->assertSame(12, Kuota::first()?->jumlah);

        Livewire::test(ManageNominalInsentif::class)
            ->callAction('create', ['tahun_anggaran_id' => $this->tahun->id, 'program' => 'guru_ngaji', 'nominal' => 300000])
            ->assertHasNoActionErrors();
        $this->assertSame(300000, NominalInsentif::first()?->nominal);

        Livewire::test(ManageParameterAturan::class)
            ->callAction('create', ['tahun_anggaran_id' => $this->tahun->id, 'program' => 'guru_ngaji', 'kode_aturan' => 'VAL-04', 'tindakan' => 'blokir', 'nilai' => []])
            ->assertHasNoActionErrors();
        $this->assertSame(TindakanAturan::Blokir, ParameterAturan::first()?->tindakan);

        Livewire::test(ManageJadwal::class)
            ->callAction('create', ['tahun_anggaran_id' => $this->tahun->id, 'program' => 'guru_ngaji', 'tahap' => 'pendaftaran', 'mulai' => '2026-12-01 08:00:00', 'selesai' => '2026-12-31 17:00:00'])
            ->assertHasNoActionErrors();
        $this->assertSame(1, Jadwal::count());
    }

    public function test_form_menolak_kuota_di_bawah_terpilih_dengan_notifikasi(): void
    {
        $this->actingAs($this->admin());
        $k = $this->kuota(12);
        DB::table('kuota')->where('id', $k->id)->update(['terpilih' => 10]);

        Livewire::test(ManageKuota::class)
            ->callAction(TestAction::make('edit')->table($k), data: ['jumlah' => 5])
            ->assertNotified('Tidak dapat disimpan');

        $this->assertSame(12, $k->fresh()?->jumlah);
    }

    public function test_edit_kuota_lewat_tabel_berhasil(): void
    {
        $this->actingAs($this->admin());
        $k = $this->kuota(12);

        Livewire::test(ManageKuota::class)
            ->callAction(TestAction::make('edit')->table($k), data: ['jumlah' => 14])
            ->assertHasNoActionErrors();

        $this->assertSame(14, $k->fresh()?->jumlah);
    }

    public function test_ubah_kuota_massal_dari_tabel(): void
    {
        $this->actingAs($this->admin());
        $desaB = DesaKelurahan::create(['kecamatan_id' => $this->desa->kecamatan_id, 'kode_kemendagri' => '3603012002', 'nama' => 'Desa B', 'jenis' => 'desa']);
        $desaC = DesaKelurahan::create(['kecamatan_id' => $this->desa->kecamatan_id, 'kode_kemendagri' => '3603012003', 'nama' => 'Desa C', 'jenis' => 'desa']);
        $a = $this->kuota(12);
        $b = app(AturKuota::class)->jalankan($desaB->id, $this->tahun->id, ProgramInsentif::GuruNgaji, 12);
        $c = app(AturKuota::class)->jalankan($desaC->id, $this->tahun->id, ProgramInsentif::GuruNgaji, 12);

        Livewire::test(ManageKuota::class)
            ->selectTableRecords([$a->getKey(), $b->getKey()])
            ->callAction(TestAction::make('ubah_kuota_massal')->table()->bulk(), data: ['jumlah' => 20])
            ->assertHasNoActionErrors()
            ->assertNotified('2 kuota diubah');

        $this->assertSame([20, 20, 12], [$a->fresh()?->jumlah, $b->fresh()?->jumlah, $c->fresh()?->jumlah]);
        $this->assertSame(2, AuditLog::where('aksi', 'pengaturan.kuota')->where('data_sesudah->jumlah', 20)->count());
    }

    public function test_ubah_kuota_massal_melewati_baris_yang_tidak_memenuhi_syarat(): void
    {
        $this->actingAs($this->admin());
        $desaB = DesaKelurahan::create(['kecamatan_id' => $this->desa->kecamatan_id, 'kode_kemendagri' => '3603012002', 'nama' => 'Desa B', 'jenis' => 'desa']);
        $a = $this->kuota(12);
        $b = app(AturKuota::class)->jalankan($desaB->id, $this->tahun->id, ProgramInsentif::GuruNgaji, 12);
        $jenazah = $this->kuota(5, ProgramInsentif::PemulasaranJenazah);
        DB::table('kuota')->where('id', $b->id)->update(['terpilih' => 10]);

        Livewire::test(ManageKuota::class)
            ->selectTableRecords([$a->getKey(), $b->getKey()])
            ->callAction(TestAction::make('ubah_kuota_massal')->table()->bulk(), data: ['jumlah' => 8])
            ->assertNotified('1 kuota diubah, 1 tidak dapat diubah');

        $this->assertSame([8, 12], [$a->fresh()?->jumlah, $b->fresh()?->jumlah]);

        $hasil = app(AturKuotaMassal::class)->jalankan(Kuota::whereKey([$a->id, $jenazah->id])->get(), null);

        $this->assertSame(1, $hasil['berhasil']);
        $this->assertCount(1, $hasil['gagal']);
        $this->assertStringContainsString('Desa A (Guru Ngaji)', $hasil['gagal'][0]);
        $this->assertSame([8, null], [$a->fresh()?->jumlah, $jenazah->fresh()?->jumlah]);
    }

    public function test_aksi_isi_kuota_bawaan_dari_panel(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(ManageKuota::class)
            ->callAction('isi_bawaan', ['tahun' => $this->tahun->id, 'program' => 'guru_ngaji'])
            ->assertNotified('1 kuota dibuat');

        $this->assertSame(12, Kuota::first()?->jumlah);
    }

    public function test_aksi_buat_parameter_bawaan_dari_panel(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(ManageParameterAturan::class)
            ->callAction('salin_bawaan', ['tahun' => $this->tahun->id, 'program' => 'pemulasaran_jenazah'])
            ->assertNotified('9 parameter dibuat');

        $this->assertSame(9, ParameterAturan::count());
        $this->assertSame(TindakanAturan::Tandai, ParameterAturan::where('kode_aturan', 'VAL-04')->first()?->tindakan);
    }

    public function test_form_jadwal_menolak_selesai_sebelum_mulai(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(ManageJadwal::class)
            ->callAction('create', ['tahun_anggaran_id' => $this->tahun->id, 'program' => 'guru_ngaji', 'tahap' => 'pendaftaran', 'mulai' => '2026-12-10 08:00:00', 'selesai' => '2026-12-01 08:00:00'])
            ->assertHasActionErrors(['selesai']);

        $this->assertSame(0, Jadwal::count());
    }
}
