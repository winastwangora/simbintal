<?php

namespace App\Modules\Wilayah\Actions;

use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Wilayah\Models\Kecamatan;
use DomainException;

class SimpanKecamatan
{
    /** @param  array{kode_kemendagri: string, nama: string, aktif?: bool|null}  $data */
    public function jalankan(array $data, ?Kecamatan $kecamatan = null): Kecamatan
    {
        $kode = trim($data['kode_kemendagri']);

        if (! preg_match('/^\d{6}$/', $kode)) {
            throw new DomainException('Kode kecamatan harus 6 digit (kode Kemendagri tanpa titik).');
        }

        $duplikat = Kecamatan::where('kode_kemendagri', $kode)
            ->when($kecamatan, fn ($q) => $q->whereKeyNot($kecamatan->getKey()))
            ->exists();

        if ($duplikat) {
            throw new DomainException("Kode kecamatan {$kode} sudah dipakai.");
        }

        if ($kecamatan !== null && $kecamatan->kode_kemendagri !== $kode && $kecamatan->dipakai()) {
            throw new DomainException('Kode kecamatan yang sudah dipakai tidak dapat diubah.');
        }

        $atribut = ['kode_kemendagri' => $kode, 'nama' => trim($data['nama']), 'aktif' => $data['aktif'] ?? true];

        if ($kecamatan === null) {
            $kecamatan = Kecamatan::create($atribut);
            app(CatatAudit::class)->jalankan('wilayah.kecamatan.buat', $kecamatan, null, $atribut);

            return $kecamatan;
        }

        $sebelum = $kecamatan->only(array_keys($atribut));
        $kecamatan->update($atribut);
        app(CatatAudit::class)->jalankan('wilayah.kecamatan.ubah', $kecamatan, $sebelum, $atribut);

        return $kecamatan;
    }
}
