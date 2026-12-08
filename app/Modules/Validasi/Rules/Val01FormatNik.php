<?php

namespace App\Modules\Validasi\Rules;

use App\Modules\Validasi\Support\HasilAturan;
use App\Modules\Validasi\Support\KonteksValidasi;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\Kecamatan;

/** VAL-01: 16 digit, awalan 3603, digit 5-6 sama dengan kode kecamatan pengusul (dari master wilayah). */
class Val01FormatNik implements AturanValidasi
{
    /** @var array<int, string> */
    private array $kodeKecamatan = [];

    public function kode(): string
    {
        return 'VAL-01';
    }

    public function berlakuUntuk(ProgramInsentif $program): bool
    {
        return true;
    }

    public function periksa(KonteksValidasi $k): HasilAturan
    {
        $nik = $k->pemohon->nik;

        if (preg_match('/^\d{16}$/', $nik) !== 1) {
            return HasilAturan::gagal('VAL-01: NIK harus 16 digit angka.');
        }

        if (! str_starts_with($nik, '3603')) {
            return HasilAturan::gagal('VAL-01: NIK harus berawalan 3603 (Kabupaten Tangerang).');
        }

        $kode = $this->kodeKecamatan[$k->usulan->kecamatan_id] ??= $this->kodeKecamatan($k->usulan->kecamatan_id);

        if ($kode === '' || substr($nik, 4, 2) !== $kode) {
            return HasilAturan::gagal('VAL-01: kode kecamatan pada NIK tidak sesuai dengan kecamatan pengusul.');
        }

        return HasilAturan::lolos();
    }

    private function kodeKecamatan(int $id): string
    {
        $kec = Kecamatan::find($id);

        return $kec === null ? '' : substr((string) preg_replace('/\D/', '', $kec->kode_kemendagri), 4, 2);
    }
}
