<?php

namespace App\Modules\Usulan\Actions;

use App\Models\User;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Akun\Support\BlindIndex;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Usulan\Support\AturanFormulir;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * REG-08: simpan draf. Isian disimpan apa adanya walau formatnya belum benar, agar tidak hilang saat halaman dimuat
 * ulang; format diperiksa sebagai peringatan per isian dan ditegakkan saat kirim (feedback QA No. 3).
 */
class SimpanDrafUsulan
{
    /**
     * @param  array<string, mixed>  $masukan
     * @return array<string, string> peringatan format per isian
     */
    public function jalankan(Usulan $usulan, User $user, array $masukan): array
    {
        if ($usulan->user_id !== $user->id || ! $user->can('buat-usulan')) {
            throw new AuthorizationException('Anda tidak berwenang mengubah usulan ini.');
        }

        if (array_key_exists('kk', $masukan) && is_string($masukan['kk'])) {
            $masukan['kk'] = BlindIndex::angka($masukan['kk']);
        }

        $v = Validator::make($masukan, AturanFormulir::batasDraf($usulan->program));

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

            $pemohon = [
                'rekening_bjb' => ($masukan['rekening_bjb'] ?? '') !== '' ? $masukan['rekening_bjb'] : null,
                'npwp' => ($masukan['npwp'] ?? '') !== '' ? $masukan['npwp'] : null,
            ];

            if (array_key_exists('kk', $masukan)) {
                $kk = ($masukan['kk'] ?? '') !== '' ? (string) $masukan['kk'] : null;
                $pemohon += ['kk' => $kk, 'kk_hmac' => $kk === null ? null : BlindIndex::kk($kk)];
            }

            Pemohon::withoutGlobalScopes()->whereKey($kunci->pemohon_id)->firstOrFail()->forceFill($pemohon)->save();

            $usulan->setRawAttributes($kunci->getAttributes(), true);
        });

        return AturanFormulir::peringatan($usulan->program, $masukan);
    }
}
