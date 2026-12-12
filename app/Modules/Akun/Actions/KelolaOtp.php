<?php

namespace App\Modules\Akun\Actions;

use App\Models\User;
use App\Modules\Akun\Contracts\OtpChannel;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Otp;
use App\Modules\Akun\Support\BlindIndex;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Notifikasi\Support\Pemberitahuan;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/** AUTH-07, US-5.2: OTP 6 digit, berlaku 10 menit, maks. 5 percobaan, kirim ulang setelah 60 detik dan maks. 3 kali per jam. */
class KelolaOtp
{
    public function __construct(private readonly OtpChannel $kanal) {}

    /** Membuat OTP baru (membatalkan yang lama) dan mengirimnya. */
    public function kirim(User $user): void
    {
        $tujuan = $this->kanal->tujuan($user) ?? throw new DomainException('Akun belum memiliki kontak untuk menerima kode.');
        $hmac = BlindIndex::surel($tujuan);
        $konfig = config('simbintal.otp');

        $kode = str_pad((string) random_int(0, 10 ** $konfig['panjang'] - 1), $konfig['panjang'], '0', STR_PAD_LEFT);

        DB::transaction(function () use ($hmac, $kode, $konfig) {
            Otp::where('tujuan_hmac', $hmac)->delete();
            Otp::create([
                'tujuan_hmac' => $hmac,
                'kanal' => $this->kanal->nama(),
                'kode_hash' => Hash::make($kode),
                'kedaluwarsa_pada' => now()->addMinutes($konfig['berlaku_menit']),
                'percobaan' => 0,
            ]);
        });

        $this->kanal->kirim($user, $kode, $konfig['berlaku_menit']);
    }

    /** @return int detik yang tersisa sebelum boleh kirim ulang; 0 bila boleh sekarang */
    public function tungguKirimUlang(User $user): int
    {
        $tujuan = $this->kanal->tujuan($user);
        $terakhir = $tujuan === null ? null : Otp::where('tujuan_hmac', BlindIndex::surel($tujuan))->latest('id')->first();

        if ($terakhir === null || $terakhir->created_at === null) {
            return 0;
        }

        $sisa = (int) config('simbintal.otp.kirim_ulang_detik') - (int) $terakhir->created_at->diffInSeconds(now(), true);

        return max(0, $sisa);
    }

    public function kirimUlang(User $user): void
    {
        if ($user->status !== StatusAkun::MenungguOtp) {
            throw new DomainException('Akun ini tidak sedang menunggu verifikasi kode.');
        }

        $tunggu = $this->tungguKirimUlang($user);

        if ($tunggu > 0) {
            throw new DomainException("Tunggu {$tunggu} detik sebelum meminta kode baru.");
        }

        $kunci = 'otp-kirim-ulang:'.$user->getKey();

        if (RateLimiter::tooManyAttempts($kunci, (int) config('simbintal.otp.kirim_ulang_per_jam'))) {
            $menit = (int) ceil(RateLimiter::availableIn($kunci) / 60);

            throw new DomainException("Batas kirim ulang kode tercapai. Coba lagi dalam {$menit} menit.");
        }

        $this->kirim($user);
        RateLimiter::hit($kunci, 3600);
    }

    /** Memeriksa kode; bila benar akun maju ke menunggu_verifikasi. */
    public function verifikasi(User $user, string $kode): User
    {
        if ($user->status !== StatusAkun::MenungguOtp) {
            throw new DomainException('Akun ini tidak sedang menunggu verifikasi kode.');
        }

        $tujuan = $this->kanal->tujuan($user) ?? throw new DomainException('Akun belum memiliki kontak.');

        // Galat dilempar SETELAH transaksi selesai: melempar di dalam transaksi akan me-rollback penambahan
        // percobaan sehingga batas percobaan tidak pernah efektif.
        $galat = DB::transaction(function () use ($user, $kode, $tujuan): ?string {
            $otp = Otp::where('tujuan_hmac', BlindIndex::surel($tujuan))->latest('id')->lockForUpdate()->first();

            if ($otp === null || $otp->kedaluwarsa_pada->isPast()) {
                return 'Kode kedaluwarsa. Minta kode baru.';
            }

            if ($otp->percobaan >= config('simbintal.otp.maks_percobaan')) {
                return 'Terlalu banyak percobaan. Minta kode baru.';
            }

            if (! Hash::check(trim($kode), $otp->kode_hash)) {
                $otp->increment('percobaan');
                $sisa = max(0, config('simbintal.otp.maks_percobaan') - $otp->percobaan);

                return $sisa > 0 ? "Kode salah. Sisa percobaan: {$sisa}." : 'Kode salah. Terlalu banyak percobaan, minta kode baru.';
            }

            Otp::where('tujuan_hmac', $otp->tujuan_hmac)->delete();
            $user->forceFill(['status' => StatusAkun::MenungguVerifikasi, 'email_verified_at' => now()])->save();
            app(CatatAudit::class)->jalankan('akun.otp_terverifikasi', $user, ['status' => 'menunggu_otp'], ['status' => 'menunggu_verifikasi'], $user->getKey());

            return null;
        });

        if ($galat !== null) {
            throw new DomainException($galat);
        }

        Pemberitahuan::akunPemohonMenunggu($user);

        return $user;
    }
}
