<?php

namespace App\Modules\Usulan\Actions;

use App\Models\User;
use App\Modules\Usulan\Enums\JenisPernyataan;
use App\Modules\Usulan\Models\Pernyataan;
use App\Modules\Usulan\Models\Usulan;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;

/** REG-09, REG-10: waktu, IP, dan versi teks persetujuan disimpan. Persetujuan tidak ditarik lewat jalur ini. */
class SetujuiPernyataan
{
    public function jalankan(Usulan $usulan, User $user, JenisPernyataan $jenis, ?string $ip): Pernyataan
    {
        if ($usulan->user_id !== $user->id || ! $user->can('buat-usulan')) {
            throw new AuthorizationException('Anda tidak berwenang mengubah usulan ini.');
        }

        if (! $usulan->status->bisaDiubahPemohon()) {
            throw new DomainException('Usulan yang sudah dikirim tidak dapat diubah.');
        }

        if (! $jenis->berlakuUntuk($usulan->program)) {
            throw new DomainException('"'.$jenis->judul().'" tidak berlaku untuk program '.$usulan->program->label().'.');
        }

        return Pernyataan::firstOrCreate(
            ['usulan_id' => $usulan->id, 'jenis' => $jenis->value, 'versi_teks' => JenisPernyataan::VERSI],
            ['disetujui_pada' => now(), 'ip' => $ip],
        );
    }
}
