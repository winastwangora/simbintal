<?php

namespace Tests\Feature;

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Cadangan\Support\EnkripsiBerkas;
use App\Modules\Cadangan\Support\PengelolaCadangan;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** E13: cadangan terenkripsi, retensi, dan uji pemulihan. */
class CadanganTest extends TestCase
{
    use RefreshDatabase;

    private string $akar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->akar = sys_get_temp_dir().'/cadtest_'.bin2hex(random_bytes(6));
        mkdir($this->akar.'/cad', 0700, true);
        config([
            'filesystems.disks.cadangan.root' => $this->akar.'/cad',
            'simbintal.cadangan.kunci' => base64_encode(random_bytes(32)),
        ]);
        app('filesystem')->forgetDisk('cadangan');
        Storage::fake('private');
        Storage::disk('private')->put('ktp/a.jpg', 'RAHASIA-ISI-BERKAS');
        Storage::disk('private')->put('sk/1/v1/lampiran.pdf', '%PDF-uji');
        $db = $this->akar.'/uji.sqlite';
        file_put_contents($db, 'SQLite format 3'.str_repeat("\0", 100).'RAHASIA-ISI-DB');
        config(['database.connections.uji' => ['driver' => 'sqlite', 'database' => $db], 'simbintal.cadangan.koneksi' => 'uji']);
    }

    protected function tearDown(): void
    {
        $this->hapus($this->akar);
        parent::tearDown();
    }

    private function hapus(string $d): void
    {
        foreach (glob($d.'/{,.}*', GLOB_BRACE) ?: [] as $f) {
            if (basename($f) === '.' || basename($f) === '..') {
                continue;
            }
            is_dir($f) ? $this->hapus($f) : @unlink($f);
        }
        @rmdir($d);
    }

    private function pengelola(): PengelolaCadangan
    {
        return app(PengelolaCadangan::class);
    }

    public function test_cadangan_dibuat_terenkripsi_dengan_manifest(): void
    {
        $m = $this->pengelola()->buat();

        $this->assertSame('sqlite', $m['driver']);
        $this->assertSame(2, $m['berkas']);
        $disk = $this->pengelola()->disk();
        $disk->assertExists("{$m['nama']}.zip.enc");
        $disk->assertExists("{$m['nama']}.json");
        $enc = (string) $disk->get("{$m['nama']}.zip.enc");
        $this->assertSame(hash('sha256', $enc), $m['sha256']);
        $this->assertStringNotContainsString('RAHASIA-ISI', $enc);
        $this->assertStringNotContainsString('PK', substr($enc, 0, 2));
    }

    public function test_uji_pemulihan_lolos_untuk_cadangan_utuh(): void
    {
        $m = $this->pengelola()->buat();

        $this->assertSame($m['nama'], $this->pengelola()->uji()['nama']);
        $this->assertSame($m['nama'], $this->pengelola()->uji($m['nama'])['nama']);
    }

    public function test_cadangan_yang_diubah_gagal_uji(): void
    {
        $m = $this->pengelola()->buat();
        $path = $this->akar.'/cad/'.$m['nama'].'.zip.enc';
        $isi = (string) file_get_contents($path);
        file_put_contents($path, substr($isi, 0, 100).chr(ord($isi[100]) ^ 1).substr($isi, 101));

        $this->expectExceptionMessage('Checksum');
        $this->pengelola()->uji();
    }

    public function test_cadangan_terpotong_dengan_manifest_cocok_tetap_gagal(): void
    {
        $m = $this->pengelola()->buat();
        $path = $this->akar.'/cad/'.$m['nama'].'.zip.enc';
        $isi = (string) file_get_contents($path);
        file_put_contents($path, substr($isi, 0, -10));
        $manifest = json_decode((string) file_get_contents($this->akar.'/cad/'.$m['nama'].'.json'), true);
        $manifest['sha256'] = hash_file('sha256', $path);
        file_put_contents($this->akar.'/cad/'.$m['nama'].'.json', json_encode($manifest));

        $this->expectException(DomainException::class);
        $this->pengelola()->uji();
    }

    public function test_kunci_salah_gagal_dekripsi(): void
    {
        $this->pengelola()->buat();
        config(['simbintal.cadangan.kunci' => base64_encode(random_bytes(32))]);

        $this->expectExceptionMessage('rusak atau kunci salah');
        $this->pengelola()->uji();
    }

    public function test_tanpa_kunci_cadangan_ditolak_dan_dicatat(): void
    {
        config(['simbintal.cadangan.kunci' => null]);

        $this->artisan('cadangan:buat')->assertFailed();
        $this->assertTrue(AuditLog::where('aksi', 'cadangan.gagal')->exists());
        $this->assertSame([], $this->pengelola()->daftar());
    }

    public function test_kunci_pendek_tidak_diterima(): void
    {
        $this->expectException(DomainException::class);
        EnkripsiBerkas::kunci(base64_encode('pendek'));
    }

    public function test_perintah_buat_dan_uji_mencatat_audit(): void
    {
        $this->artisan('cadangan:buat')->assertSuccessful();
        $this->artisan('cadangan:uji')->assertSuccessful();

        $this->assertTrue(AuditLog::where('aksi', 'cadangan.buat')->exists());
        $this->assertTrue(AuditLog::where('aksi', 'cadangan.uji')->exists());
    }

    public function test_uji_tanpa_cadangan_gagal(): void
    {
        $this->artisan('cadangan:uji')->assertFailed();
        $this->assertTrue(AuditLog::where('aksi', 'cadangan.uji_gagal')->exists());
    }

    private function umurkan(string $nama, int $hari): void
    {
        $f = $this->akar.'/cad/'.$nama.'.json';
        $m = json_decode((string) file_get_contents($f), true);
        $m['waktu'] = now()->subDays($hari)->toIso8601String();
        file_put_contents($f, json_encode($m));
    }

    public function test_retensi_menghapus_yang_lama_dan_mempertahankan_terbaru(): void
    {
        $a = $this->pengelola()->buat();
        sleep(1);
        $b = $this->pengelola()->buat();
        sleep(1);
        $c = $this->pengelola()->buat();
        $this->umurkan($a['nama'], 45);
        $this->umurkan($b['nama'], 31);

        $this->assertSame(2, $this->pengelola()->bersihkan());
        $this->assertSame([$c['nama']], array_column($this->pengelola()->daftar(), 'nama'));
        $this->pengelola()->disk()->assertMissing("{$a['nama']}.zip.enc");
    }

    public function test_cadangan_di_dalam_retensi_dipertahankan(): void
    {
        $a = $this->pengelola()->buat();
        sleep(1);
        $b = $this->pengelola()->buat();
        $this->umurkan($a['nama'], 29);

        $this->assertSame(0, $this->pengelola()->bersihkan());
        $this->assertCount(2, $this->pengelola()->daftar());
        $this->assertSame($b['nama'], $this->pengelola()->daftar()[0]['nama']);
    }

    public function test_cadangan_terbaru_tidak_pernah_dihapus_meski_kedaluwarsa(): void
    {
        $a = $this->pengelola()->buat();
        $this->umurkan($a['nama'], 90);

        $this->assertSame(0, $this->pengelola()->bersihkan());
        $this->assertCount(1, $this->pengelola()->daftar());
    }

    public function test_ekstrak_untuk_pemulihan_manual(): void
    {
        $m = $this->pengelola()->buat();
        $tujuan = $this->akar.'/pulih';
        $this->artisan('cadangan:pulihkan', ['nama' => $m['nama'], 'tujuan' => $tujuan])->assertSuccessful();

        $this->assertFileExists($tujuan.'/db.sqlite');
        $this->assertSame('RAHASIA-ISI-BERKAS', file_get_contents($tujuan.'/berkas/ktp/a.jpg'));
        $this->artisan('cadangan:pulihkan', ['nama' => $m['nama'], 'tujuan' => $tujuan])->assertFailed();
    }

    private function dumpPalsu(string $isi): \Closure
    {
        return function ($proses) use ($isi) {
            foreach ((array) $proses->command as $a) {
                if (str_starts_with((string) $a, '--result-file=')) {
                    file_put_contents(substr((string) $a, 14), $isi);
                }
            }

            return Process::result();
        };
    }

    public function test_cadangan_mysql_memakai_mysqldump_tanpa_sandi_di_argumen(): void
    {
        config(['simbintal.cadangan.koneksi' => 'mysql', 'database.connections.mysql.password' => 'sandi-rahasia-db', 'database.connections.mysql.host' => 'db.internal']);
        Process::fake(['*' => $this->dumpPalsu("-- dump\nCREATE TABLE `users` (id int);\n")]);

        $m = $this->pengelola()->buat();

        $this->assertSame('mysql', $m['driver']);
        Process::assertRan(fn ($p) => str_contains(implode(' ', (array) $p->command), 'db.internal') && ! str_contains(implode(' ', (array) $p->command), 'sandi-rahasia-db') && ($p->environment['MYSQL_PWD'] ?? null) === 'sandi-rahasia-db');
        $this->assertSame($m['nama'], $this->pengelola()->uji()['nama']);
    }

    public function test_mysqldump_gagal_membatalkan_cadangan(): void
    {
        config(['simbintal.cadangan.koneksi' => 'mysql']);
        Process::fake(['*' => Process::result(errorOutput: 'Access denied', exitCode: 2)]);

        try {
            $this->pengelola()->buat();
            $this->fail('harus gagal');
        } catch (DomainException $e) {
            $this->assertStringContainsString('mysqldump gagal', $e->getMessage());
            $this->assertSame([], $this->pengelola()->daftar());
        }
    }

    public function test_dump_mysql_tanpa_create_table_tidak_lolos_uji(): void
    {
        config(['simbintal.cadangan.koneksi' => 'mysql']);
        Process::fake(['*' => $this->dumpPalsu('-- kosong')]);
        $this->pengelola()->buat();

        $this->expectExceptionMessage('tidak valid');
        $this->pengelola()->uji();
    }

    public function test_jumlah_berkas_tidak_cocok_manifest_gagal_uji(): void
    {
        $m = $this->pengelola()->buat();
        $f = $this->akar.'/cad/'.$m['nama'].'.json';
        $d = json_decode((string) file_get_contents($f), true);
        $d['berkas'] = 7;
        file_put_contents($f, json_encode($d));

        $this->expectExceptionMessage('tidak cocok');
        $this->pengelola()->uji();
    }

    public function test_pemotongan_tepat_di_batas_potongan_terdeteksi(): void
    {
        Storage::disk('private')->put('besar.bin', random_bytes(2_500_000));
        $m = $this->pengelola()->buat();
        $path = $this->akar.'/cad/'.$m['nama'].'.zip.enc';
        $h = fopen($path, 'rb');
        $isi = (string) fread($h, 24);
        $potongan = [];
        while (! feof($h) && ($n = fread($h, 4)) !== '' && $n !== false) {
            $panjang = unpack('N', $n)[1];
            $potongan[] = $n.fread($h, $panjang);
        }
        fclose($h);
        $this->assertGreaterThan(2, count($potongan));
        file_put_contents($path, $isi.implode('', array_slice($potongan, 0, -1)));
        $manifest = json_decode((string) file_get_contents($this->akar.'/cad/'.$m['nama'].'.json'), true);
        $manifest['sha256'] = hash_file('sha256', $path);
        file_put_contents($this->akar.'/cad/'.$m['nama'].'.json', json_encode($manifest));

        $this->expectExceptionMessage('terpotong');
        $this->pengelola()->uji();
    }

    public function test_jam_jadwal_cadangan(): void
    {
        $ekspresi = collect(Schedule::events())->filter(fn ($e) => str_contains((string) $e->command, 'cadangan:'))
            ->mapWithKeys(fn ($e) => [trim(explode('cadangan:', (string) $e->command)[1]) => $e->expression])->all();

        $this->assertSame('0 2 * * *', $ekspresi['buat']);
        $this->assertSame('0 3 * * *', $ekspresi['bersihkan']);
        $this->assertSame('0 4 * * 0', $ekspresi['uji']);
    }

    public function test_jadwal_harian_terdaftar(): void
    {
        $perintah = collect(Schedule::events())->map(fn ($e) => $e->command)->implode("\n");

        foreach (['cadangan:buat', 'cadangan:bersihkan', 'cadangan:uji'] as $p) {
            $this->assertStringContainsString($p, $perintah);
        }
    }
}
