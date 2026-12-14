<?php

namespace App\Modules\Akun\Enums;

/** Status akun (PRD E5). Pemohon: menunggu_otp ... ditolak. Petugas: menunggu_aktivasi, aktif. Keduanya: nonaktif. */
enum StatusAkun: string
{
    case MenungguOtp = 'menunggu_otp';
    case MenungguVerifikasi = 'menunggu_verifikasi';
    case PerluPerbaikan = 'perlu_perbaikan';
    case Terverifikasi = 'terverifikasi';
    case Ditolak = 'ditolak';
    case MenungguAktivasi = 'menunggu_aktivasi';
    case Aktif = 'aktif';
    case Nonaktif = 'nonaktif';

    public function label(): string
    {
        return match ($this) {
            self::MenungguOtp => 'Menunggu verifikasi kontak',
            self::MenungguVerifikasi => 'Menunggu verifikasi desa',
            self::PerluPerbaikan => 'Perlu perbaikan',
            self::Terverifikasi => 'Terverifikasi',
            self::Ditolak => 'Ditolak',
            self::MenungguAktivasi => 'Menunggu aktivasi',
            self::Aktif => 'Aktif',
            self::Nonaktif => 'Nonaktif',
        };
    }

    /** Nada visual lencana (lihat StatusUsulan::nada). */
    public function nada(): string
    {
        return match ($this) {
            self::Terverifikasi, self::Aktif => 'sukses',
            self::PerluPerbaikan => 'peringatan',
            self::Ditolak, self::Nonaktif => 'bahaya',
            default => 'proses',
        };
    }

    public function ikon(): string
    {
        return match ($this->nada()) {
            'sukses' => 'check-circle',
            'peringatan' => 'exclamation-triangle',
            'bahaya' => 'x-circle',
            default => 'clock',
        };
    }

    /**
     * Status yang boleh memiliki sesi. Pemohon yang belum terverifikasi tetap boleh masuk untuk menyiapkan
     * draf (AUTH-11, REG-12); yang ditolak, belum aktivasi/OTP, atau nonaktif tidak.
     */
    public function bolehMasuk(): bool
    {
        return in_array($this, [self::MenungguVerifikasi, self::PerluPerbaikan, self::Terverifikasi, self::Aktif], true);
    }

    public function bolehAturUlangSandi(): bool
    {
        return $this->bolehMasuk() || $this === self::MenungguOtp;
    }
}
