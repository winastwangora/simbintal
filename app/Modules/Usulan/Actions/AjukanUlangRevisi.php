<?php

namespace App\Modules\Usulan\Actions;

use App\Models\User;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Validasi\Enums\StatusHasil;
use App\Modules\Validasi\Enums\TahapValidasi;
use App\Modules\Validasi\Support\MesinValidasi;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/** PRD 8: pemohon memperbaiki usulan perlu_revisi lalu mengajukan ulang; usulan kembali ke status yang dicatat saat dikembalikan. */
class AjukanUlangRevisi
{
    public function jalankan(Usulan $usulan, User $user): Usulan
    {
        if ($usulan->user_id !== $user->id || ! $user->can('kirim-usulan')) {
            throw new AuthorizationException('Anda tidak berwenang mengajukan ulang usulan ini.');
        }

        return DB::transaction(function () use ($usulan, $user) {
            $kunci = Usulan::withoutGlobalScopes()->lockForUpdate()->findOrFail($usulan->id);

            if ($kunci->status !== StatusUsulan::PerluRevisi || $kunci->kembali_ke_jenjang === null) {
                throw new DomainException('Usulan ini tidak sedang menunggu revisi.');
            }

            if ($user->status !== StatusAkun::Terverifikasi) {
                throw new DomainException('Akun Anda harus terverifikasi untuk mengajukan ulang.');
            }

            $hasil = app(MesinValidasi::class)->jalankan($kunci, TahapValidasi::Kirim);

            if (MesinValidasi::adaBlokir($hasil)) {
                throw new DomainException('Usulan belum dapat diajukan ulang: '.$hasil->filter(fn ($h) => $h->hasil === StatusHasil::Diblokir)->pluck('pesan')->implode(' '));
            }

            $tujuan = StatusUsulan::from($kunci->kembali_ke_jenjang);
            $kunci->forceFill(['kembali_ke_jenjang' => null])->save();

            return app(UbahStatusUsulan::class)->jalankan($kunci, $tujuan, $user, 'Pemohon mengajukan ulang setelah revisi.');
        });
    }
}
