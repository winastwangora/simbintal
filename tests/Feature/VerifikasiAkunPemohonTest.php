<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Akun\Actions\AjukanUlangAkun;
use App\Modules\Akun\Actions\BuatAkunPetugas;
use App\Modules\Akun\Actions\DaftarPemohon;
use App\Modules\Akun\Actions\PutuskanVerifikasiAkun;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Akun\Models\VerifikasiAkun;
use App\Modules\Akun\Notifications\AkunDiputuskan;
use App\Modules\Akun\Notifications\PengingatVerifikasiAkun;
use App\Modules\Akun\Support\BlindIndex;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Kecamatan;
use Database\Seeders\PermissionSeeder;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** US-5.4, US-5.5, AUTH-11, US-1.6, SEC-05, O-13. */
class VerifikasiAkunPemohonTest extends TestCase
{
    use RefreshDatabase;

    private DesaKelurahan $desaA;

    private DesaKelurahan $desaB;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
        Notification::fake();
        $this->seed(PermissionSeeder::class);
        $kec = Kecamatan::create(['kode_kemendagri' => '360301', 'nama' => 'Balaraja']);
        $this->desaA = DesaKelurahan::create(['kecamatan_id' => $kec->id, 'kode_kemendagri' => '3603012003', 'nama' => 'Cangkudu', 'jenis' => 'desa']);
        $this->desaB = DesaKelurahan::create(['kecamatan_id' => $kec->id, 'kode_kemendagri' => '3603012004', 'nama' => 'Talagasari', 'jenis' => 'desa']);
    }

    private function foto(): string
    {
        $im = imagecreatetruecolor(800, 500);
        ob_start();
        imagejpeg($im);

        return (string) ob_get_clean();
    }

    private function pemohon(DesaKelurahan $desa, string $nik, string $surel, StatusAkun $status = StatusAkun::MenungguVerifikasi): Pemohon
    {
        $u = app(DaftarPemohon::class)->jalankan([
            'nik' => $nik, 'kk' => $nik, 'nama' => 'Pemohon '.$surel, 'email' => $surel, 'desa_kelurahan_id' => $desa->id, 'program' => 'guru_ngaji',
            'sandi' => 'KataSandi123', 'sandi_confirmation' => 'KataSandi123', 'setuju' => '1',
        ], $this->foto());
        $u->forceFill(['status' => $status, 'email_verified_at' => now()])->save();

        return Pemohon::withoutGlobalScopes()->where('user_id', $u->id)->firstOrFail();
    }

    private function operator(DesaKelurahan $desa, string $surel = 'op@contoh.test'): User
    {
        $u = app(BuatAkunPetugas::class)->jalankan(['nama' => 'Operator', 'email' => $surel, 'peran' => 'operator_desa', 'wilayah_id' => $desa->id]);
        $u->forceFill(['status' => StatusAkun::Aktif])->save();

        return $u;
    }

    // --- isolasi wilayah ------------------------------------------------------------------------

    public function test_operator_hanya_melihat_pemohon_desanya(): void
    {
        $a = $this->pemohon($this->desaA, '3603011501900001', 'a@contoh.test');
        $b = $this->pemohon($this->desaB, '3603011501900002', 'b@contoh.test');
        $this->actingAs($this->operator($this->desaA));

        $this->get('/app/verifikasi-akun')->assertOk()->assertSee('Pemohon a@contoh.test')->assertDontSee('Pemohon b@contoh.test');
        $this->get('/app/verifikasi-akun/'.$a->ulid)->assertOk();
        $this->get('/app/verifikasi-akun/'.$b->ulid)->assertNotFound();
    }

    public function test_desa_lain_tidak_dapat_memutuskan_dan_status_tidak_berubah(): void
    {
        $b = $this->pemohon($this->desaB, '3603011501900002', 'b@contoh.test');
        $this->actingAs($this->operator($this->desaA));

        $this->post('/app/verifikasi-akun/'.$b->ulid, ['keputusan' => 'terverifikasi'])->assertNotFound();
        $this->assertSame(StatusAkun::MenungguVerifikasi, $b->pengguna->fresh()->status);
    }

    public function test_aksi_menolak_operator_desa_lain_walau_scope_dilepas(): void
    {
        $b = $this->pemohon($this->desaB, '3603011501900002', 'b@contoh.test');

        $this->expectException(AuthorizationException::class);
        app(PutuskanVerifikasiAkun::class)->jalankan($b, 'terverifikasi', null, $this->operator($this->desaA));
    }

    public function test_peran_lain_tidak_punya_akses(): void
    {
        $p = $this->pemohon($this->desaA, '3603011501900001', 'a@contoh.test');

        foreach (['kasi_kecamatan', 'camat', 'pimpinan', 'mui_kabupaten'] as $i => $peran) {
            $u = app(BuatAkunPetugas::class)->jalankan(['nama' => 'X', 'email' => "x{$i}@contoh.test", 'peran' => $peran, 'wilayah_id' => in_array($peran, ['kasi_kecamatan', 'camat'], true) ? Kecamatan::first()?->id : null]);
            $u->forceFill(['status' => StatusAkun::Aktif])->save();
            // Ditolak: 403 (tanpa izin), 404 (scope fail-closed) atau 302 (wajib 2FA dulu) - tidak pernah 200.
            $this->actingAs($u);
            $this->assertContains($this->get('/app/verifikasi-akun')->getStatusCode(), [302, 403, 404]);
            $this->assertContains($this->get('/app/verifikasi-akun/'.$p->ulid)->getStatusCode(), [302, 403, 404]);
        }

        $pemohon = $p->pengguna;
        $this->actingAs($pemohon)->get('/app/verifikasi-akun')->assertForbidden();
    }

    public function test_pemohon_lain_tidak_dapat_membuka_data_pemohon(): void
    {
        $a = $this->pemohon($this->desaA, '3603011501900001', 'a@contoh.test');
        $b = $this->pemohon($this->desaA, '3603011501900002', 'b@contoh.test');

        $this->assertTrue($a->pengguna->can('view', $a));
        $this->assertFalse($a->pengguna->can('view', $b));
        $this->assertFalse($a->pengguna->can('verifikasi', $a), 'pemohon tidak memverifikasi dirinya sendiri');
    }

    // --- keputusan ------------------------------------------------------------------------------

    public function test_terverifikasi_tanpa_alasan_dan_pemohon_diberi_tahu(): void
    {
        $p = $this->pemohon($this->desaA, '3603011501900001', 'a@contoh.test');
        $op = $this->operator($this->desaA);
        Notification::fake();
        $this->actingAs($op);

        $this->post('/app/verifikasi-akun/'.$p->ulid, ['keputusan' => 'terverifikasi'])->assertRedirect('/app/verifikasi-akun');

        $this->assertSame(StatusAkun::Terverifikasi, $p->pengguna->fresh()->status);
        Notification::assertSentTo($p->pengguna, AkunDiputuskan::class);
        $r = VerifikasiAkun::firstOrFail();
        $this->assertSame($op->id, $r->diverifikasi_oleh);
        $this->assertSame('terverifikasi', $r->keputusan);
        $this->assertNotNull(AuditLog::where('aksi', 'akun.verifikasi')->first());
    }

    public function test_perlu_perbaikan_dan_ditolak_wajib_alasan(): void
    {
        $p = $this->pemohon($this->desaA, '3603011501900001', 'a@contoh.test');
        $this->actingAs($this->operator($this->desaA));

        foreach (['perlu_perbaikan', 'ditolak'] as $k) {
            foreach ([null, '', '   '] as $alasan) {
                $this->post('/app/verifikasi-akun/'.$p->ulid, ['keputusan' => $k, 'catatan' => $alasan])->assertSessionHasErrors('catatan');
            }
        }

        $this->assertSame(StatusAkun::MenungguVerifikasi, $p->pengguna->fresh()->status);
        $this->assertSame(0, VerifikasiAkun::count());

        $this->post('/app/verifikasi-akun/'.$p->ulid, ['keputusan' => 'perlu_perbaikan', 'catatan' => 'Foto KTP buram'])->assertRedirect();
        $this->assertSame(StatusAkun::PerluPerbaikan, $p->pengguna->fresh()->status);
    }

    public function test_keputusan_tidak_dikenal_atau_alasan_terlalu_panjang_ditolak(): void
    {
        $p = $this->pemohon($this->desaA, '3603011501900001', 'a@contoh.test');
        $op = $this->operator($this->desaA);

        foreach ([['x', null], ['ditolak', str_repeat('a', 501)]] as [$k, $c]) {
            try {
                app(PutuskanVerifikasiAkun::class)->jalankan($p, $k, $c, $op);
                $this->fail('harus ditolak');
            } catch (DomainException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_akun_yang_sudah_diputuskan_tidak_dapat_diputuskan_lagi(): void
    {
        $p = $this->pemohon($this->desaA, '3603011501900001', 'a@contoh.test');
        $op = $this->operator($this->desaA);
        app(PutuskanVerifikasiAkun::class)->jalankan($p, 'ditolak', 'Data tidak sesuai', $op);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('sudah diputuskan');
        app(PutuskanVerifikasiAkun::class)->jalankan($p, 'terverifikasi', null, $op);
    }

    public function test_keputusan_ganda_dari_dua_operator_hanya_satu_yang_berhasil(): void
    {
        $p = $this->pemohon($this->desaA, '3603011501900001', 'a@contoh.test');
        $satu = $this->operator($this->desaA, 'op1@contoh.test');
        $dua = $this->operator($this->desaA, 'op2@contoh.test');

        app(PutuskanVerifikasiAkun::class)->jalankan($p, 'terverifikasi', null, $satu);

        try {
            app(PutuskanVerifikasiAkun::class)->jalankan($p, 'ditolak', 'Terlambat', $dua);
            $this->fail('harus ditolak');
        } catch (DomainException) {
            $this->assertSame(1, VerifikasiAkun::count());
            $this->assertSame(StatusAkun::Terverifikasi, $p->pengguna->fresh()->status);
        }
    }

    public function test_tidak_dapat_memutuskan_akun_yang_belum_lolos_otp(): void
    {
        $p = $this->pemohon($this->desaA, '3603011501900001', 'a@contoh.test', StatusAkun::MenungguOtp);

        $this->expectException(DomainException::class);
        app(PutuskanVerifikasiAkun::class)->jalankan($p, 'terverifikasi', null, $this->operator($this->desaA));
    }

    // --- tampilan dan berkas --------------------------------------------------------------------

    public function test_detail_menampilkan_nik_penuh_dan_mencatat_audit_tanpa_nik(): void
    {
        $p = $this->pemohon($this->desaA, '3603011501900001', 'a@contoh.test');
        $this->actingAs($this->operator($this->desaA));

        $this->get('/app/verifikasi-akun/'.$p->ulid)->assertOk()
            ->assertSee('3603011501900001')
            ->assertSee('Foto KTP-el');
        $log = AuditLog::where('aksi', 'akun.lihat_nik')->firstOrFail();
        $this->assertStringNotContainsString('3603011501900001', json_encode($log->getAttributes()));
        // daftar tetap tersamar
        $this->get('/app/verifikasi-akun')->assertDontSee('3603011501900001')->assertSee('360301******0001');
    }

    public function test_foto_ktp_hanya_lewat_tautan_bertanda_tangan_dan_sesi_berwenang(): void
    {
        $a = $this->pemohon($this->desaA, '3603011501900001', 'a@contoh.test');
        $b = $this->pemohon($this->desaB, '3603011501900002', 'b@contoh.test');
        $op = $this->operator($this->desaA);
        $urlA = URL::temporarySignedRoute('berkas.ktp', now()->addMinutes(5), ['pemohon' => $a->ulid]);

        $this->get($urlA)->assertRedirect('/masuk');                              // tamu
        $this->actingAs($op)->get('/berkas/ktp/'.$a->ulid)->assertForbidden();   // tanpa tanda tangan

        $r = $this->actingAs($op)->get($urlA)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertStringContainsString('no-store', (string) $r->headers->get('Cache-Control'));
        $this->assertSame('image/jpeg', (new \finfo(FILEINFO_MIME_TYPE))->buffer($r->streamedContent()));
        $this->assertNotNull(AuditLog::where('aksi', 'akun.lihat_ktp')->first(), 'akses KTP tercatat');

        // Tautan sah milik desa lain: tidak membuka KTP (scope: 404).
        $urlB = URL::temporarySignedRoute('berkas.ktp', now()->addMinutes(5), ['pemohon' => $b->ulid]);
        $this->actingAs($op)->get($urlB)->assertNotFound();
    }

    public function test_tautan_ktp_kedaluwarsa_dan_dipalsukan_ditolak(): void
    {
        $a = $this->pemohon($this->desaA, '3603011501900001', 'a@contoh.test');
        $this->actingAs($this->operator($this->desaA));
        $url = URL::temporarySignedRoute('berkas.ktp', now()->addMinutes(5), ['pemohon' => $a->ulid]);

        $this->get(preg_replace('/signature=[^&]+/', 'signature=palsu', $url))->assertForbidden();

        $this->travel(6)->minutes();
        $this->get($url)->assertForbidden();
    }

    public function test_pemohon_dapat_melihat_ktp_sendiri_dan_tidak_milik_orang_lain(): void
    {
        $a = $this->pemohon($this->desaA, '3603011501900001', 'a@contoh.test');
        $b = $this->pemohon($this->desaA, '3603011501900002', 'b@contoh.test');
        $urlB = URL::temporarySignedRoute('berkas.ktp', now()->addMinutes(5), ['pemohon' => $b->ulid]);
        $urlA = URL::temporarySignedRoute('berkas.ktp', now()->addMinutes(5), ['pemohon' => $a->ulid]);

        $this->actingAs($a->pengguna)->get($urlA)->assertOk();
        $this->actingAs($a->pengguna)->get($urlB)->assertNotFound();
    }

    public function test_daftar_menyaring_menurut_status(): void
    {
        $this->pemohon($this->desaA, '3603011501900001', 'menunggu@contoh.test');
        $this->pemohon($this->desaA, '3603011501900002', 'selesai@contoh.test', StatusAkun::Terverifikasi);
        $this->actingAs($this->operator($this->desaA));

        $this->get('/app/verifikasi-akun')->assertSee('Pemohon menunggu@contoh.test')->assertDontSee('Pemohon selesai@contoh.test');
        $this->get('/app/verifikasi-akun?status=terverifikasi')->assertSee('Pemohon selesai@contoh.test')->assertDontSee('Pemohon menunggu@contoh.test');
        $this->get('/app/verifikasi-akun?status=ngawur')->assertOk()->assertSee('Pemohon menunggu@contoh.test');
    }

    public function test_beranda_operator_menampilkan_jumlah_yang_menunggu_hanya_desanya(): void
    {
        $this->pemohon($this->desaA, '3603011501900001', 'a1@contoh.test');
        $this->pemohon($this->desaA, '3603011501900002', 'a2@contoh.test');
        $this->pemohon($this->desaB, '3603011501900003', 'b1@contoh.test');

        $this->actingAs($this->operator($this->desaA))->get('/app')->assertOk()->assertSee('2 akun menunggu pemeriksaan');
    }

    // --- US-5.5 ---------------------------------------------------------------------------------

    public function test_operator_desa_tidak_punya_izin_membuat_usulan_atau_akun_pemohon(): void
    {
        $op = $this->operator($this->desaA);

        $this->assertFalse($op->can('buat-usulan'));
        $this->assertFalse($op->can('kirim-usulan'));
        $this->assertFalse($op->can('kelola-akun'));
        $this->assertFalse($op->can('create', User::class));
    }

    // --- perbaikan oleh pemohon -----------------------------------------------------------------

    public function test_pemohon_memperbaiki_akun_lalu_kembali_menunggu_dan_ktp_lama_dihapus(): void
    {
        $p = $this->pemohon($this->desaA, '3603011501900001', 'a@contoh.test');
        $op = $this->operator($this->desaA);
        app(PutuskanVerifikasiAkun::class)->jalankan($p, 'perlu_perbaikan', 'Foto KTP buram', $op);
        $lama = $p->fresh()->ktp_path;

        $this->actingAs($p->pengguna->fresh());
        $this->get('/app/akun/perbaiki')->assertOk()->assertSee('Foto KTP buram');
        $this->get('/app')->assertSee('Perbaiki akun');

        $baru = UploadedFile::fake()->image('baru.jpg', 1200, 800);
        $this->post('/app/akun/perbaiki', ['nama' => 'Nama Diperbaiki', 'ktp' => $baru])->assertRedirect('/app');

        $u = $p->pengguna->fresh();
        $this->assertSame(StatusAkun::MenungguVerifikasi, $u->status);
        $this->assertSame('Nama Diperbaiki', $u->name);
        $this->assertNotSame($lama, $p->fresh()->ktp_path);
        Storage::disk('private')->assertMissing($lama);
        Storage::disk('private')->assertExists($p->fresh()->ktp_path);
        $this->assertCount(1, Storage::disk('private')->allFiles(), 'tidak ada berkas yatim');
    }

    public function test_data_akun_tidak_dapat_diubah_setelah_terverifikasi(): void
    {
        $p = $this->pemohon($this->desaA, '3603011501900001', 'a@contoh.test', StatusAkun::Terverifikasi);

        $this->actingAs($p->pengguna)->get('/app/akun/perbaiki')->assertRedirect('/app');
        $this->post('/app/akun/perbaiki', ['nama' => 'Peretas', 'nik' => '3603011501900099'])->assertSessionHasErrors('nama');
        $this->assertNotSame('Peretas', $p->pengguna->fresh()->name);
        $this->assertSame('3603011501900001', $p->fresh()->nik);
    }

    public function test_pemohon_menunggu_verifikasi_dapat_mengubah_nik_dan_kk(): void
    {
        $p = $this->pemohon($this->desaA, '3603011501900001', 'a@contoh.test');
        $this->actingAs($p->pengguna);

        $this->get('/app')->assertSee('Ubah data akun');
        $this->get('/app/akun/perbaiki')->assertOk()->assertSee('Ubah data akun')
            ->assertSee('value="3603011501900001"', false)->assertSee('name="kk"', false);

        $this->post('/app/akun/perbaiki', ['nama' => 'Pemohon A', 'nik' => '3603 0155 0591 0002', 'kk' => '3603010202120005'])->assertRedirect('/app');

        $q = $p->fresh();
        $this->assertSame('3603015505910002', $q->nik);
        $this->assertSame(BlindIndex::nik('3603015505910002'), $q->nik_hmac);
        $this->assertSame('1991-05-15', $q->tanggal_lahir?->format('Y-m-d'));
        $this->assertSame('3603010202120005', $q->kk);
        $this->assertSame(BlindIndex::kk('3603010202120005'), $q->kk_hmac);
        $this->assertSame(StatusAkun::MenungguVerifikasi, $p->pengguna->fresh()->status);

        $audit = AuditLog::where('aksi', 'akun.ubah_data')->firstOrFail();
        $this->assertTrue($audit->data_sesudah['nik_diubah']);
        $this->assertStringNotContainsString('3603015505910002', json_encode($audit->getAttributes()));
    }

    public function test_nik_baru_harus_kabupaten_tangerang_dan_belum_dipakai_akun_lain(): void
    {
        $p = $this->pemohon($this->desaA, '3603011501900001', 'a@contoh.test');
        $this->pemohon($this->desaA, '3603011501900002', 'b@contoh.test');
        $this->actingAs($p->pengguna);

        $this->post('/app/akun/perbaiki', ['nama' => 'Pemohon A', 'nik' => '3671011501900001'])->assertSessionHasErrors('nik');
        $this->post('/app/akun/perbaiki', ['nama' => 'Pemohon A', 'nik' => '3603011501900002'])->assertSessionHasErrors('nik');
        $this->post('/app/akun/perbaiki', ['nama' => 'Pemohon A', 'kk' => '12'])->assertSessionHasErrors('kk');

        $this->assertSame('3603011501900001', $p->fresh()->nik);
    }

    public function test_perbaikan_dengan_ktp_rusak_tidak_mengubah_apa_pun(): void
    {
        $p = $this->pemohon($this->desaA, '3603011501900001', 'a@contoh.test');
        app(PutuskanVerifikasiAkun::class)->jalankan($p, 'perlu_perbaikan', 'Ulangi', $this->operator($this->desaA));
        $lama = $p->fresh()->ktp_path;

        $this->actingAs($p->pengguna->fresh())->post('/app/akun/perbaiki', [
            'nama' => 'Nama Baru', 'ktp' => UploadedFile::fake()->createWithContent('x.jpg', 'bukan gambar'),
        ])->assertSessionHasErrors('ktp');

        $this->assertSame(StatusAkun::PerluPerbaikan, $p->pengguna->fresh()->status);
        $this->assertSame($lama, $p->fresh()->ktp_path);
        Storage::disk('private')->assertExists($lama);
    }

    public function test_perbaikan_tanpa_ktp_baru_mempertahankan_ktp_lama(): void
    {
        $p = $this->pemohon($this->desaA, '3603011501900001', 'a@contoh.test');
        app(PutuskanVerifikasiAkun::class)->jalankan($p, 'perlu_perbaikan', 'Nama salah', $this->operator($this->desaA));
        $lama = $p->fresh()->ktp_path;

        app(AjukanUlangAkun::class)->jalankan($p->pengguna->fresh(), ['nama' => 'Nama Betul'], null);

        $this->assertSame($lama, $p->fresh()->ktp_path);
        Storage::disk('private')->assertExists($lama);
    }

    // --- pengingat O-13 -------------------------------------------------------------------------

    public function test_pengingat_hanya_untuk_akun_menunggu_lebih_dari_3_hari_kerja_ke_operator_desanya(): void
    {
        $lama = $this->pemohon($this->desaA, '3603011501900001', 'lama@contoh.test');
        $baru = $this->pemohon($this->desaA, '3603011501900002', 'baru@contoh.test');
        $lainDesa = $this->pemohon($this->desaB, '3603011501900003', 'lain@contoh.test');
        $opA = $this->operator($this->desaA, 'opa@contoh.test');
        $opB = $this->operator($this->desaB, 'opb@contoh.test');

        $this->travelTo(now()->next('Monday')->setTime(9, 0));
        DB::table('users')->where('id', $lama->user_id)->update(['updated_at' => now()->subWeekdays(5)]);
        DB::table('users')->where('id', $lainDesa->user_id)->update(['updated_at' => now()->subWeekdays(4)]);
        DB::table('users')->where('id', $baru->user_id)->update(['updated_at' => now()->subDay()]);
        Notification::fake();

        $this->artisan('pengingat:verifikasi-akun')->expectsOutputToContain('2 pengingat dikirim')->assertSuccessful();

        Notification::assertSentTo($opA, PengingatVerifikasiAkun::class, fn ($n) => (new \ReflectionProperty($n, 'jumlah'))->getValue($n) === 1);
        Notification::assertSentTo($opB, PengingatVerifikasiAkun::class);
    }

    public function test_pengingat_tidak_mengirim_bila_tidak_ada_yang_menunggu_lama(): void
    {
        $this->pemohon($this->desaA, '3603011501900001', 'baru@contoh.test');
        $this->operator($this->desaA);
        Notification::fake();

        $this->artisan('pengingat:verifikasi-akun')->expectsOutputToContain('0 pengingat dikirim')->assertSuccessful();
        Notification::assertNothingSent();
    }
}
