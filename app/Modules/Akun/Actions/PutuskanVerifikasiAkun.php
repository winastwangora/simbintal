<?php

namespace App\Modules\Akun\Actions;

use App\Models\User;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Akun\Models\VerifikasiAkun;
use App\Modules\Akun\Notifications\AkunDiputuskan;
use App\Modules\Audit\Actions\CatatAudit;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** AUTH-11, US-5.4: keputusan terverifikasi, perlu_perbaikan, atau ditolak; alasan wajib bila bukan terverifikasi. */
class PutuskanVerifikasiAkun
{
    private const STATUS = [
        'terverifikasi' => StatusAkun::Terverifikasi,
        'perlu_perbaikan' => StatusAkun::PerluPerbaikan,
        'ditolak' => StatusAkun::Ditolak,
    ];

    /** @throws AuthorizationException */
    public function jalankan(Pemohon $pemohon, string $keputusan, ?string $catatan, User $pelaku): User
    {
        Gate::forUser($pelaku)->authorize('verifikasi', $pemohon);

        if (! isset(self::STATUS[$keputusan])) {
            throw new DomainException('Keputusan tidak dikenal.');
        }

        $catatan = $catatan === null ? null : trim($catatan);

        if ($keputusan !== 'terverifikasi' && ($catatan === null || $catatan === '')) {
            throw new DomainException('Alasan wajib diisi untuk keputusan ini.');
        }

        if ($catatan !== null && mb_strlen($catatan) > 500) {
            throw new DomainException('Alasan maksimal 500 karakter.');
        }

        $user = DB::transaction(function () use ($pemohon, $keputusan, $catatan, $pelaku) {
            $user = User::whereKey($pemohon->user_id)->lockForUpdate()->firstOrFail();

            if ($user->status !== StatusAkun::MenungguVerifikasi) {
                throw new DomainException('Akun ini sudah diputuskan atau tidak sedang menunggu verifikasi.');
            }

            $user->forceFill(['status' => self::STATUS[$keputusan]])->save();

            VerifikasiAkun::create([
                'user_id' => $user->id,
                'keputusan' => $keputusan,
                'catatan' => $catatan,
                'diverifikasi_oleh' => $pelaku->id,
            ]);

            app(CatatAudit::class)->jalankan('akun.verifikasi', $user, ['status' => 'menunggu_verifikasi'], ['status' => $keputusan, 'catatan' => $catatan], $pelaku->id);

            return $user;
        });

        $user->notify(new AkunDiputuskan($keputusan, $catatan));

        return $user;
    }
}
