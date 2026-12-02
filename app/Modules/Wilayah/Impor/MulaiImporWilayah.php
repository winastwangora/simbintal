<?php

namespace App\Modules\Wilayah\Impor;

use App\Modules\Wilayah\Jobs\ImporWilayahJob;
use App\Modules\Wilayah\Models\ImporWilayah;

/** Mencatat impor dan mengirimnya ke antrean 'berat'. */
class MulaiImporWilayah
{
    public function jalankan(string $pathLokal, string $namaBerkas, ?int $penggunaId = null): ImporWilayah
    {
        $impor = ImporWilayah::create([
            'nama_berkas' => mb_substr(basename($namaBerkas), 0, 255),
            'path' => $pathLokal,
            'status' => 'menunggu',
            'dibuat_oleh' => $penggunaId,
        ]);

        ImporWilayahJob::dispatch($impor);

        return $impor;
    }
}
