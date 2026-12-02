<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Wilayah\Enums\JenisWilayah;
use App\Modules\Wilayah\Filament\Resources\ImporWilayahResource;
use App\Modules\Wilayah\Filament\Resources\ImporWilayahResource\Pages\ListImporWilayah;
use App\Modules\Wilayah\Impor\MulaiImporWilayah;
use App\Modules\Wilayah\Impor\ProsesImporWilayah;
use App\Modules\Wilayah\Impor\TemplatWilayah;
use App\Modules\Wilayah\Jobs\ImporWilayahJob;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\ImporWilayah;
use App\Modules\Wilayah\Models\Kecamatan;
use App\Modules\Wilayah\Models\Kuota;
use App\Modules\Wilayah\Models\TahunAnggaran;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/** MD-05 / US-2.6. */
class ImporWilayahTest extends TestCase
{
    use RefreshDatabase;

    private const KEPALA = ['kode_kecamatan', 'nama_kecamatan', 'kode_desa', 'nama_desa', 'jenis', 'latitude', 'longitude'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(PermissionSeeder::class);
    }

    /** @param  list<list<mixed>>  $baris */
    private function csv(array $baris, array $kepala = self::KEPALA): ImporWilayah
    {
        $isi = implode("\n", array_map(fn ($b) => implode(',', $b), [$kepala, ...$baris]));
        Storage::disk('local')->put('impor-wilayah/uji.csv', $isi);

        return app(ProsesImporWilayah::class)->jalankan(ImporWilayah::create(['nama_berkas' => 'uji.csv', 'path' => 'impor-wilayah/uji.csv']));
    }

    /** @param  list<list<mixed>>  $baris */
    private function xlsx(array $baris): ImporWilayah
    {
        $buku = new Spreadsheet;
        $buku->getActiveSheet()->fromArray([self::KEPALA, ...$baris], null, 'A1', true);
        $path = Storage::disk('local')->path('impor-wilayah/uji.xlsx');
        @mkdir(dirname($path), 0777, true);
        (new Xlsx($buku))->save($path);

        return app(ProsesImporWilayah::class)->jalankan(ImporWilayah::create(['nama_berkas' => 'uji.xlsx', 'path' => 'impor-wilayah/uji.xlsx']));
    }

    private function admin(): User
    {
        $u = User::factory()->create();
        $u->assignRole('admin_kesra');

        return $u;
    }

    public function test_data_resmi_kabupaten_tangerang_sesuai_prd_dan_idempoten(): void
    {
        $this->artisan('wilayah:impor', ['berkas' => database_path('data/wilayah-kab-tangerang-2025.csv')])
            ->expectsOutputToContain('274/274 baris; 29 kecamatan baru, 274 desa/kelurahan baru')
            ->assertSuccessful();

        $this->assertSame(29, Kecamatan::count());
        $this->assertSame(274, DesaKelurahan::count());
        $this->assertSame(246, DesaKelurahan::where('jenis', 'desa')->count());
        $this->assertSame(28, DesaKelurahan::where('jenis', 'kelurahan')->count());
        $this->assertSame('Balaraja', DesaKelurahan::where('kode_kemendagri', '3603011001')->value('nama'));
        $this->assertTrue(DesaKelurahan::with('kecamatan')->get()->every(fn (DesaKelurahan $d) => str_starts_with($d->kode_kemendagri, $d->kecamatan->kode_kemendagri)));

        $this->artisan('wilayah:impor', ['berkas' => database_path('data/wilayah-kab-tangerang-2025.csv')])
            ->expectsOutputToContain('0 kecamatan baru, 0 desa/kelurahan baru, 0 diperbarui')
            ->assertSuccessful();
        $this->assertSame(274, DesaKelurahan::count());
    }

    public function test_xlsx_dengan_kode_angka_dan_bertitik(): void
    {
        $impor = $this->xlsx([
            [360301, 'Balaraja', 3603011001, 'Balaraja', '', '', ''],
            ['36.03.01', 'Balaraja', '36.03.01.2003', 'Cangkudu', 'desa', '-6.2', '106.45'],
        ]);

        $this->assertSame('selesai', $impor->status);
        $this->assertSame(2, $impor->berhasil);
        $this->assertSame(JenisWilayah::Kelurahan, DesaKelurahan::where('kode_kemendagri', '3603011001')->first()?->jenis, 'jenis dari kode');
        $this->assertEqualsWithDelta(-6.2, (float) DesaKelurahan::where('kode_kemendagri', '3603012003')->value('latitude'), 0.0001);
    }

