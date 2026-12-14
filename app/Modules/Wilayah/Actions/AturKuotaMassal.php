<?php

namespace App\Modules\Wilayah\Actions;

use App\Modules\Wilayah\Models\Kuota;
use DomainException;
use Illuminate\Database\Eloquent\Collection;

/** Feedback QA (ubah kuota massal): kuota beberapa desa/kelurahan diubah sekaligus; tiap baris tetap lewat AturKuota. */
class AturKuotaMassal
{
    /**
     * @param  Collection<int, Kuota>  $kuota
     * @return array{berhasil: int, gagal: list<string>}
     */
    public function jalankan(Collection $kuota, ?int $jumlah): array
    {
        $berhasil = 0;
        $gagal = [];

        foreach ($kuota->loadMissing('desaKelurahan') as $k) {
            try {
                app(AturKuota::class)->jalankan($k->desa_kelurahan_id, $k->tahun_anggaran_id, $k->program, $jumlah);
                $berhasil++;
            } catch (DomainException $e) {
                $gagal[] = $k->desaKelurahan->nama.' ('.$k->program->label().'): '.$e->getMessage();
            }
        }

        return ['berhasil' => $berhasil, 'gagal' => $gagal];
    }
}
