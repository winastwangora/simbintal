<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Akun\Support\BlindIndex;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Usulan\Filament\Resources\ImporPenerimaResource\Pages\ListImporPenerima;
use App\Modules\Usulan\Impor\ProsesImporPenerima;
use App\Modules\Usulan\Jobs\ImporPenerimaJob;
use App\Modules\Usulan\Models\ImporPenerima;
use App\Modules\Usulan\Models\PenerimaTahunLalu;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Kecamatan;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** BPMN 01.3: impor penerima tahun lalu dengan laporan anomali. */
class ImporPenerimaTest extends TestCase
{
    use RefreshDatabase;

    private const KEPALA = ['tahun', 'program', 'nik', 'nama', 'kode_desa', 'nominal'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(PermissionSeeder::class);
        $kec = Kecamatan::create(['kode_kemendagri' => '360301', 'nama' => 'Balaraja']);
        DesaKelurahan::create(['kecamatan_id' => $kec->id, 'kode_kemendagri' => '3603012003', 'nama' => 'Cangkudu', 'jenis' => 'desa']);
    }

    /** @param  list<list<string>>  $baris */
    private function impor(array $baris, array $kepala = self::KEPALA): ImporPenerima
    {
        Storage::disk('local')->put('impor-penerima/uji.csv', implode("\n", array_map(fn ($b) => implode(',', $b), [$kepala, ...$baris])));
        $impor = ImporPenerima::create(['nama_berkas' => 'uji.csv', 'path' => 'impor-penerima/uji.csv']);
        (new ImporPenerimaJob($impor))->handle(app(ProsesImporPenerima::class));

        return $impor->fresh();
    }

    public function test_baris_sah_dimuat_dan_anomali_dilaporkan_tanpa_nik_terbuka(): void
    {
        $impor = $this->impor([
            ['2026', 'guru_ngaji', '3603011501900001', 'Ahmad', '3603012003', '3600000'],
            ['2026', 'guru_ngaji', '3671011501900002', 'Format salah', '3603012003', ''],
            ['2026', 'guru_ngaji', '3603011501900003', 'Desa tidak dikenal', '3603019999', ''],
            ['2026', 'guru_ngaji', '3603011501900001', 'Ganda', '3603012003', ''],
            ['2026', 'marbot', '3603011501900004', 'Program salah', '3603012003', ''],
        ]);

        $this->assertSame('selesai', $impor->status);
        $this->assertSame([5, 1, 4], [$impor->total, $impor->berhasil, $impor->jumlahAnomali()]);
        $pesan = collect($impor->anomali)->pluck('pesan')->implode(' | ');
        foreach (['Format NIK salah', 'tidak dikenal', 'Data ganda', 'Program harus'] as $p) {
            $this->assertStringContainsString($p, $pesan);
        }
        $this->assertStringNotContainsString('3603011501900003', json_encode($impor->anomali));
        $this->assertSame('360301******0003', $impor->anomali[1]['nik']);

        $p = PenerimaTahunLalu::firstOrFail();
        $this->assertSame(BlindIndex::nik('3603011501900001'), $p->nik_hmac);
        $this->assertSame(3600000, $p->nominal);
        $this->assertTrue(AuditLog::where('aksi', 'penerima_tahun_lalu.impor')->exists());
    }

    public function test_impor_ulang_memperbarui_tanpa_menggandakan_dan_kolom_wajib_diperiksa(): void
    {
        $this->impor([['2026', 'guru_ngaji', '3603011501900001', 'Ahmad', '3603012003', '']]);
        $this->impor([['2026', 'guru_ngaji', '3603011501900001', 'Ahmad Fauzi', '3603012003', '3600000']]);

        $this->assertSame(1, PenerimaTahunLalu::count());
        $this->assertSame('Ahmad Fauzi', PenerimaTahunLalu::firstOrFail()->nama);

        $gagal = $this->impor([['2026', 'guru_ngaji', 'Ahmad']], ['tahun', 'program', 'nama']);
        $this->assertSame('gagal', $gagal->status);
        $this->assertStringContainsString('nik', (string) $gagal->pesan_galat);
    }

    public function test_panel_mengunggah_ke_antrean_berat_dan_menyediakan_templat(): void
    {
        Queue::fake();
        $admin = User::factory()->create();
        $admin->assignRole('admin_kesra');
        $this->actingAs($admin);

        Livewire::test(ListImporPenerima::class)
            ->callAction('impor', ['berkas' => UploadedFile::fake()->createWithContent('penerima.csv', implode(',', self::KEPALA))])
            ->assertHasNoActionErrors()
            ->assertNotified('Impor dimulai');
        Queue::assertPushedOn('berat', ImporPenerimaJob::class);
        Livewire::test(ListImporPenerima::class)->callAction('templat')->assertFileDownloaded('templat-impor-penerima.xlsx');

        $pemohon = User::factory()->create();
        $pemohon->assignRole('pemohon');
        $this->assertFalse($pemohon->can('viewAny', ImporPenerima::class));
    }
}