    public function test_baris_bermasalah_dicatat_tanpa_membatalkan_baris_lain(): void
    {
        $impor = $this->csv([
            ['360301', 'Balaraja', '3603011001', 'Balaraja', '', '', ''],           // 2 ok
            ['360301', 'Balaraja', '3603011001', 'Kembar', '', '', ''],             // 3 ganda
            ['360301', 'Balaraja', '3603022001', 'Salah Awalan', '', '', ''],       // 4 awalan salah
            ['360301', 'Balaraja', '3603012009', '', '', '', ''],                   // 5 nama kosong
            ['360301', 'Balaraja', '3603012010', 'Jenis Aneh', 'dusun', '', ''],    // 6 jenis
            ['360301', 'Balaraja Lain', '3603012011', 'Beda Nama Kec', '', '', ''], // 7 nama kec tidak konsisten
            ['360301', 'Balaraja', '3603012012', 'Koordinat', '', 'utara', ''],     // 8 koordinat bukan angka
            ['360301', 'Balaraja', '3603012013', 'Setengah', '', '-6.2', ''],       // 9 koordinat tidak berpasangan
            ['3603', 'Pendek', '360301', 'Kode Pendek', '', '', ''],                // 10 kode kecamatan salah
            ['360301', 'Balaraja', '3603012003', 'Cangkudu', 'desa', '', ''],       // 11 ok
        ]);

        $this->assertSame('selesai', $impor->status);
        $this->assertSame(10, $impor->total);
        $this->assertSame(2, $impor->berhasil);
        $this->assertSame([3, 4, 5, 6, 7, 8, 9, 10], array_column($impor->anomali, 'baris'));
        $this->assertStringContainsString('ganda', $impor->anomali[0]['pesan']);
        $this->assertStringContainsString('tidak diawali', $impor->anomali[1]['pesan']);
        $this->assertSame(2, DesaKelurahan::count());
    }

    public function test_kolom_wajib_hilang_membuat_impor_gagal_dengan_pesan(): void
    {
        $impor = $this->csv([['360301', 'Balaraja']], ['kode_kecamatan', 'nama_kecamatan']);

        $this->assertSame('gagal', $impor->status);
        $this->assertStringContainsString('kode_desa', (string) $impor->pesan_galat);
        $this->assertSame(0, Kecamatan::count());
    }

    public function test_berkas_bukan_spreadsheet_gagal_dengan_rapi(): void
    {
        Storage::disk('local')->put('impor-wilayah/rusak.xlsx', 'bukan xlsx');
        $impor = app(ProsesImporWilayah::class)->jalankan(ImporWilayah::create(['nama_berkas' => 'rusak.xlsx', 'path' => 'impor-wilayah/rusak.xlsx']));

        $this->assertSame('gagal', $impor->status);
        $this->assertNotEmpty($impor->pesan_galat);
    }

    public function test_memperbarui_berdasarkan_kode_tanpa_menghapus_atau_mengaktifkan(): void
    {
        $this->csv([
            ['360301', 'Balaraja', '3603011001', 'Balaraja', '', '-6.1', '106.4'],
            ['360301', 'Balaraja', '3603012003', 'Cangkudu', '', '', ''],
        ]);
        DesaKelurahan::where('kode_kemendagri', '3603012003')->update(['aktif' => false]);

        $impor = $this->csv([
            ['360301', 'Balaraja Baru', '3603011001', 'Balaraja Kota', '', '', ''], // koordinat kosong: dipertahankan
        ]);

        $this->assertSame(1, $impor->diperbarui);
        $this->assertSame('Balaraja Baru', Kecamatan::first()?->nama);
        $d = DesaKelurahan::where('kode_kemendagri', '3603011001')->first();
        $this->assertSame('Balaraja Kota', $d?->nama);
        $this->assertEqualsWithDelta(-6.1, (float) $d?->latitude, 0.0001, 'koordinat lama dipertahankan');
        $this->assertSame(2, DesaKelurahan::count(), 'desa yang tidak ada di berkas tidak dihapus');
        $this->assertFalse((bool) DesaKelurahan::where('kode_kemendagri', '3603012003')->value('aktif'), 'status aktif tidak diubah');
    }

    public function test_desa_yang_sudah_dipakai_tidak_dapat_dipindah_kecamatan(): void
    {
        $this->csv([['360301', 'A', '3603012003', 'Cangkudu', '', '', '']]);
        $t = TahunAnggaran::create(['tahun' => 2026, 'aktif' => true]);
        Kuota::create(['desa_kelurahan_id' => DesaKelurahan::first()?->id, 'tahun_anggaran_id' => $t->id, 'program' => 'guru_ngaji', 'jumlah' => 12]);

        // kode sama, nama berubah: boleh
        $impor = $this->csv([['360301', 'A', '3603012003', 'Cangkudu Baru', '', '', '']]);
        $this->assertSame(1, $impor->diperbarui);
        $this->assertSame(0, $impor->jumlahAnomali());
    }

