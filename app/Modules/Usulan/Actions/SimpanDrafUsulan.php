<?php

namespace App\Modules\Usulan\Actions;

use App\Models\User;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Usulan\Support\AturanFormulir;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** REG-08: simpan draf (isian boleh belum lengkap, tetapi yang terisi harus berformat benar). */
class SimpanDrafUsulan
{
    /** @param  array<string, mixed>  $masukan */
    public function jalankan(Usulan $usulan, User $user, array $masukan): Usulan
    {
        if ($usulan->user_id !== $user->id || ! $user->can('buat-usulan')) {
            throw new AuthorizationException('Anda tidak berwenang mengubah usulan ini.');
        }

        $v = Validator::make($masukan, AturanFormulir::aturan($usulan->program, false), AturanFormulir::pesan());

        if ($v->fails()) {
            throw new ValidationException($v);
        }

        DB::transaction(function () use ($usulan, $masukan) {
            $kunci = Usulan::withoutGlobalScopes()->lockForUpdate()->findOrFail($usulan->id);

            if (! $kunci->status->bisaDiubahPemohon()) {
                throw new DomainException('Usulan yang sudah dikirim tidak dapat diubah.');
            }

            $data = [];
            foreach (AturanFormulir::kunciProgram($kunci->program) as $k) {
                $nilai = $masukan['data_program'][$k] ?? null;
                $data[$k] = is_string($nilai) ? trim($nilai) : $nilai;
            }

            $kunci->forceFill(['data_program' => $data])->save();

            Pemohon::withoutGlobalScopes()->whereKey($kunci->pemohon_id)->firstOrFail()->forceFill([
                'rekening_bjb' => ($masukan['rekening_bjb'] ?? '') !== '' ? $masukan['rekening_bjb'] : null,
                'npwp' => ($masukan['npwp'] ?? '') !== '' ? $masukan['npwp'] : null,
            ])->save();

            $usulan->setRawAttributes($kunci->getAttributes(), true);
        });

        return $usulan;
    }
}
