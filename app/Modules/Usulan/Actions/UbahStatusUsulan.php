<?php

namespace App\Modules\Usulan\Actions;

use App\Models\User;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Events\StatusUsulanBerubah;
use App\Modules\Usulan\Models\RiwayatStatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya jalan mengubah usulan.status (PRD 8): memeriksa transisi, mengunci baris, menulis riwayat,
 * dan memancarkan event setelah transaksi selesai. Pemeriksaan Policy/jadwal dilakukan Action pemanggil.
 * Aksi massal ($massal) tidak memberi tahu petugas per usulan; pemanggilnya mengirim satu ringkasan.
 */
class UbahStatusUsulan
{
    public function jalankan(Usulan $usulan, StatusUsulan $tujuan, ?User $aktor, ?string $catatan = null, bool $massal = false): Usulan
    {
        $dari = null;

        DB::transaction(function () use ($usulan, $tujuan, $aktor, $catatan, &$dari) {
            $kunci = Usulan::withoutGlobalScopes()->lockForUpdate()->findOrFail($usulan->id);
            $dari = $kunci->status;

            if (! $dari->bolehMenjadi($tujuan)) {
                throw new DomainException("Status usulan tidak dapat diubah dari \"{$dari->label()}\" ke \"{$tujuan->label()}\".");
            }

            $kunci->forceFill(['status' => $tujuan])->save();
            RiwayatStatusUsulan::create(['usulan_id' => $kunci->id, 'dari' => $dari, 'ke' => $tujuan, 'user_id' => $aktor?->id, 'catatan' => $catatan]);
            $usulan->setRawAttributes($kunci->getAttributes(), true);
        });

        event(new StatusUsulanBerubah($usulan->id, $dari, $tujuan, $aktor?->id, $catatan, $massal));

        return $usulan;
    }
}
