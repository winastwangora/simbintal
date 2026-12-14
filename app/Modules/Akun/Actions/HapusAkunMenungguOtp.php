<?php

namespace App\Modules\Akun\Actions;

use App\Models\User;
use App\Modules\Akun\Contracts\OtpChannel;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Otp;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Akun\Models\VerifikasiAkun;
use App\Modules\Akun\Support\BlindIndex;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Usulan\Models\Usulan;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Feedback QA No. 8: Admin menghapus akun pemohon yang macet menunggu OTP agar pemohon dapat mendaftar ulang. */
class HapusAkunMenungguOtp
{
    public function jalankan(User $user, User $oleh): void
    {
        if ($user->status !== StatusAkun::MenungguOtp || ! $user->hasRole('pemohon')) {
            throw new DomainException('Hanya akun pemohon yang belum memverifikasi kontak yang dapat dihapus.');
        }

        if (Usulan::withoutGlobalScopes()->where('user_id', $user->id)->exists()) {
            throw new DomainException('Akun ini sudah memiliki usulan sehingga tidak dapat dihapus. Nonaktifkan akun bila perlu.');
        }

        $pemohon = Pemohon::withoutGlobalScopes()->where('user_id', $user->id)->first();
        $ktp = $pemohon?->ktp_path;
        $tujuanOtp = app(OtpChannel::class)->tujuan($user);

        DB::transaction(function () use ($user, $oleh, $pemohon, $tujuanOtp) {
            app(CatatAudit::class)->jalankan('akun.hapus_menunggu_otp', $user, [
                'email' => $user->email,
                'status' => $user->status->value,
                'desa_kelurahan_id' => $pemohon?->desa_kelurahan_id,
                'program' => $pemohon?->program->value,
                'nik' => '[disamarkan]',
            ], null, $oleh->id);

            if ($tujuanOtp !== null) {
                Otp::where('tujuan_hmac', BlindIndex::surel($tujuanOtp))->delete();
            }

            DB::table(config('auth.passwords.users.table', 'password_reset_tokens'))->where('email', $user->email)->delete();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();
            }

            VerifikasiAkun::where('user_id', $user->id)->delete();
            $pemohon?->delete();
            $user->tokens()->delete();
            $user->notifications()->delete();
            $user->syncRoles([]);
            $user->syncPermissions([]);
            $user->delete();
        });

        if ($ktp !== null) {
            Storage::disk('private')->delete($ktp);
        }
    }
}
