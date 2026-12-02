<?php

namespace App\Modules\Akun\Contracts;

use App\Models\User;

/** O-12: kanal pengiriman OTP. Awalnya surel; adaptor SMS/WhatsApp cukup mengimplementasikan antarmuka ini. */
interface OtpChannel
{
    /** Nama kanal yang disimpan di tabel otp (maks. 12 karakter). */
    public function nama(): string;

    /** Tujuan pengiriman akun ini pada kanal tersebut (surel atau nomor ponsel). */
    public function tujuan(User $user): ?string;

    /** Kirim kode; harus tidak melempar bila kanal sementara gagal (dicoba ulang oleh antrean). */
    public function kirim(User $user, string $kode, int $berlakuMenit): void;
}
