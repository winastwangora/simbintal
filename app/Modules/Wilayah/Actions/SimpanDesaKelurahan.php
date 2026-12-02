<?php

namespace App\Modules\Wilayah\Actions;

use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Kecamatan;
use DomainException;

class SimpanDesaKelurahan
{
    /**
     * @param  array{kecamatan_id: int, kode_kemendagri: string, nama: string, jenis: string, latitude?: float|string|null, longitude?: float|string|null, aktif?: bool|null}  $data
     */
    public function jalankan(array $data, ?DesaKelurahan $desa = null): DesaKelurahan
    {
        $kode = trim($data['kode_kemendagri']);
        $kecamatan = Kecamatan::find($data['kecamatan_id']) ?? throw new DomainException('Kecamatan tidak ditemukan.');

        if (! preg_match('/^\d{10}$/', $kode)) {
            throw new DomainException('Kode desa/kelurahan harus 10 digit (kode Kemendagri tanpa titik).');
        }

        if (! str_starts_with($kode, $kecamatan->kode_kemendagri)) {
            throw new DomainException("Kode {$kode} tidak diawali kode kecamatan {$kecamatan->kode_kemendagri}.");
        }

        if (DesaKelurahan::where('kode_kemendagri', $kode)->when($desa, fn ($q) => $q->whereKeyNot($desa->getKey()))->exists()) {
            throw new DomainException("Kode desa/kelurahan {$kode} sudah dipakai.");
        }

        if ($desa !== null && $desa->dipakai() && ($desa->kode_kemendagri !== $kode || $desa->kecamatan_id !== $kecamatan->id)) {
            throw new DomainException('Kode atau kecamatan desa/kelurahan yang sudah dipakai tidak dapat diubah.');
        }

        $this->periksaKoordinat($data['latitude'] ?? null, $data['longitude'] ?? null);

        $atribut = [
            'kecamatan_id' => $kecamatan->id,
            'kode_kemendagri' => $kode,
            'nama' => trim($data['nama']),
            'jenis' => $data['jenis'],
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'aktif' => $data['aktif'] ?? true,
        ];

        if ($desa === null) {
            $desa = DesaKelurahan::create($atribut);
            app(CatatAudit::class)->jalankan('wilayah.desa.buat', $desa, null, $atribut);

            return $desa;
        }

        $sebelum = $desa->only(array_keys($atribut));
        $desa->update($atribut);
        app(CatatAudit::class)->jalankan('wilayah.desa.ubah', $desa, $sebelum, $atribut);

        return $desa;
    }

    private function periksaKoordinat(mixed $lat, mixed $lng): void
    {
        if (($lat === null) !== ($lng === null)) {
            throw new DomainException('Lintang dan bujur harus diisi bersamaan.');
        }

        if ($lat !== null && (abs((float) $lat) > 90 || abs((float) $lng) > 180)) {
            throw new DomainException('Koordinat di luar rentang yang sah.');
        }
    }
}
