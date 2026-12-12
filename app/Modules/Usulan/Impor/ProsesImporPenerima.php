<?php

namespace App\Modules\Usulan\Impor;

use App\Modules\Akun\Support\BlindIndex;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Usulan\Models\ImporPenerima;
use App\Modules\Usulan\Models\PenerimaTahunLalu;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Impor\BacaBerkasWilayah;
use App\Modules\Wilayah\Models\DesaKelurahan;
use DomainException;
use Illuminate\Support\Facades\Storage;

/**
 * BPMN 01.3: impor penerima tahun lalu dari templat baku. Baris dengan format salah, data ganda dalam berkas, atau
 * kode desa/kelurahan yang tidak dikenal dicatat sebagai anomali dan tidak dimuat; baris lain di-upsert per
 * tahun, program, dan NIK. NIK hanya disimpan sebagai indeks HMAC; anomali menampilkan NIK tersamar.
 */
class ProsesImporPenerima
{
    public const KOLOM_WAJIB = ['tahun', 'program', 'nik', 'nama', 'kode_desa'];

    public const KOLOM_OPSIONAL = ['nominal'];

    public function jalankan(ImporPenerima $impor): ImporPenerima
    {
        $impor->update(['status' => 'diproses']);

        try {
            $baris = app(BacaBerkasWilayah::class)->baca(Storage::disk('local')->path($impor->path), self::KOLOM_WAJIB, self::KOLOM_OPSIONAL);
        } catch (DomainException $e) {
            $impor->update(['status' => 'gagal', 'pesan_galat' => $e->getMessage(), 'selesai_pada' => now()]);

            return $impor;
        }

        $desa = DesaKelurahan::pluck('id', 'kode_kemendagri')->all();
        $terlihat = [];
        $anomali = [];
        $berhasil = 0;

        foreach ($baris as ['baris' => $n, 'data' => $d]) {
            $nik = BlindIndex::angka($d['nik']);
            $samar = strlen($nik) === 16 ? substr($nik, 0, 6).'******'.substr($nik, -4) : '-';

            try {
                $tahun = (int) $d['tahun'];
                $program = ProgramInsentif::tryFrom(strtolower(trim($d['program'])));
                $kodeDesa = BacaBerkasWilayah::kode($d['kode_desa']);
                $nominal = ($d['nominal'] ?? '') === '' ? null : $d['nominal'];

                if (strlen($nik) !== 16 || ! str_starts_with($nik, '3603')) {
                    throw new DomainException('Format NIK salah (16 digit, awalan 3603).');
                }
                if ($tahun < 2000 || $tahun > (int) now()->year) {
                    throw new DomainException('Tahun tidak valid.');
                }
                if ($program === null) {
                    throw new DomainException('Program harus guru_ngaji atau pemulasaran_jenazah.');
                }
                if (trim($d['nama']) === '' || mb_strlen($d['nama']) > 255) {
                    throw new DomainException('Nama wajib diisi (maksimal 255 karakter).');
                }
                if ($nominal !== null && (! ctype_digit((string) $nominal) || (int) $nominal > 100_000_000)) {
                    throw new DomainException('Nominal harus angka rupiah tanpa titik.');
                }
                if (! isset($desa[$kodeDesa])) {
                    throw new DomainException("Kode desa/kelurahan {$kodeDesa} tidak dikenal.");
                }

                $hmac = BlindIndex::nik($nik);
                $kunci = "{$tahun}|{$program->value}|{$hmac}";

                if (isset($terlihat[$kunci])) {
                    throw new DomainException("Data ganda: NIK yang sama untuk tahun dan program ini sudah ada di baris {$terlihat[$kunci]}.");
                }

                $terlihat[$kunci] = $n;
                PenerimaTahunLalu::updateOrCreate(
                    ['tahun' => $tahun, 'program' => $program->value, 'nik_hmac' => $hmac],
                    ['nama' => trim($d['nama']), 'desa_kelurahan_id' => $desa[$kodeDesa], 'nominal' => $nominal === null ? null : (int) $nominal, 'impor_penerima_id' => $impor->id],
                );
                $berhasil++;
            } catch (DomainException $e) {
                $anomali[] = ['baris' => $n, 'nik' => $samar, 'pesan' => $e->getMessage()];
            }
        }

        $impor->update(['status' => 'selesai', 'total' => count($baris), 'berhasil' => $berhasil, 'anomali' => $anomali, 'selesai_pada' => now()]);
        app(CatatAudit::class)->jalankan('penerima_tahun_lalu.impor', $impor, null, ['berkas' => $impor->nama_berkas, 'total' => count($baris), 'berhasil' => $berhasil, 'anomali' => count($anomali)], $impor->dibuat_oleh);

        return $impor;
    }
}
