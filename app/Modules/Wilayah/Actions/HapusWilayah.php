<?php

namespace App\Modules\Wilayah\Actions;

use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Kecamatan;
use DomainException;

class HapusWilayah
{
    public function jalankan(Kecamatan|DesaKelurahan $wilayah): void
    {
        if ($wilayah->dipakai()) {
            throw new DomainException('Wilayah yang sudah dipakai tidak dapat dihapus. Nonaktifkan saja.');
        }

        $data = $wilayah->only(['kode_kemendagri', 'nama']);
        $aksi = $wilayah instanceof Kecamatan ? 'wilayah.kecamatan.hapus' : 'wilayah.desa.hapus';

        app(CatatAudit::class)->jalankan($aksi, $wilayah, $data, null);
        $wilayah->delete();
    }
}
