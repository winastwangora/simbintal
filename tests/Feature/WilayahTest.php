<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Validasi\Support\KatalogAturan;
use App\Modules\Wilayah\Actions\AktifkanTahunAnggaran;
use App\Modules\Wilayah\Actions\HapusWilayah;
use App\Modules\Wilayah\Actions\SimpanDesaKelurahan;
use App\Modules\Wilayah\Actions\SimpanKecamatan;
use App\Modules\Wilayah\Enums\JenisWilayah;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Filament\Resources\DesaKelurahanResource\Pages\CreateDesaKelurahan;
use App\Modules\Wilayah\Filament\Resources\KecamatanResource\Pages\CreateKecamatan;
use App\Modules\Wilayah\Filament\Resources\KecamatanResource\Pages\ListKecamatan;
use App\Modules\Wilayah\Filament\Resources\TahunAnggaranResource\Pages\CreateTahunAnggaran;
use App\Modules\Wilayah\Filament\Resources\TahunAnggaranResource\Pages\ListTahunAnggaran;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Kecamatan;
use App\Modules\Wilayah\Models\TahunAnggaran;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\WilayahDemoSeeder;
use DomainException;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** MD-01, MD-02. */
class WilayahTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    private function admin(): User
    {
        $u = User::factory()->create();
        $u->assignRole('admin_kesra');

        return $u;
    }

    private function kecamatan(string $kode = '360301', string $nama = 'Kec A'): Kecamatan
    {
        return app(SimpanKecamatan::class)->jalankan(['kode_kemendagri' => $kode, 'nama' => $nama]);
    }

    private function desa(Kecamatan $k, string $kode = '3603012001', string $jenis = 'desa'): DesaKelurahan
    {
        return app(SimpanDesaKelurahan::class)->jalankan([
            'kecamatan_id' => $k->id, 'kode_kemendagri' => $kode, 'nama' => 'Desa '.$kode, 'jenis' => $jenis,
        ]);
    }

    public function test_seeder_demo_menghasilkan_komposisi_wilayah_prd(): void
    {
        $this->seed(WilayahDemoSeeder::class);

        $this->assertSame(29, Kecamatan::count());
        $this->assertSame(274, DesaKelurahan::count());
        $this->assertSame(246, DesaKelurahan::where('jenis', JenisWilayah::Desa->value)->count());
        $this->assertSame(28, DesaKelurahan::where('jenis', JenisWilayah::Kelurahan->value)->count());
        $this->assertSame(274, DesaKelurahan::distinct()->count('kode_kemendagri'));
        $this->assertSame(2026, TahunAnggaran::aktif()?->tahun);

        $this->assertTrue(DesaKelurahan::with('kecamatan')->get()->every(
            fn (DesaKelurahan $d) => str_starts_with($d->kode_kemendagri, $d->kecamatan->kode_kemendagri),
        ));
    }

    public function test_seeder_idempoten(): void
    {
        $this->seed(WilayahDemoSeeder::class);
        $this->seed(WilayahDemoSeeder::class);

        $this->assertSame(29, Kecamatan::count());
        $this->assertSame(274, DesaKelurahan::count());
        $this->assertSame(1, TahunAnggaran::count());
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function kodeKecamatanSalah(): array
    {
        return [
            'terlalu pendek' => ['3603', '6 digit'],
            'bukan angka' => ['36A301', '6 digit'],
            'bertitik' => ['36.03.01', '6 digit'],
        ];
    }

    #[DataProvider('kodeKecamatanSalah')]
    public function test_kode_kecamatan_harus_6_digit(string $kode, string $pesan): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage($pesan);

        $this->kecamatan($kode);
    }

    public function test_kode_kecamatan_unik(): void
    {
        $this->kecamatan('360301');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('sudah dipakai');
        $this->kecamatan('360301', 'Kembar');
    }

    public function test_kode_desa_wajib_diawali_kode_kecamatan_dan_unik(): void
    {
        $k = $this->kecamatan();
        $this->desa($k);

        foreach ([
            ['3603022001', 'tidak diawali'],
            ['36030120', '10 digit'],
            ['3603012001', 'sudah dipakai'],
        ] as [$kode, $pesan]) {
            try {
                $this->desa($k, $kode);
                $this->fail("{$kode} harus ditolak");
            } catch (DomainException $e) {
                $this->assertStringContainsString($pesan, $e->getMessage());
            }
        }

        $this->assertSame(1, DesaKelurahan::count());
    }

    public function test_koordinat_harus_berpasangan_dan_sah(): void
    {
        $k = $this->kecamatan();
        $simpan = app(SimpanDesaKelurahan::class);
        $dasar = ['kecamatan_id' => $k->id, 'kode_kemendagri' => '3603012001', 'nama' => 'D', 'jenis' => 'desa'];

        foreach ([['latitude' => -6.2], ['latitude' => 95, 'longitude' => 106], ['latitude' => -6, 'longitude' => 200]] as $koordinat) {
            try {
                $simpan->jalankan($dasar + $koordinat);
                $this->fail('koordinat harus ditolak');
            } catch (DomainException) {
                $this->assertSame(0, DesaKelurahan::count());
            }
        }

        $d = $simpan->jalankan($dasar + ['latitude' => -6.2, 'longitude' => 106.6]);
        $this->assertEqualsWithDelta(-6.2, (float) $d->fresh()?->latitude, 0.0000001);
        $this->assertEqualsWithDelta(106.6, (float) $d->fresh()?->longitude, 0.0000001);
    }

    public function test_wilayah_yang_dipakai_tidak_dapat_dihapus_tetapi_dinonaktifkan(): void
    {
        $k = $this->kecamatan();
        $d = $this->desa($k);

        // Kecamatan berisi desa: dipakai.
        try {
            app(HapusWilayah::class)->jalankan($k);
            $this->fail('kecamatan berisi desa tidak boleh dihapus');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Nonaktifkan', $e->getMessage());
        }
        $this->assertDatabaseHas('kecamatan', ['id' => $k->id]);

        // Boleh dinonaktifkan.
        app(SimpanKecamatan::class)->jalankan(['kode_kemendagri' => '360301', 'nama' => 'Kec A', 'aktif' => false], $k);
        $this->assertFalse($k->fresh()->aktif);

        // Desa yang tidak dipakai apa pun boleh dihapus, lalu kecamatan kosong ikut bisa.
        app(HapusWilayah::class)->jalankan($d);
        app(HapusWilayah::class)->jalankan($k->fresh());
        $this->assertDatabaseCount('kecamatan', 0);
    }

    public function test_kode_kecamatan_yang_dipakai_tidak_dapat_diubah(): void
    {
        $k = $this->kecamatan();
        $this->desa($k);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('tidak dapat diubah');
        app(SimpanKecamatan::class)->jalankan(['kode_kemendagri' => '360302', 'nama' => 'Kec A'], $k);
    }

    public function test_hanya_satu_tahun_anggaran_aktif(): void
    {
        $aksi = app(AktifkanTahunAnggaran::class);
        $a = $aksi->buat(2026);
        $b = $aksi->buat(2027);

        $aksi->jalankan($a);
        $this->assertSame(2026, TahunAnggaran::aktif()?->tahun);

        $aksi->jalankan($b);
        $this->assertSame(2027, TahunAnggaran::aktif()?->tahun);
        $this->assertSame(1, TahunAnggaran::where('aktif', true)->count());
        $this->assertFalse($a->fresh()->aktif);
    }

    public function test_basis_data_menolak_dua_tahun_aktif(): void
    {
        $aksi = app(AktifkanTahunAnggaran::class);
        $aksi->jalankan($aksi->buat(2026));
        $kedua = $aksi->buat(2027);

        // Lewati model/aksi: indeks unik harus tetap menolak.
        $this->expectException(QueryException::class);
        DB::table('tahun_anggaran')->where('id', $kedua->id)->update(['aktif' => true, 'aktif_unik' => 1]);
    }

    public function test_tahun_anggaran_tidak_boleh_ganda_atau_tidak_wajar(): void
    {
        $aksi = app(AktifkanTahunAnggaran::class);
        $aksi->buat(2026);

        foreach ([2026, 1999, 2101] as $tahun) {
            try {
                $aksi->buat($tahun);
                $this->fail("{$tahun} harus ditolak");
            } catch (DomainException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(1, TahunAnggaran::count());
    }

    public function test_perubahan_tercatat_di_audit(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $k = $this->kecamatan();
        app(SimpanKecamatan::class)->jalankan(['kode_kemendagri' => '360301', 'nama' => 'Nama Baru'], $k);
        $aksi = app(AktifkanTahunAnggaran::class);
        $aksi->jalankan($aksi->buat(2026));

        $this->assertEqualsCanonicalizing(
            ['wilayah.kecamatan.buat', 'wilayah.kecamatan.ubah', 'wilayah.tahun_anggaran.buat', 'wilayah.tahun_anggaran.aktifkan'],
            AuditLog::where('aksi', '!=', 'pengaturan.parameter_aturan')->pluck('aksi')->all(),
        );
        $this->assertSame(count(KatalogAturan::kode()) * count(ProgramInsentif::cases()), AuditLog::where('aksi', 'pengaturan.parameter_aturan')->count());

        $ubah = AuditLog::where('aksi', 'wilayah.kecamatan.ubah')->firstOrFail();
        $this->assertSame($admin->id, $ubah->user_id);
        $this->assertSame('Kec A', $ubah->data_sebelum['nama']);
        $this->assertSame('Nama Baru', $ubah->data_sesudah['nama']);
    }

    public function test_audit_menyamarkan_atribut_sensitif(): void
    {
        $log = app(CatatAudit::class)->jalankan('uji', null, ['nik' => '3603010101010001', 'nama' => 'Budi'], ['password' => 'rahasia', 'nama' => 'Budi']);

        $this->assertSame('[disamarkan]', $log->data_sebelum['nik']);
        $this->assertSame('[disamarkan]', $log->data_sesudah['password']);
        $this->assertSame('Budi', $log->data_sebelum['nama']);
        $this->assertStringNotContainsString('3603010101010001', (string) json_encode(AuditLog::first()?->toArray()));
    }

    public function test_admin_membuat_kecamatan_dan_desa_lewat_form(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateKecamatan::class)
            ->fillForm(['kode_kemendagri' => '360301', 'nama' => 'Kecamatan Satu', 'aktif' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $k = Kecamatan::firstOrFail();

        Livewire::test(CreateDesaKelurahan::class)
            ->fillForm(['kecamatan_id' => $k->id, 'kode_kemendagri' => '3603012001', 'nama' => 'Desa Satu', 'jenis' => 'desa'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(1, DesaKelurahan::count());
    }

    public function test_form_menolak_kode_salah_dengan_notifikasi(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateKecamatan::class)
            ->fillForm(['kode_kemendagri' => '12', 'nama' => 'X'])
            ->call('create')
            ->assertNotified('Gagal menyimpan');

        $this->assertSame(0, Kecamatan::count());
    }

    public function test_form_tahun_anggaran_dan_aksi_aktifkan(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateTahunAnggaran::class)->fillForm(['tahun' => 2026])->call('create')->assertHasNoFormErrors();
        Livewire::test(CreateTahunAnggaran::class)->fillForm(['tahun' => 2027])->call('create')->assertHasNoFormErrors();

        $t = TahunAnggaran::where('tahun', 2027)->firstOrFail();

        Livewire::test(ListTahunAnggaran::class)
            ->callAction(TestAction::make('aktifkan')->table($t))
            ->assertNotified();

        $this->assertSame(2027, TahunAnggaran::aktif()?->tahun);
    }

    public function test_hanya_pemegang_izin_master_yang_dapat_mengelola(): void
    {
        $k = $this->kecamatan();

        $pembaca = User::factory()->create();
        $pembaca->givePermissionTo('lihat-master');

        $this->assertTrue($pembaca->can('viewAny', Kecamatan::class));
        $this->assertFalse($pembaca->can('create', Kecamatan::class));
        $this->assertFalse($pembaca->can('update', $k));
        $this->assertFalse($pembaca->can('delete', $k));

        $this->actingAs($pembaca);
        Livewire::test(ListKecamatan::class)->assertSuccessful();

        foreach (['operator_desa', 'kasi_kecamatan', 'pemohon', 'pimpinan'] as $role) {
            $u = User::factory()->create();
            $u->assignRole($role);
            $this->actingAs($u);
            Livewire::test(ListKecamatan::class)->assertForbidden();
        }
    }

    public function test_policy_menolak_hapus_wilayah_terpakai_dan_tahun_aktif(): void
    {
        $admin = $this->admin();
        $k = $this->kecamatan();
        $this->desa($k);
        $aksi = app(AktifkanTahunAnggaran::class);
        $aktif = $aksi->jalankan($aksi->buat(2026));
        $lain = $aksi->buat(2027);

        $this->assertFalse($admin->can('delete', $k));
        $this->assertFalse($admin->can('delete', $aktif));
        $this->assertTrue($admin->can('delete', $lain));
    }
}
