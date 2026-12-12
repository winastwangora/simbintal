<?php

namespace App\Modules\Akun\Actions;

use App\Models\User;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Notifikasi\Support\Pemberitahuan;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Pemohon berstatus perlu_perbaikan memperbarui data/foto KTP lalu mengajukan ulang ke operator desa. */
class AjukanUlangAkun
{
    /** @param  array{nama?: string|null}  $data */
    public function jalankan(User $user, array $data, ?string $isiKtpBaru): User
    {
        if ($user->status !== StatusAkun::PerluPerbaikan) {
            throw new DomainException('Akun Anda tidak sedang diminta diperbaiki.');
        }

        $nama = isset($data['nama']) ? trim($data['nama']) : $user->name;

        if (mb_strlen($nama) < 3 || mb_strlen($nama) > 255) {
            throw new DomainException('Nama minimal 3 karakter.');
        }

        $pemohon = Pemohon::withoutGlobalScopes()->where('user_id', $user->id)->firstOrFail();
        $pathBaru = $isiKtpBaru === null ? null : app(SimpanBerkasKtp::class)->jalankan($isiKtpBaru);
        $pathLama = $pemohon->ktp_path;

        try {
            DB::transaction(function () use ($user, $pemohon, $nama, $pathBaru) {
                $user->forceFill(['name' => $nama, 'status' => StatusAkun::MenungguVerifikasi])->save();

                if ($pathBaru !== null) {
                    $pemohon->forceFill(['ktp_path' => $pathBaru])->save();
                }

                app(CatatAudit::class)->jalankan('akun.ajukan_ulang', $user, ['status' => 'perlu_perbaikan'], ['status' => 'menunggu_verifikasi', 'ktp_diganti' => $pathBaru !== null], $user->id);
            });
        } catch (\Throwable $e) {
            if ($pathBaru !== null) {
                Storage::disk('private')->delete($pathBaru);
            }

            throw $e;
        }

        if ($pathBaru !== null && $pathLama !== null) {
            Storage::disk('private')->delete($pathLama);
        }

        Pemberitahuan::akunPemohonMenunggu($user);

        return $user;
    }
}
