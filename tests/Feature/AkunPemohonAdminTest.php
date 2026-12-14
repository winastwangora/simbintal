<?php

namespace Tests\Feature;

use App\Filament\Widgets\RingkasanSimbintal;
use App\Models\User;
use App\Modules\Akun\Actions\BuatAkunPetugas;
use App\Modules\Akun\Actions\DaftarPemohon;
use App\Modules\Akun\Actions\HapusAkunMenungguOtp;
use App\Modules\Akun\Actions\PutuskanVerifikasiAkun;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Filament\Resources\AkunPemohonResource\Pages\ListAkunPemohon;
use App\Modules\Akun\Filament\Resources\AkunPemohonResource\Pages\ViewAkunPemohon;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Akun\Notifications\KodeOtp;
use App\Modules\Akun\Notifications\TautanAturUlangSandi;
use App\Modules\Akun\Support\PeranPetugas;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Kecamatan;
use Database\Seeders\PermissionSeeder;
use DomainException;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Feedback QA No. 6: Admin mengelola akun pemohon dan mengetahui jumlahnya. */
class AkunPemohonAdminTest extends TestCase
{
    use RefreshDatabase;

    private DesaKelurahan $desa;

    private DesaKelurahan $desaLain;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
        Notification::fake();
        $this->seed(PermissionSeeder::class);
        $kec = Kecamatan::create(['kode_kemendagri' => '360301', 'nama' => 'Cisauk']);
        $kecLain = Kecamatan::create(['kode_kemendagri' => '360302', 'nama' => 'Balaraja']);
        $this->desa = DesaKelurahan::create(['kecamatan_id' => $kec->id, 'kode_kemendagri' => '3603012001', 'nama' => 'Desa Satu', 'jenis' => 'desa']);
        $this->desaLain = DesaKelurahan::create(['kecamatan_id' => $kecLain->id, 'kode_kemendagri' => '3603022001', 'nama' => 'Desa Dua', 'jenis' => 'desa']);