    public function test_mulai_impor_mengirim_job_ke_antrean_berat(): void
    {
        Queue::fake();
        Storage::disk('local')->put('impor-wilayah/a.csv', 'x');

        $impor = app(MulaiImporWilayah::class)->jalankan('impor-wilayah/a.csv', '/jalur/palsu/../a.csv', 1);

        $this->assertSame('a.csv', $impor->nama_berkas, 'nama berkas tanpa jalur');
        $this->assertSame('menunggu', $impor->status);
        Queue::assertPushedOn('berat', ImporWilayahJob::class, fn (ImporWilayahJob $j) => $j->impor->is($impor));
    }

    public function test_job_menjalankan_impor(): void
    {
        Storage::disk('local')->put('impor-wilayah/a.csv', implode("\n", [implode(',', self::KEPALA), '360301,Balaraja,3603011001,Balaraja,,,']));
        $impor = ImporWilayah::create(['nama_berkas' => 'a.csv', 'path' => 'impor-wilayah/a.csv']);

        (new ImporWilayahJob($impor))->handle(app(ProsesImporWilayah::class));

        $this->assertSame('selesai', $impor->fresh()?->status);
        $this->assertSame(1, DesaKelurahan::count());
        $this->assertSame(600, (new ImporWilayahJob($impor))->timeout);
    }

    public function test_impor_tercatat_di_audit(): void
    {
        $this->csv([['360301', 'Balaraja', '3603011001', 'Balaraja', '', '', '']]);

        $log = AuditLog::where('aksi', 'wilayah.impor')->firstOrFail();
        $this->assertSame(1, $log->data_sesudah['berhasil']);
    }

    public function test_templat_xlsx_berisi_kolom_dan_dapat_diimpor_kembali(): void
    {
        $biner = app(TemplatWilayah::class)->buat();
        $path = Storage::disk('local')->path('impor-wilayah/templat.xlsx');
        @mkdir(dirname($path), 0777, true);
        file_put_contents($path, $biner);

        $lembar = IOFactory::load($path)->getSheet(0);
        $this->assertSame(self::KEPALA, $lembar->rangeToArray('A1:G1')[0]);
        $this->assertSame('Petunjuk', IOFactory::load($path)->getSheet(1)->getTitle());

        $impor = app(ProsesImporWilayah::class)->jalankan(ImporWilayah::create(['nama_berkas' => 'templat.xlsx', 'path' => 'impor-wilayah/templat.xlsx']));
        $this->assertSame(2, $impor->berhasil, 'contoh di templat sendiri harus lolos');
    }

    public function test_panel_unggah_mengirim_job_dan_unduh_templat(): void
    {
        Queue::fake();
        $this->actingAs($this->admin());

        Livewire::test(ListImporWilayah::class)
            ->callAction('impor', ['berkas' => UploadedFile::fake()->createWithContent('wilayah.csv', implode(',', self::KEPALA))])
            ->assertHasNoActionErrors()
            ->assertNotified('Impor dimulai');

        $impor = ImporWilayah::firstOrFail();
        $this->assertSame('wilayah.csv', $impor->nama_berkas);
        Storage::disk('local')->assertExists($impor->path);
        Queue::assertPushedOn('berat', ImporWilayahJob::class);

        Livewire::test(ListImporWilayah::class)->callAction('templat')->assertFileDownloaded('templat-impor-wilayah.xlsx');
    }

    public function test_panel_menolak_berkas_bukan_spreadsheet(): void
    {
        Queue::fake();
        $this->actingAs($this->admin());

        Livewire::test(ListImporWilayah::class)
            ->callAction('impor', ['berkas' => UploadedFile::fake()->image('foto.jpg')])
            ->assertHasActionErrors(['berkas']);

        Queue::assertNothingPushed();
    }

    public function test_unduh_laporan_anomali_csv(): void
    {
        $impor = $this->csv([['360301', 'Balaraja', '3603022001', 'Salah', '', '', '']]);

        $isi = ImporWilayahResource::unduhAnomali($impor);
        ob_start();
        $isi->sendContent();
        $csv = (string) ob_get_clean();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('baris,kode_desa,pesan', $csv);
        $this->assertStringContainsString('3603022001', $csv);
    }

    public function test_hak_akses_impor(): void
    {
        $pembaca = User::factory()->create();
        $pembaca->givePermissionTo('lihat-master');
        $this->assertTrue($pembaca->can('viewAny', ImporWilayah::class));
        $this->assertFalse($pembaca->can('create', ImporWilayah::class));

        $this->actingAs($pembaca);
        Livewire::test(ListImporWilayah::class)->assertActionHidden('impor');

        foreach (['operator_desa', 'pemohon', 'camat'] as $peran) {
            $u = User::factory()->create();
            $u->assignRole($peran);
            $this->actingAs($u);
            Livewire::test(ListImporWilayah::class)->assertForbidden();
        }
    }
}
