<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Akun\Actions\BuatAkunPetugas;
use App\Modules\Akun\Actions\DaftarPemohon;
use App\Modules\Akun\Actions\KelolaOtp;
use App\Modules\Akun\Actions\SimpanBerkasKtp;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Otp;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Akun\Notifications\KodeOtp;
use App\Modules\Akun\Support\BlindIndex;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Notifikasi\Notifications\TindakanMenunggu;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Kecamatan;
use Database\Seeders\PermissionSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** AUTH-06, AUTH-07, US-5.1, US-5.2. */
class PendaftaranPemohonTest extends TestCase
{
    use RefreshDatabase;

    private DesaKelurahan $desa;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
        Notification::fake();
        $this->seed(PermissionSeeder::class);
        $kec = Kecamatan::create(['kode_kemendagri' => '360301', 'nama' => 'Balaraja']);
        $this->desa = DesaKelurahan::create(['kecamatan_id' => $kec->id, 'kode_kemendagri' => '3603012003', 'nama' => 'Cangkudu', 'jenis' => 'desa']);
    }

    private function foto(string $format = 'jpeg', int $w = 2400, int $h = 1500): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, imagecolorallocate($im, 200, 180, 150));
        ob_start();
        match ($format) {
            'png' => imagepng($im),
            'gif' => imagegif($im),
            default => imagejpeg($im),
        };

        return (string) ob_get_clean();
    }

    /** @return array<string, mixed> */
    private function data(array $ganti = []): array
    {
        return array_merge([
            'nik' => '3603011501900001', 'kk' => '3603010202120003', 'nama' => 'Ahmad Fauzi', 'email' => 'ahmad@contoh.test', 'no_ponsel' => '081234567890',
            'desa_kelurahan_id' => $this->desa->id, 'program' => 'guru_ngaji',
            'sandi' => 'KataSandi123', 'sandi_confirmation' => 'KataSandi123', 'setuju' => '1',
        ], $ganti);
    }

    private function daftar(array $ganti = [], ?string $foto = null): User
    {
        return app(DaftarPemohon::class)->jalankan($this->data($ganti), $foto ?? $this->foto());
    }

    // --- pendaftaran ----------------------------------------------------------------------------

    public function test_pendaftaran_membuat_akun_menunggu_otp_dengan_data_terenkripsi(): void
    {
        $u = $this->daftar();

        $this->assertSame(StatusAkun::MenungguOtp, $u->status);
        $this->assertTrue($u->hasRole('pemohon'));
        $this->assertTrue(Hash::check('KataSandi123', $u->password));
        $this->assertNull($u->email_verified_at);

        $p = Pemohon::withoutGlobalScopes()->where('user_id', $u->id)->firstOrFail();
        $this->assertSame('3603011501900001', $p->nik);
        $this->assertSame(BlindIndex::nik('3603011501900001'), $p->nik_hmac);
        $this->assertSame($this->desa->id, $p->desa_kelurahan_id);
        $this->assertSame('guru_ngaji', $p->program->value);

        $mentah = DB::table('pemohon')->where('id', $p->id)->value('nik');
        $this->assertStringNotContainsString('3603011501900001', (string) $mentah, 'NIK terenkripsi di basis data');
        $this->assertSame('360301******0001', $p->nikTersamar());
    }

    public function test_nomor_kk_wajib_16_digit_saat_daftar(): void
    {
        foreach ([null, '', '123', '36030102021200031'] as $kk) {
            try {
                $this->daftar(['kk' => $kk]);
                $this->fail('KK '.var_export($kk, true).' harus ditolak');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('kk', $e->errors());
            }
        }

        $this->assertSame(0, Pemohon::withoutGlobalScopes()->count());
    }

    public function test_nomor_kk_disimpan_terenkripsi_dengan_indeks_hmac(): void
    {
        $u = $this->daftar(['kk' => '3603 0102 0212 0003']);

        $p = Pemohon::withoutGlobalScopes()->where('user_id', $u->id)->firstOrFail();
        $this->assertSame('3603010202120003', $p->kk);
        $this->assertSame(BlindIndex::kk('3603010202120003'), $p->kk_hmac);
        $this->assertStringNotContainsString('3603010202120003', (string) DB::table('pemohon')->where('id', $p->id)->value('kk'));
        $this->assertSame('**** 0003', $p->kkTersamar());
    }

    public function test_nomor_kk_sama_boleh_dipakai_akun_lain(): void
    {
        $this->daftar();
        $this->daftar(['nik' => '3603015501920002', 'email' => 'istri@contoh.test', 'no_ponsel' => '081234567891']);

        $this->assertSame(2, Pemohon::withoutGlobalScopes()->where('kk_hmac', BlindIndex::kk('3603010202120003'))->count());
    }

    public function test_nik_di_luar_kabupaten_tangerang_ditolak_saat_daftar(): void
    {
        try {
            $this->daftar(['nik' => '3671011501900001']);
            $this->fail('awalan bukan 3603');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('3603', $e->errors()['nik'][0]);
        }

        $this->assertSame(0, Pemohon::withoutGlobalScopes()->count());
    }

    public function test_nik_dinormalkan_dari_titik_dan_spasi(): void
    {
        $u = $this->daftar(['nik' => '3603 0115 0190 0001']);

        $this->assertSame('3603011501900001', Pemohon::withoutGlobalScopes()->where('user_id', $u->id)->value('nik'));
    }

    public function test_ktp_disimpan_privat_terkompres_dan_tanpa_exif(): void
    {
        $jpeg = $this->foto();
        $exif = "Exif\0\0RAHASIA-GPS";
        $berExif = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);

        $u = $this->daftar([], $berExif);
        $path = Pemohon::withoutGlobalScopes()->where('user_id', $u->id)->value('ktp_path');

        Storage::disk('private')->assertExists($path);
        $isi = Storage::disk('private')->get($path);
        $this->assertStringNotContainsString('RAHASIA-GPS', $isi);
        $this->assertSame('image/jpeg', (new \finfo(FILEINFO_MIME_TYPE))->buffer($isi));
        $this->assertSame(1600, getimagesizefromstring($isi)[0], 'sisi terpanjang 1.600 px');
        $this->assertMatchesRegularExpression('#^berkas-akun/ktp/[0-9A-Z]{26}\.jpg$#', $path);
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function ktpDitolak(): array
    {
        return ['teks' => ['teks', 'JPEG, PNG, atau WebP'], 'gif' => ['gif', 'JPEG, PNG, atau WebP'], 'php' => ['php', 'JPEG, PNG, atau WebP'], 'kosong' => ['kosong', 'maksimal 5 MB'], 'terpotong' => ['terpotong', 'tidak dapat dibaca']];
    }

    #[DataProvider('ktpDitolak')]
    public function test_foto_ktp_tidak_sah_ditolak_dan_tidak_membuat_akun(string $jenis, string $pesan): void
    {
        $isi = match ($jenis) {
            'teks' => 'bukan gambar', 'gif' => $this->foto('gif', 50, 50), 'php' => '<?php system($_GET[c]);',
            'kosong' => '', 'terpotong' => substr($this->foto(), 0, 300),
        };

        try {
            $this->daftar([], $isi);
            $this->fail('harus ditolak');
        } catch (DomainException $e) {
            $this->assertStringContainsString($pesan, $e->getMessage());
        }

        $this->assertSame(0, User::count());
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_ktp_lebih_dari_5_mb_ditolak(): void
    {
        $this->expectException(DomainException::class);
        app(SimpanBerkasKtp::class)->jalankan(str_repeat('a', SimpanBerkasKtp::MAKS_BYTE + 1));
    }

    // --- data sudah terdaftar (feedback QA No. 9) -------------------------------------------------

    public function test_nik_atau_surel_atau_ponsel_ganda_ditolak_dengan_pesan_per_isian(): void
    {
        $this->daftar();

        foreach ([
            [['email' => 'lain@contoh.test', 'no_ponsel' => '082200000001'], ['nik' => DaftarPemohon::NIK_SUDAH_ADA]],
            [['nik' => '3603011501900002', 'no_ponsel' => '082200000002'], ['email' => DaftarPemohon::SUREL_SUDAH_ADA]],
            [['nik' => '3603011501900003', 'email' => 'baru@contoh.test'], ['no_ponsel' => DaftarPemohon::PONSEL_SUDAH_ADA]],
            [['nik' => '3603011501900004', 'email' => 'AHMAD@Contoh.Test', 'no_ponsel' => ''], ['email' => DaftarPemohon::SUREL_SUDAH_ADA]],
            [['email' => 'x@contoh.test', 'no_ponsel' => '+62 812-3456-7890'], ['nik' => DaftarPemohon::NIK_SUDAH_ADA, 'no_ponsel' => DaftarPemohon::PONSEL_SUDAH_ADA]],
            [[], ['nik' => DaftarPemohon::NIK_SUDAH_ADA, 'email' => DaftarPemohon::SUREL_SUDAH_ADA, 'no_ponsel' => DaftarPemohon::PONSEL_SUDAH_ADA]],
        ] as [$ganti, $harapan]) {
            try {
                $this->daftar($ganti);
                $this->fail('harus ditolak');
            } catch (ValidationException $e) {
                $this->assertSame($harapan, array_map(fn (array $p) => $p[0], $e->errors()));
            }
        }

        $this->assertStringContainsString('Lupa sandi', DaftarPemohon::NIK_SUDAH_ADA);
        $this->assertSame(1, User::count());
    }

    public function test_pendaftaran_tertolak_tidak_menyimpan_foto(): void
    {
        $this->daftar();
        $sebelum = count(Storage::disk('private')->allFiles());

        try {
            $this->daftar(['email' => 'lain@contoh.test', 'no_ponsel' => '082200000001']);
        } catch (ValidationException) {
        }

        $this->assertCount($sebelum, Storage::disk('private')->allFiles());
    }

    // --- validasi isian -------------------------------------------------------------------------

    /** @return array<string, array{0: array<string, mixed>, 1: string}> */
    public static function isianSalah(): array
    {
        return [
            'nik pendek' => [['nik' => '36030115019'], 'nik'],
            'nik berhuruf' => [['nik' => '36030115019000AB'], 'nik'],
            'nik 15 digit' => [['nik' => '360301150190001'], 'nik'],
            'nama kosong' => [['nama' => ''], 'nama'],
            'surel salah' => [['email' => 'bukan-surel'], 'email'],
            'ponsel salah' => [['no_ponsel' => '12ab'], 'no_ponsel'],
            'program salah' => [['program' => 'lainnya'], 'program'],
            'sandi lemah' => [['sandi' => 'abc', 'sandi_confirmation' => 'abc'], 'sandi'],
            'sandi tanpa angka' => [['sandi' => 'KataSandiPanjang', 'sandi_confirmation' => 'KataSandiPanjang'], 'sandi'],
            'konfirmasi beda' => [['sandi_confirmation' => 'Lain12345678'], 'sandi'],
            'tanpa persetujuan' => [['setuju' => null], 'setuju'],
        ];
    }

    #[DataProvider('isianSalah')]
    public function test_isian_tidak_sah_ditolak_per_kolom(array $ganti, string $kolom): void
    {
        try {
            $this->daftar($ganti);
            $this->fail('harus ditolak');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($kolom, $e->errors());
        }

        $this->assertSame(0, User::count());
    }

    public function test_desa_nonaktif_atau_tidak_ada_ditolak(): void
    {
        foreach ([99999, $this->desa->id] as $i => $id) {
            if ($i === 1) {
                $this->desa->update(['aktif' => false]);
            }

            try {
                $this->daftar(['desa_kelurahan_id' => $id]);
                $this->fail('harus ditolak');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('desa_kelurahan_id', $e->errors());
            }
        }
    }

    public function test_ponsel_opsional(): void
    {
        $u = $this->daftar(['no_ponsel' => '']);

        $this->assertNull($u->no_ponsel);
    }

    public function test_ponsel_dinormalkan(): void
    {
        $u = $this->daftar(['no_ponsel' => '+62 812-3456-7890']);

        $this->assertSame('08123456789'.'0', $u->no_ponsel);
    }

    public function test_pendaftaran_tercatat_di_audit_tanpa_nik_terbuka(): void
    {
        $this->daftar();

        $log = AuditLog::where('aksi', 'akun.daftar')->firstOrFail();
        $this->assertSame('[disamarkan]', $log->data_sesudah['nik']);
        $this->assertStringNotContainsString('3603011501900001', (string) json_encode($log->toArray()));
    }

    // --- OTP ------------------------------------------------------------------------------------

    private function kodeTerkirim(User $u): string
    {
        $kode = null;
        Notification::assertSentTo($u, KodeOtp::class, function (KodeOtp $n) use (&$kode) {
            $kode = (new \ReflectionProperty($n, 'kode'))->getValue($n);

            return true;
        });

        return (string) $kode;
    }

    public function test_otp_6_digit_dikirim_lewat_antrean_notifikasi_dan_disimpan_berhash(): void
    {
        $u = $this->daftar();
        app(KelolaOtp::class)->kirim($u);

        $kode = $this->kodeTerkirim($u);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $kode);

        $otp = Otp::firstOrFail();
        $this->assertNotSame($kode, $otp->kode_hash);
        $this->assertTrue(Hash::check($kode, $otp->kode_hash));
        $this->assertSame(BlindIndex::surel('ahmad@contoh.test'), $otp->tujuan_hmac);
        $this->assertSame('notifikasi', (new KodeOtp('1', 10))->queue);
        $this->assertEqualsWithDelta(10, now()->diffInMinutes($otp->kedaluwarsa_pada, false), 1);
    }

    public function test_kode_benar_memajukan_status_dan_menghapus_otp(): void
    {
        $u = $this->daftar();
        $kelola = app(KelolaOtp::class);
        $kelola->kirim($u);

        $kelola->verifikasi($u, $this->kodeTerkirim($u));

        $this->assertSame(StatusAkun::MenungguVerifikasi, $u->fresh()->status);
        $this->assertNotNull($u->fresh()->email_verified_at);
        $this->assertSame(0, Otp::count());
        $this->assertTrue($u->fresh()->status->bolehMasuk(), 'boleh masuk menyiapkan draf (AUTH-11)');
    }

    public function test_operator_desa_diberi_tahu_setelah_otp_terverifikasi(): void
    {
        $operator = app(BuatAkunPetugas::class)->jalankan(['nama' => 'Operator', 'email' => 'op@contoh.test', 'peran' => 'operator_desa', 'wilayah_id' => $this->desa->id]);
        $operator->forceFill(['status' => StatusAkun::Aktif])->save();
        $u = $this->daftar();
        $kelola = app(KelolaOtp::class);
        $kelola->kirim($u);

        $kelola->verifikasi($u, $this->kodeTerkirim($u));

        Notification::assertSentTo($operator, TindakanMenunggu::class, fn (TindakanMenunggu $n) => $n->judul === 'Akun pemohon menunggu verifikasi' && $n->tautan === '/app/verifikasi-akun');
    }

    public function test_kode_salah_menambah_percobaan_dan_terkunci_setelah_5(): void
    {
        $u = $this->daftar();
        $kelola = app(KelolaOtp::class);
        $kelola->kirim($u);
        $benar = $this->kodeTerkirim($u);
        $salah = $benar === '000000' ? '111111' : '000000';

        for ($i = 1; $i <= 5; $i++) {
            try {
                $kelola->verifikasi($u, $salah);
                $this->fail('harus ditolak');
            } catch (DomainException $e) {
                $this->assertStringContainsString($i < 5 ? 'Sisa percobaan: '.(5 - $i) : 'Terlalu banyak percobaan', $e->getMessage());
            }
        }

        try {
            $kelola->verifikasi($u, $benar); // kode benar pun ditolak setelah terkunci
            $this->fail('harus terkunci');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Terlalu banyak percobaan', $e->getMessage());
        }

        $this->assertSame(StatusAkun::MenungguOtp, $u->fresh()->status);
        $this->assertSame(5, Otp::firstOrFail()->percobaan, 'percobaan harus tersimpan di basis data (bukan ter-rollback)');
    }

    public function test_otp_kedaluwarsa_setelah_10_menit(): void
    {
        $u = $this->daftar();
        $kelola = app(KelolaOtp::class);
        $kelola->kirim($u);
        $kode = $this->kodeTerkirim($u);

        $this->travel(11)->minutes();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('kedaluwarsa');
        $kelola->verifikasi($u, $kode);
    }

    public function test_kirim_ulang_paling_banyak_tiga_kali_per_jam(): void
    {
        $u = $this->daftar();
        $kelola = app(KelolaOtp::class);
        $kelola->kirim($u);

        foreach (range(1, 3) as $_) {
            $this->travel(61)->seconds();
            $kelola->kirimUlang($u);
        }

        $this->travel(61)->seconds();
        try {
            $kelola->kirimUlang($u);
            $this->fail('batas per jam');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Batas kirim ulang', $e->getMessage());
        }
        Notification::assertSentToTimes($u, KodeOtp::class, 4);

        $this->travel(1)->hours();
        $kelola->kirimUlang($u);
        Notification::assertSentToTimes($u, KodeOtp::class, 5);
    }

    public function test_kirim_ulang_baru_boleh_setelah_60_detik_dan_membatalkan_kode_lama(): void
    {
        $u = $this->daftar();
        $kelola = app(KelolaOtp::class);
        $kelola->kirim($u);
        $lama = $this->kodeTerkirim($u);

        $this->assertGreaterThan(0, $kelola->tungguKirimUlang($u));
        try {
            $kelola->kirimUlang($u);
            $this->fail('terlalu cepat');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Tunggu', $e->getMessage());
        }

        $this->travel(61)->seconds();
        $this->assertSame(0, $kelola->tungguKirimUlang($u));
        $kelola->kirimUlang($u);

        $this->assertSame(1, Otp::count(), 'kode lama diganti');
        $baru = null;
        Notification::assertSentToTimes($u, KodeOtp::class, 2);
        Notification::assertSentTo($u, KodeOtp::class, function (KodeOtp $n) use (&$baru) {
            $baru = (new \ReflectionProperty($n, 'kode'))->getValue($n);

            return true;
        });

        if ($baru !== $lama) {
            try {
                $kelola->verifikasi($u, $lama);
                $this->fail('kode lama harus tidak berlaku');
            } catch (DomainException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_otp_hanya_untuk_akun_menunggu_otp(): void
    {
        $u = $this->daftar();
        $u->forceFill(['status' => StatusAkun::Terverifikasi])->save();

        foreach ([fn () => app(KelolaOtp::class)->kirimUlang($u), fn () => app(KelolaOtp::class)->verifikasi($u, '123456')] as $coba) {
            try {
                $coba();
                $this->fail('harus ditolak');
            } catch (DomainException $e) {
                $this->assertStringContainsString('tidak sedang menunggu', $e->getMessage());
            }
        }
    }

    public function test_otp_pengguna_lain_tidak_bisa_dipakai(): void
    {
        $a = $this->daftar();
        $b = $this->daftar(['nik' => '3603011501900009', 'email' => 'budi@contoh.test', 'no_ponsel' => '085500000000']);
        $kelola = app(KelolaOtp::class);
        $kelola->kirim($a);
        $kelola->kirim($b);
        $kodeA = null;
        Notification::assertSentTo($a, KodeOtp::class, function (KodeOtp $n) use (&$kodeA) {
            $kodeA = (new \ReflectionProperty($n, 'kode'))->getValue($n);

            return true;
        });

        try {
            $kelola->verifikasi($b, (string) $kodeA);
            $this->assertSame(StatusAkun::MenungguOtp, $b->fresh()->status);
        } catch (DomainException) {
            $this->assertSame(StatusAkun::MenungguOtp, $b->fresh()->status);
        }
    }

    public function test_pembersihan_otp_menghapus_hanya_yang_kedaluwarsa(): void
    {
        $u = $this->daftar();
        app(KelolaOtp::class)->kirim($u);
        Otp::create(['tujuan_hmac' => 'lama', 'kanal' => 'surel', 'kode_hash' => 'x', 'kedaluwarsa_pada' => now()->subHour()]);

        $this->artisan('otp:bersihkan')->expectsOutputToContain('1 OTP kedaluwarsa dihapus')->assertSuccessful();

        $this->assertSame(1, Otp::count());
    }

    public function test_blind_index_butuh_kunci(): void
    {
        config(['simbintal.blind_index_key' => '']);

        $this->expectException(\RuntimeException::class);
        BlindIndex::nik('3603011501900001');
    }

    /** Tes lain memakai Storage::fake('private'), yang menutupi disk yang belum dikonfigurasi (pernah terjadi). */
    public function test_disk_private_terkonfigurasi_di_luar_public_dan_tidak_disajikan(): void
    {
        $disk = config('filesystems.disks.private');

        $this->assertIsArray($disk, "disk 'private' harus ada di config/filesystems.php");
        $this->assertSame('local', $disk['driver']);
        $this->assertFalse($disk['serve']);
        $this->assertSame('private', $disk['visibility']);
        $this->assertStringStartsNotWith(public_path(), $disk['root']);
        $this->assertStringStartsNotWith(storage_path('app/public'), $disk['root']);
        $this->assertTrue($disk['throw'], 'kegagalan menulis berkas pribadi tidak boleh diam-diam');
    }
}