        $this->admin = User::factory()->create(['email' => 'admin@c.test', 'name' => 'Admin']);
        $this->admin->assignRole('admin_kesra');
        $this->admin->givePermissionTo(PeranPetugas::HAK_TAMBAHAN);
        $this->actingAs($this->admin);
    }

    private function jpeg(): string
    {
        $g = imagecreatetruecolor(800, 500);
        ob_start();
        imagejpeg($g);

        return (string) ob_get_clean();
    }

    private function pemohon(string $nik, string $surel, StatusAkun $status = StatusAkun::Terverifikasi, ?DesaKelurahan $desa = null, string $program = 'guru_ngaji'): User
    {
        $u = app(DaftarPemohon::class)->jalankan([
            'nik' => $nik, 'kk' => '36030102021200'.substr($nik, -2), 'nama' => 'Pemohon '.substr($nik, -2), 'email' => $surel,
            'desa_kelurahan_id' => ($desa ?? $this->desa)->id, 'program' => $program,
            'sandi' => 'KataSandi123', 'sandi_confirmation' => 'KataSandi123', 'setuju' => '1',
        ], $this->jpeg());
        $u->forceFill(['status' => $status, 'email_verified_at' => $status === StatusAkun::MenungguOtp ? null : now()])->save();

        return $u;
    }

    public function test_daftar_hanya_akun_pemohon_dengan_jumlah_per_status(): void
    {
        $otp = $this->pemohon('3603011501900001', 'a@c.test', StatusAkun::MenungguOtp);
        $tunggu = $this->pemohon('3603011501900002', 'b@c.test', StatusAkun::MenungguVerifikasi);
        $ok = $this->pemohon('3603011501900003', 'c@c.test');
        $petugas = app(BuatAkunPetugas::class)->jalankan(['nama' => 'Operator', 'email' => 'op@c.test', 'peran' => 'operator_desa', 'wilayah_id' => $this->desa->id]);

        $halaman = Livewire::test(ListAkunPemohon::class)
            ->assertCanSeeTableRecords([$otp, $tunggu, $ok])
            ->assertCanNotSeeTableRecords([$petugas, $this->admin]);

        $tab = $halaman->instance()->getTabs();
        $this->assertEquals(3, $tab['semua']->getBadge());
        $this->assertEquals(1, $tab['menunggu_otp']->getBadge());
        $this->assertEquals(1, $tab['terverifikasi']->getBadge());

        $halaman->set('activeTab', 'terverifikasi')->assertCanSeeTableRecords([$ok])->assertCanNotSeeTableRecords([$otp, $tunggu]);
        Livewire::test(RingkasanSimbintal::class)->assertSee('Akun pemohon terdaftar')->assertSee('1 terverifikasi, 1 menunggu verifikasi kontak');
    }

    public function test_nik_tersamar_dan_dapat_dicari_dengan_nik_lengkap_atau_nama(): void
    {
        $a = $this->pemohon('3603011501900001', 'a@c.test');
        $b = $this->pemohon('3603011501900002', 'b@c.test');

        Livewire::test(ListAkunPemohon::class)
            ->assertSee('360301******0001')->assertDontSee('3603011501900001')
            ->searchTable('3603011501900002')->assertCanSeeTableRecords([$b])->assertCanNotSeeTableRecords([$a])
            ->searchTable('Pemohon 01')->assertCanSeeTableRecords([$a])->assertCanNotSeeTableRecords([$b]);
    }

    public function test_filter_program_dan_kecamatan(): void
    {
        $gn = $this->pemohon('3603011501900001', 'a@c.test');
        $pj = $this->pemohon('3603011501900002', 'b@c.test', program: 'pemulasaran_jenazah');
        $lain = $this->pemohon('3603011501900003', 'c@c.test', desa: $this->desaLain);

        Livewire::test(ListAkunPemohon::class)
            ->filterTable('program', 'pemulasaran_jenazah')->assertCanSeeTableRecords([$pj])->assertCanNotSeeTableRecords([$gn, $lain])
            ->resetTableFilters()
            ->filterTable('kecamatan', $this->desaLain->kecamatan_id)->assertCanSeeTableRecords([$lain])->assertCanNotSeeTableRecords([$gn, $pj]);
    }

    public function test_detail_menampilkan_data_tersamar_dan_riwayat_verifikasi_desa(): void
    {
        $u = $this->pemohon('3603011501900001', 'a@c.test', StatusAkun::MenungguVerifikasi);
        $op = app(BuatAkunPetugas::class)->jalankan(['nama' => 'Operator', 'email' => 'op@c.test', 'peran' => 'operator_desa', 'wilayah_id' => $this->desa->id]);
        app(PutuskanVerifikasiAkun::class)->jalankan(Pemohon::withoutGlobalScopes()->where('user_id', $u->id)->firstOrFail(), 'perlu_perbaikan', 'Foto KTP buram', $op);

        Livewire::test(ViewAkunPemohon::class, ['record' => $u->ulid])->assertSuccessful()
            ->assertSee('360301******0001')->assertSee('**** 0001')->assertDontSee('3603011501900001')
            ->assertSee('Desa Satu')->assertSee('Guru Ngaji')->assertSee('Perlu perbaikan')->assertSee('Foto KTP buram');
    }

    public function test_nonaktifkan_wajib_alasan_dan_aktifkan_kembali_ke_status_semula(): void
    {
        $ok = $this->pemohon('3603011501900001', 'a@c.test');
        $otp = $this->pemohon('3603011501900002', 'b@c.test', StatusAkun::MenungguOtp);

        Livewire::test(ListAkunPemohon::class)
            ->callAction(TestAction::make('nonaktifkan')->table($ok), ['alasan' => ''])
            ->assertHasFormErrors(['alasan']);
        $this->assertSame(StatusAkun::Terverifikasi, $ok->fresh()->status);

        foreach ([$ok, $otp] as $u) {
            Livewire::test(ListAkunPemohon::class)->callAction(TestAction::make('nonaktifkan')->table($u), ['alasan' => 'Akun ganda milik orang yang sama']);
            $this->assertSame(StatusAkun::Nonaktif, $u->fresh()->status);
            Livewire::test(ListAkunPemohon::class)->callAction(TestAction::make('aktifkan_kembali')->table($u->fresh()));
        }

        $this->assertSame(StatusAkun::Terverifikasi, $ok->fresh()->status);
        $this->assertSame(StatusAkun::MenungguOtp, $otp->fresh()->status);
        $this->assertSame('Akun ganda milik orang yang sama', AuditLog::where('aksi', 'akun.nonaktifkan')->where('user_id', $this->admin->id)->firstOrFail()->data_sesudah['alasan']);
    }

    public function test_kirim_ulang_kode_otp_hanya_untuk_akun_menunggu_otp(): void
    {
        $otp = $this->pemohon('3603011501900001', 'a@c.test', StatusAkun::MenungguOtp);
        $ok = $this->pemohon('3603011501900002', 'b@c.test');

        Livewire::test(ListAkunPemohon::class)
            ->assertActionHidden(TestAction::make('kirim_ulang_otp')->table($ok))
            ->callAction(TestAction::make('kirim_ulang_otp')->table($otp));

        Notification::assertSentTo($otp, KodeOtp::class);
        $this->assertTrue(AuditLog::where('aksi', 'akun.kirim_ulang_otp')->where('user_id', $this->admin->id)->exists());
    }

    public function test_ubah_kontak_lalu_kode_otp_dikirim_ke_surel_baru(): void
    {
        $otp = $this->pemohon('3603011501900001', 'salah@c.test', StatusAkun::MenungguOtp);
        $lain = $this->pemohon('3603011501900002', 'b@c.test');

        Livewire::test(ListAkunPemohon::class)
            ->callAction(TestAction::make('ubah_kontak')->table($otp), ['email' => 'b@c.test', 'no_ponsel' => null]);
        $this->assertSame('salah@c.test', $otp->fresh()->email);

        Livewire::test(ListAkunPemohon::class)
            ->callAction(TestAction::make('ubah_kontak')->table($otp), ['email' => 'benar@c.test', 'no_ponsel' => '081234567899']);

        $this->assertSame('benar@c.test', $otp->fresh()->email);
        $this->assertSame('Pemohon 01', $otp->fresh()->name);
        Notification::assertSentTo($otp->fresh(), KodeOtp::class);
        $this->assertSame('b@c.test', $lain->fresh()->email);
    }

    public function test_tautan_atur_ulang_sandi_dan_cabut_sesi(): void
    {
        $ok = $this->pemohon('3603011501900001', 'a@c.test');
        $otp = $this->pemohon('3603011501900002', 'b@c.test', StatusAkun::MenungguOtp);
        $versi = (int) $ok->fresh()->versi_sesi;

        $ditolak = $this->pemohon('3603011501900003', 'c@c.test', StatusAkun::Ditolak);

        Livewire::test(ListAkunPemohon::class)
            ->assertActionHidden(TestAction::make('atur_ulang_sandi')->table($ditolak))
            ->callAction(TestAction::make('atur_ulang_sandi')->table($ok))
            ->callAction(TestAction::make('atur_ulang_sandi')->table($otp))
            ->callAction(TestAction::make('cabut_sesi')->table($ok));

        Notification::assertSentTo($ok, TautanAturUlangSandi::class);
        Notification::assertSentTo($otp, TautanAturUlangSandi::class);
        $this->assertSame($versi + 1, (int) $ok->fresh()->versi_sesi);
        $this->assertTrue(AuditLog::where('aksi', 'akun.cabut_sesi')->where('user_id', $this->admin->id)->exists());
    }

    public function test_hapus_akun_menunggu_otp_agar_dapat_daftar_ulang(): void
    {
        config(['session.driver' => 'database']);
        $otp = $this->pemohon('3603011501900001', 'a@c.test', StatusAkun::MenungguOtp);
        $ok = $this->pemohon('3603011501900002', 'b@c.test');
        $ktp = Pemohon::withoutGlobalScopes()->where('user_id', $otp->id)->value('ktp_path');
        DB::table('sessions')->insert(['id' => 'sesi-otp', 'user_id' => $otp->id, 'payload' => '', 'last_activity' => time()]);
        Storage::disk('private')->assertExists($ktp);

        Livewire::test(ListAkunPemohon::class)
            ->assertActionHidden(TestAction::make('hapus_menunggu_otp')->table($ok))
            ->callAction(TestAction::make('hapus_menunggu_otp')->table($otp))
            ->assertNotified('Akun dihapus');

        $this->assertNull(User::find($otp->id));
        $this->assertFalse(Pemohon::withoutGlobalScopes()->where('user_id', $otp->id)->exists());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $otp->id)->count());
        Storage::disk('private')->assertMissing($ktp);
        $this->assertNotNull(User::find($ok->id));

        $audit = AuditLog::where('aksi', 'akun.hapus_menunggu_otp')->sole();
        $this->assertSame($this->admin->id, $audit->user_id);
        $this->assertStringNotContainsString('3603011501900001', json_encode($audit->data_sebelum));

        $baru = $this->pemohon('3603011501900001', 'a@c.test', StatusAkun::MenungguOtp);
        $this->assertNotSame($otp->id, $baru->id);
    }

    public function test_hapus_akun_dari_halaman_detail_kembali_ke_daftar(): void
    {
        $otp = $this->pemohon('3603011501900001', 'a@c.test', StatusAkun::MenungguOtp);

        Livewire::test(ViewAkunPemohon::class, ['record' => $otp->ulid])
            ->callAction('hapus_menunggu_otp')
            ->assertRedirect(ListAkunPemohon::getUrl());

        $this->assertNull(User::find($otp->id));
    }

    public function test_hapus_akun_ditolak_bila_bukan_pemohon_menunggu_otp(): void
    {
        $ok = $this->pemohon('3603011501900001', 'a@c.test');
        $otp = $this->pemohon('3603011501900002', 'b@c.test', StatusAkun::MenungguOtp);
        $petugas = User::factory()->create(['email' => 'petugas@c.test']);
        $petugas->forceFill(['status' => StatusAkun::MenungguOtp])->save();

        foreach ([$ok, $petugas] as $u) {
            try {
                app(HapusAkunMenungguOtp::class)->jalankan($u, $this->admin);
                $this->fail('harus ditolak');
            } catch (DomainException) {
            }
            $this->assertNotNull(User::find($u->id));
        }

        $this->assertFalse($this->admin->can('hapusMenungguOtp', $ok));
        $this->assertTrue($this->admin->can('hapusMenungguOtp', $otp));
        $this->assertFalse($this->admin->can('delete', $otp));
    }

    public function test_tanpa_hak_kelola_akun_tidak_dapat_membuka_akun_pemohon(): void
    {
        $u = $this->pemohon('3603011501900001', 'a@c.test');
        $this->admin->revokePermissionTo('kelola-akun');

        Livewire::test(ListAkunPemohon::class)->assertForbidden();
        Livewire::test(ViewAkunPemohon::class, ['record' => $u->ulid])->assertForbidden();
    }
}
