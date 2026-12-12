<?php

namespace App\Modules\Akun\Actions;

use App\Models\User;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Akun\Support\BlindIndex;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Notifikasi\Support\Pemberitahuan;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Pemohon mengubah data akun selama belum diverifikasi operator desa: saat menunggu verifikasi, atau setelah diminta
 * perbaikan (lalu kembali menunggu verifikasi). NIK dan Nomor KK ikut dapat diubah (feedback QA No. 5).
 */
class AjukanUlangAkun
{
    public const PESAN_NIK_DIPAKAI = 'NIK tersebut tidak dapat dipakai. Periksa kembali NIK Anda atau hubungi operator desa/kelurahan.';

    /** @param  array{nama?: string|null, nik?: string|null, kk?: string|null}  $data */
    public function jalankan(User $user, array $data, ?string $isiKtpBaru): User
    {
        $statusAwal = $user->status;

        if (! in_array($statusAwal, [StatusAkun::MenungguVerifikasi, StatusAkun::PerluPerbaikan], true)) {
            throw new DomainException('Data akun hanya dapat diubah sebelum diverifikasi operator desa/kelurahan.');
        }

        $nama = isset($data['nama']) ? trim($data['nama']) : $user->name;

        if (mb_strlen($nama) < 3 || mb_strlen($nama) > 255) {
            throw new DomainException('Nama minimal 3 karakter.');
        }

        $pemohon = Pemohon::withoutGlobalScopes()->where('user_id', $user->id)->firstOrFail();
        $nikBaru = $this->nikBaru($pemohon, $data['nik'] ?? null);
        $kkBaru = $this->kkBaru($pemohon, $data['kk'] ?? null);
        $pathBaru = $isiKtpBaru === null ? null : app(SimpanBerkasKtp::class)->jalankan($isiKtpBaru);
        $pathLama = $pemohon->ktp_path;

        try {
            DB::transaction(function () use ($user, $pemohon, $nama, $pathBaru, $nikBaru, $kkBaru, $statusAwal) {
                $user->forceFill(['name' => $nama, 'status' => StatusAkun::MenungguVerifikasi])->save();

                $ubah = $pathBaru !== null ? ['ktp_path' => $pathBaru] : [];

                if ($nikBaru !== null) {
                    $ubah += ['nik' => $nikBaru, 'nik_hmac' => BlindIndex::nik($nikBaru), 'tanggal_lahir' => Pemohon::tanggalLahirDariNik($nikBaru)];
                }

                if ($kkBaru !== null) {
                    $ubah += ['kk' => $kkBaru, 'kk_hmac' => BlindIndex::kk($kkBaru)];
                }

                if ($ubah !== []) {
                    $pemohon->forceFill($ubah)->save();
                }

                $sesudah = ['status' => 'menunggu_verifikasi', 'ktp_diganti' => $pathBaru !== null, 'nik_diubah' => $nikBaru !== null, 'kk_diubah' => $kkBaru !== null];

                $statusAwal === StatusAkun::PerluPerbaikan
                    ? app(CatatAudit::class)->jalankan('akun.ajukan_ulang', $user, ['status' => 'perlu_perbaikan'], $sesudah, $user->id)
                    : app(CatatAudit::class)->jalankan('akun.ubah_data', $user, ['status' => 'menunggu_verifikasi'], $sesudah, $user->id);
            });
        } catch (\Throwable $e) {
            if ($pathBaru !== null) {
                Storage::disk('private')->delete($pathBaru);
            }

            if ($e instanceof QueryException && str_contains(strtolower($e->getMessage()), 'unique')) {
                throw new DomainException(self::PESAN_NIK_DIPAKAI);
            }

            throw $e;
        }

        if ($pathBaru !== null && $pathLama !== null) {
            Storage::disk('private')->delete($pathLama);
        }

        if ($statusAwal === StatusAkun::PerluPerbaikan) {
            Pemberitahuan::akunPemohonMenunggu($user);
        }

        return $user;
    }

    private function nikBaru(Pemohon $pemohon, ?string $masukan): ?string
    {
        if ($masukan === null || trim($masukan) === '') {
            return null;
        }

        $nik = BlindIndex::angka($masukan);

        if (strlen($nik) !== 16) {
            throw new DomainException('NIK harus 16 digit.');
        }

        if (! str_starts_with($nik, '3603')) {
            throw new DomainException('NIK harus berawalan 3603 (Kabupaten Tangerang).');
        }

        if ($nik === $pemohon->nik) {
            return null;
        }

        if (Pemohon::withoutGlobalScopes()->where('nik_hmac', BlindIndex::nik($nik))->whereKeyNot($pemohon->id)->exists()) {
            throw new DomainException(self::PESAN_NIK_DIPAKAI);
        }

        return $nik;
    }

    private function kkBaru(Pemohon $pemohon, ?string $masukan): ?string
    {
        if ($masukan === null || trim($masukan) === '') {
            return null;
        }

        $kk = BlindIndex::angka($masukan);

        if (strlen($kk) !== 16) {
            throw new DomainException('Nomor KK harus 16 digit.');
        }

        return $kk === $pemohon->kk ? null : $kk;
    }
}
