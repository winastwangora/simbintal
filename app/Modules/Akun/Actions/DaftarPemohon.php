<?php

namespace App\Modules\Akun\Actions;

use App\Models\User;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Akun\Support\AturanSandi;
use App\Modules\Akun\Support\BlindIndex;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\DesaKelurahan;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** AUTH-06, US-5.1: akun mandiri pemohon. Akun berstatus menunggu_otp sampai kontak terverifikasi. */
class DaftarPemohon
{
    /** Pesan sengaja umum: tidak boleh membedakan NIK/surel yang sudah terdaftar (anti-enumerasi). */
    public const PESAN_SUDAH_ADA = 'Pendaftaran tidak dapat diproses dengan data tersebut. Jika Anda sudah pernah mendaftar, gunakan Masuk atau Lupa sandi.';

    /**
     * @param  array{nik: string, nama: string, email: string, no_ponsel?: string|null, desa_kelurahan_id: int|string, program: string, sandi: string, sandi_confirmation: string, setuju?: mixed}  $data
     * @param  string  $isiKtp  isi berkas foto KTP-el
     *
     * @throws ValidationException bila isian tidak sah
     * @throws DomainException bila data sudah terdaftar atau foto KTP ditolak
     */
    public function jalankan(array $data, string $isiKtp): User
    {
        $v = Validator::make($data, [
            'nik' => ['required', 'regex:/^[\d\s.\-]{16,22}$/', function ($a, $nilai, $gagal) {
                $angka = BlindIndex::angka((string) $nilai);

                if (strlen($angka) !== 16) {
                    $gagal('NIK harus 16 digit.');
                } elseif (! str_starts_with($angka, '3603')) {
                    $gagal('NIK harus berawalan 3603 (Kabupaten Tangerang).');
                }
            }],
            'nama' => 'required|string|min:3|max:255',
            'email' => 'required|email:rfc|max:255',
            'no_ponsel' => 'nullable|regex:/^\+?[\d\s\-]{9,18}$/',
            'desa_kelurahan_id' => 'required|integer',
            'program' => ['required', 'in:'.implode(',', array_map(fn ($p) => $p->value, ProgramInsentif::cases()))],
            'sandi' => ['required', 'confirmed', AturanSandi::aturan()],
            'setuju' => 'accepted',
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.regex' => 'NIK harus 16 digit angka.',
            'sandi.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'setuju.accepted' => 'Anda harus menyetujui pernyataan dan pemberitahuan privasi.',
            'no_ponsel.regex' => 'Nomor ponsel tidak valid.',
        ], ['nama' => 'Nama', 'email' => 'Surel', 'sandi' => 'Kata sandi', 'desa_kelurahan_id' => 'Desa/kelurahan domisili', 'program' => 'Program']);

        $v->validate();

        $desa = DesaKelurahan::whereKey($data['desa_kelurahan_id'])->where('aktif', true)->first()
            ?? throw ValidationException::withMessages(['desa_kelurahan_id' => 'Desa/kelurahan domisili tidak ditemukan.']);

        $nik = BlindIndex::angka($data['nik']);
        $nikHmac = BlindIndex::nik($nik);
        $email = strtolower(trim($data['email']));
        $ponsel = filled($data['no_ponsel'] ?? null) ? BlindIndex::normalPonsel($data['no_ponsel']) : null;

        $sudahAda = Pemohon::withoutGlobalScopes()->where('nik_hmac', $nikHmac)->exists()
            || User::where('email', $email)->exists()
            || ($ponsel !== null && User::where('no_ponsel', $ponsel)->exists());

        if ($sudahAda) {
            throw new DomainException(self::PESAN_SUDAH_ADA);
        }

        // Foto diproses setelah pemeriksaan duplikat agar berkas tidak menumpuk untuk pendaftaran yang ditolak.
        $pathKtp = app(SimpanBerkasKtp::class)->jalankan($isiKtp);

        try {
            return DB::transaction(function () use ($data, $desa, $nik, $nikHmac, $email, $ponsel, $pathKtp) {
                $user = new User;
                $user->forceFill([
                    'name' => trim($data['nama']),
                    'email' => $email,
                    'no_ponsel' => $ponsel,
                    'password' => $data['sandi'],
                    'status' => StatusAkun::MenungguOtp,
                ])->save();
                $user->assignRole('pemohon');

                Pemohon::create([
                    'user_id' => $user->id,
                    'nik' => $nik,
                    'nik_hmac' => $nikHmac,
                    'tanggal_lahir' => Pemohon::tanggalLahirDariNik($nik),
                    'desa_kelurahan_id' => $desa->id,
                    'program' => $data['program'],
                    'ktp_path' => $pathKtp,
                ]);

                app(CatatAudit::class)->jalankan('akun.daftar', $user, null, [
                    'email' => $email, 'desa_kelurahan_id' => $desa->id, 'program' => $data['program'], 'nik' => '[disamarkan]',
                ], $user->id);

                return $user;
            });
        } catch (\Throwable $e) {
            Storage::disk('private')->delete($pathKtp);

            // Balapan dua pendaftaran serentak: indeks unik basis data menolak yang kedua.
            if ($e instanceof QueryException && str_contains(strtolower($e->getMessage()), 'unique')) {
                throw new DomainException(self::PESAN_SUDAH_ADA);
            }

            throw $e;
        }
    }
}
