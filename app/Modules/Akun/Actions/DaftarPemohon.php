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
    public const NIK_SUDAH_ADA = 'NIK ini sudah terdaftar. Jika ini akun Anda, gunakan Masuk atau Lupa sandi. Jika Anda belum pernah mendaftar, hubungi operator desa/kelurahan atau Bagian Kesra.';

    public const SUREL_SUDAH_ADA = 'Surel ini sudah terdaftar. Jika ini akun Anda, gunakan Masuk atau Lupa sandi. Jika bukan, gunakan surel lain.';

    public const PONSEL_SUDAH_ADA = 'Nomor ponsel ini sudah terdaftar. Jika ini akun Anda, gunakan Masuk atau Lupa sandi. Jika bukan, gunakan nomor lain atau kosongkan.';

    /**
     * @param  array{nik: string, kk?: string|null, nama: string, email: string, no_ponsel?: string|null, desa_kelurahan_id: int|string, program: string, sandi: string, sandi_confirmation: string, setuju?: mixed}  $data
     * @param  string  $isiKtp  isi berkas foto KTP-el
     *
     * @throws ValidationException bila isian tidak sah atau NIK/surel/ponsel sudah terdaftar
     * @throws DomainException bila foto KTP ditolak
     */
    public function jalankan(array $data, string $isiKtp): User
    {
        return $this->daftar($data, fn (): string => app(SimpanBerkasKtp::class)->jalankan($isiKtp));
    }

    /**
     * Seperti jalankan(), tetapi foto KTP sudah diproses lebih dulu ke folder sementara (feedback QA No. 3).
     *
     * @param  array{nik: string, kk?: string|null, nama: string, email: string, no_ponsel?: string|null, desa_kelurahan_id: int|string, program: string, sandi: string, sandi_confirmation: string, setuju?: mixed}  $data
     */
    public function jalankanDenganKtpSementara(array $data, string $pathSementara): User
    {
        return $this->daftar($data, function () use ($pathSementara): string {
            $disk = Storage::disk('private');

            if (! str_starts_with($pathSementara, SimpanBerkasKtp::FOLDER_SEMENTARA.'/') || ! $disk->exists($pathSementara)) {
                throw new DomainException('Foto KTP-el wajib diunggah.');
            }

            $tujuan = SimpanBerkasKtp::FOLDER.'/'.basename($pathSementara);
            $disk->move($pathSementara, $tujuan);

            return $tujuan;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  callable(): string  $siapkanKtp
     */
    private function daftar(array $data, callable $siapkanKtp): User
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
            'kk' => ['required', 'regex:/^[\d\s.\-]{16,22}$/', function ($a, $nilai, $gagal) {
                if (strlen(BlindIndex::angka((string) $nilai)) !== 16) {
                    $gagal('Nomor KK harus 16 digit.');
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
            'kk.required' => 'Nomor KK wajib diisi.',
            'kk.regex' => 'Nomor KK harus 16 digit angka.',
            'sandi.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'setuju.accepted' => 'Anda harus menyetujui pernyataan dan pemberitahuan privasi.',
            'no_ponsel.regex' => 'Nomor ponsel tidak valid.',
        ], ['nama' => 'Nama', 'email' => 'Surel', 'sandi' => 'Kata sandi', 'desa_kelurahan_id' => 'Desa/kelurahan domisili', 'program' => 'Program']);

        $v->validate();

        $desa = DesaKelurahan::whereKey($data['desa_kelurahan_id'])->where('aktif', true)->first()
            ?? throw ValidationException::withMessages(['desa_kelurahan_id' => 'Desa/kelurahan domisili tidak ditemukan.']);

        $nik = BlindIndex::angka($data['nik']);
        $nikHmac = BlindIndex::nik($nik);
        $kk = BlindIndex::angka((string) $data['kk']);
        $email = strtolower(trim($data['email']));
        $ponsel = filled($data['no_ponsel'] ?? null) ? BlindIndex::normalPonsel($data['no_ponsel']) : null;

        $this->tolakBilaSudahAda($nikHmac, $email, $ponsel);

        // Foto diproses setelah pemeriksaan duplikat agar berkas tidak menumpuk untuk pendaftaran yang ditolak.
        $pathKtp = $siapkanKtp();

        try {
            return DB::transaction(function () use ($data, $desa, $nik, $nikHmac, $kk, $email, $ponsel, $pathKtp) {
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
                    'kk' => $kk,
                    'kk_hmac' => BlindIndex::kk($kk),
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
                $this->tolakBilaSudahAda($nikHmac, $email, $ponsel);
            }

            throw $e;
        }
    }

    /** @throws ValidationException */
    private function tolakBilaSudahAda(string $nikHmac, string $email, ?string $ponsel): void
    {
        $galat = array_filter([
            'nik' => Pemohon::withoutGlobalScopes()->where('nik_hmac', $nikHmac)->exists() ? self::NIK_SUDAH_ADA : null,
            'email' => User::where('email', $email)->exists() ? self::SUREL_SUDAH_ADA : null,
            'no_ponsel' => $ponsel !== null && User::where('no_ponsel', $ponsel)->exists() ? self::PONSEL_SUDAH_ADA : null,
        ]);

        if ($galat !== []) {
            throw ValidationException::withMessages($galat);
        }
    }
}
