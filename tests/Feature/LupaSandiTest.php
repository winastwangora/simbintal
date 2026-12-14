<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Akun\Actions\MintaAturUlangSandi;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Notifications\TautanAturUlangSandi;
use App\Modules\Audit\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/** AUTH-05: lupa/atur ulang kata sandi. */
class LupaSandiTest extends TestCase
{
    use RefreshDatabase;

    private function user(StatusAkun $status = StatusAkun::Aktif, string $surel = 'a@contoh.test'): User
    {
        $u = User::factory()->create(['email' => $surel, 'password' => 'KataSandiLama1']);
        $u->forceFill(['status' => $status])->save();

        return $u;
    }

    public function test_halaman_dan_tautan_dari_halaman_masuk(): void
    {
        $this->get('/lupa-sandi')->assertOk()->assertSee('Lupa kata sandi');
        $this->get('/masuk')->assertSee('Lupa kata sandi?');
    }

    public function test_surel_terdaftar_menerima_tautan_dan_respons_sama_dengan_tak_terdaftar(): void
    {
        Notification::fake();
        $u = $this->user();

        $a = $this->post('/lupa-sandi', ['email' => 'a@contoh.test']);
        $b = $this->post('/lupa-sandi', ['email' => 'tidak-ada@contoh.test']);

        $a->assertRedirect('/masuk');
        $b->assertRedirect('/masuk');
        Notification::assertSentTo($u, TautanAturUlangSandi::class);
        Notification::assertCount(1);
        $this->assertNotNull(AuditLog::where('aksi', 'akun.minta_atur_ulang_sandi')->first());
    }

    public function test_pesan_identik_untuk_ada_dan_tidak_ada(): void
    {
        Notification::fake();
        $this->user();

        $this->post('/lupa-sandi', ['email' => 'a@contoh.test'])->assertSessionHas('status', MintaAturUlangSandi::PESAN);
        $this->post('/lupa-sandi', ['email' => 'x@contoh.test'])->assertSessionHas('status', MintaAturUlangSandi::PESAN);
    }

    public function test_akun_tidak_aktif_ditolak_atau_belum_aktivasi_tidak_dikirimi(): void
    {
        Notification::fake();
        foreach ([StatusAkun::Ditolak, StatusAkun::MenungguAktivasi, StatusAkun::Nonaktif] as $i => $st) {
            $this->user($st, "x{$i}@contoh.test");
            $this->post('/lupa-sandi', ['email' => "x{$i}@contoh.test"])->assertRedirect('/masuk');
        }
        Notification::assertNothingSent();
    }

    public function test_akun_menunggu_otp_dapat_atur_ulang_sandi_lalu_masuk_ke_verifikasi(): void
    {
        Notification::fake();
        $u = $this->user(StatusAkun::MenungguOtp);

        $this->post('/lupa-sandi', ['email' => 'a@contoh.test'])->assertRedirect('/masuk');
        Notification::assertSentTo($u, TautanAturUlangSandi::class);

        $token = Password::broker()->createToken($u);
        $this->post('/atur-ulang-sandi', ['token' => $token, 'email' => $u->email, 'sandi' => 'KataSandiBaru9', 'sandi_confirmation' => 'KataSandiBaru9'])
            ->assertRedirect('/masuk')
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('KataSandiBaru9', $u->fresh()->password));
        $this->assertSame(StatusAkun::MenungguOtp, $u->fresh()->status);

        $this->post('/masuk', ['email' => $u->email, 'password' => 'KataSandiBaru9'])->assertRedirect('/verifikasi');
        $this->assertGuest();
    }

    public function test_format_surel_salah_ditolak(): void
    {
        $this->post('/lupa-sandi', ['email' => 'bukan-surel'])->assertSessionHasErrors('email');
    }

    public function test_permintaan_dibatasi_per_ip(): void
    {
        Notification::fake();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/lupa-sandi', ['email' => 'a@contoh.test'])->assertRedirect('/masuk');
        }
        $this->post('/lupa-sandi', ['email' => 'a@contoh.test'])->assertSessionHasErrors('email');
    }

    public function test_atur_ulang_berhasil_mencabut_sesi_dan_token_sekali_pakai(): void
    {
        config(['session.driver' => 'database']);
        $u = $this->user();
        $token = Password::broker()->createToken($u);
        DB::table('sessions')->insert(['id' => 'sesi-lama', 'user_id' => $u->id, 'payload' => '', 'last_activity' => time()]);
        $lama = $u->remember_token;

        $this->get(route('sandi.atur-ulang', ['token' => $token, 'email' => $u->email]))->assertOk();

        $this->post('/atur-ulang-sandi', ['token' => $token, 'email' => $u->email, 'sandi' => 'KataSandiBaru9', 'sandi_confirmation' => 'KataSandiBaru9'])
            ->assertRedirect('/masuk');

        $this->assertTrue(Hash::check('KataSandiBaru9', $u->fresh()->password));
        $this->assertNotSame($lama, $u->fresh()->remember_token);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $u->id)->count());
        $this->assertNotNull(AuditLog::where('aksi', 'akun.atur_ulang_sandi')->first());

        // token tidak bisa dipakai lagi
        $this->post('/atur-ulang-sandi', ['token' => $token, 'email' => $u->email, 'sandi' => 'LainLagi12345', 'sandi_confirmation' => 'LainLagi12345'])
            ->assertSessionHasErrors('sandi');
        $this->assertTrue(Hash::check('KataSandiBaru9', $u->fresh()->password));
    }

    public function test_token_salah_atau_surel_lain_ditolak(): void
    {
        $u = $this->user();
        $lain = $this->user(StatusAkun::Aktif, 'b@contoh.test');
        $token = Password::broker()->createToken($u);

        $this->post('/atur-ulang-sandi', ['token' => 'palsu', 'email' => $u->email, 'sandi' => 'KataSandiBaru9', 'sandi_confirmation' => 'KataSandiBaru9'])->assertSessionHasErrors('sandi');
        $this->post('/atur-ulang-sandi', ['token' => $token, 'email' => $lain->email, 'sandi' => 'KataSandiBaru9', 'sandi_confirmation' => 'KataSandiBaru9'])->assertSessionHasErrors('sandi');

        $this->assertTrue(Hash::check('KataSandiLama1', $u->fresh()->password));
        $this->assertTrue(Hash::check('KataSandiLama1', $lain->fresh()->password));
    }

    public function test_token_kedaluwarsa_ditolak(): void
    {
        $u = $this->user();
        $token = Password::broker()->createToken($u);
        $this->travel(61)->minutes();

        $this->post('/atur-ulang-sandi', ['token' => $token, 'email' => $u->email, 'sandi' => 'KataSandiBaru9', 'sandi_confirmation' => 'KataSandiBaru9'])->assertSessionHasErrors('sandi');
        $this->assertTrue(Hash::check('KataSandiLama1', $u->fresh()->password));
    }

    public function test_sandi_lemah_atau_tak_cocok_ditolak_dan_token_tetap_berlaku(): void
    {
        $u = $this->user();
        $token = Password::broker()->createToken($u);

        foreach ([['pendek1A', 'pendek1A'], ['KataSandiBaru9', 'Beda1234567A']] as [$s, $k]) {
            $this->post('/atur-ulang-sandi', ['token' => $token, 'email' => $u->email, 'sandi' => $s, 'sandi_confirmation' => $k])->assertSessionHasErrors('sandi');
        }
        $this->assertTrue(Hash::check('KataSandiLama1', $u->fresh()->password));

        $this->post('/atur-ulang-sandi', ['token' => $token, 'email' => $u->email, 'sandi' => 'KataSandiBaru9', 'sandi_confirmation' => 'KataSandiBaru9'])->assertRedirect('/masuk');
    }

    public function test_akun_ditolak_tidak_bisa_atur_ulang_walau_token_sah(): void
    {
        $u = $this->user(StatusAkun::Ditolak);
        $token = Password::broker()->createToken($u);

        $this->post('/atur-ulang-sandi', ['token' => $token, 'email' => $u->email, 'sandi' => 'KataSandiBaru9', 'sandi_confirmation' => 'KataSandiBaru9'])->assertSessionHasErrors('sandi');
        $this->assertTrue(Hash::check('KataSandiLama1', $u->fresh()->password));
    }

    public function test_surel_tautan_berisi_rute_atur_ulang(): void
    {
        $u = $this->user();
        $mail = (new TautanAturUlangSandi('tok123'))->toMail($u);

        $this->assertStringContainsString('/atur-ulang-sandi/tok123', $mail->actionUrl);
        $this->assertStringContainsString('email=', $mail->actionUrl);
    }

    public function test_pengguna_masuk_diarahkan_dari_halaman_lupa_sandi(): void
    {
        $this->actingAs($this->user())->get('/lupa-sandi')->assertRedirect('/app');
    }
}
