<?php

namespace App\Modules\Wilayah\Impor;

use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Wilayah\Actions\SimpanDesaKelurahan;
use App\Modules\Wilayah\Actions\SimpanKecamatan;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\ImporWilayah;
use App\Modules\Wilayah\Models\Kecamatan;
use DomainException;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * MD-05 / US-2.6: impor wilayah dari templat. Upsert berdasarkan kode Kemendagri; setiap baris diproses
 * sendiri sehingga baris yang salah dicatat sebagai anomali tanpa membatalkan baris lain. Validasi memakai
 * Action yang sama dengan form panel. Status aktif dan koordinat yang tidak diisi di berkas tidak diubah.
 */
class ProsesImporWilayah
{
    /** @var array<string, Kecamatan> */
    private array $kecamatan = [];

    /** @var array<string, string> kode kecamatan => nama pertama di berkas */
    private array $namaKecamatanBerkas = [];

    /** @var array<string, int> kode desa => baris pertama di berkas */
    private array $kodeDesaBerkas = [];

    public function jalankan(ImporWilayah $impor): ImporWilayah
    {
        $impor->update(['status' => 'diproses']);

        try {
            $baris = app(BacaBerkasWilayah::class)->baca(Storage::disk('local')->path($impor->path));
        } catch (DomainException $e) {
            $impor->update(['status' => 'gagal', 'pesan_galat' => $e->getMessage(), 'selesai_pada' => now()]);

            return $impor;
        }

        $this->kecamatan = Kecamatan::all()->keyBy('kode_kemendagri')->all();
        $anomali = [];
        $statistik = ['berhasil' => 0, 'kecamatan_baru' => 0, 'desa_baru' => 0, 'diperbarui' => 0];

        foreach ($baris as ['baris' => $n, 'data' => $d]) {
            try {
                $hasil = $this->baris($n, $d);
                $statistik['berhasil']++;
                foreach ($hasil as $kunci) {
                    $statistik[$kunci]++;
                }
            } catch (DomainException $e) {
                $anomali[] = ['baris' => $n, 'kode' => BacaBerkasWilayah::kode($d['kode_desa'] ?? ''), 'pesan' => $e->getMessage()];
            } catch (Throwable $e) {
                report($e);
                $anomali[] = ['baris' => $n, 'kode' => BacaBerkasWilayah::kode($d['kode_desa'] ?? ''), 'pesan' => 'Galat tak terduga saat menyimpan baris ini.'];
            }
        }

        $impor->update([
            'status' => 'selesai',
            'total' => count($baris),
            'anomali' => $anomali,
            'selesai_pada' => now(),
        ] + $statistik);

        app(CatatAudit::class)->jalankan('wilayah.impor', $impor, null, [
            'berkas' => $impor->nama_berkas, 'total' => count($baris), 'anomali' => count($anomali),
        ] + $statistik, $impor->dibuat_oleh);

        return $impor;
    }

    /**
     * @param  array<string, string>  $d
     * @return list<string> kunci statistik yang bertambah
     */
    private function baris(int $n, array $d): array
    {
        $kodeKec = BacaBerkasWilayah::kode($d['kode_kecamatan'] ?? '');
        $kodeDesa = BacaBerkasWilayah::kode($d['kode_desa'] ?? '');
        $namaKec = trim($d['nama_kecamatan'] ?? '');
        $namaDesa = trim($d['nama_desa'] ?? '');

        if ($namaKec === '' || $namaDesa === '') {
            throw new DomainException('Nama kecamatan dan nama desa/kelurahan wajib diisi.');
        }

        if (isset($this->kodeDesaBerkas[$kodeDesa])) {
            throw new DomainException("Kode {$kodeDesa} ganda di berkas (sudah ada di baris {$this->kodeDesaBerkas[$kodeDesa]}).");
        }

        if (isset($this->namaKecamatanBerkas[$kodeKec]) && strcasecmp($this->namaKecamatanBerkas[$kodeKec], $namaKec) !== 0) {
            throw new DomainException("Nama kecamatan {$kodeKec} tidak konsisten: '{$namaKec}' berbeda dengan '{$this->namaKecamatanBerkas[$kodeKec]}'.");
        }

        $jenis = $this->jenis($d['jenis'] ?? '', $kodeDesa);
        $naik = [];

        // Kecamatan
        $kec = $this->kecamatan[$kodeKec] ?? null;
        if ($kec === null) {
            $kec = app(SimpanKecamatan::class)->jalankan(['kode_kemendagri' => $kodeKec, 'nama' => $namaKec]);
            $this->kecamatan[$kodeKec] = $kec;
            $naik[] = 'kecamatan_baru';
        } elseif ($kec->nama !== $namaKec && ! isset($this->namaKecamatanBerkas[$kodeKec])) {
            $kec = app(SimpanKecamatan::class)->jalankan(['kode_kemendagri' => $kodeKec, 'nama' => $namaKec, 'aktif' => $kec->aktif], $kec);
            $this->kecamatan[$kodeKec] = $kec;
        }
        $this->namaKecamatanBerkas[$kodeKec] ??= $namaKec;

        // Desa/kelurahan
        $desa = DesaKelurahan::where('kode_kemendagri', $kodeDesa)->first();
        [$lat, $lng] = $this->koordinat($d, $desa);

        $data = [
            'kecamatan_id' => $kec->id, 'kode_kemendagri' => $kodeDesa, 'nama' => $namaDesa, 'jenis' => $jenis,
            'latitude' => $lat, 'longitude' => $lng, 'aktif' => $desa === null ? true : $desa->aktif,
        ];

        if ($desa === null) {
            app(SimpanDesaKelurahan::class)->jalankan($data);
            $naik[] = 'desa_baru';
        } elseif ($this->berubah($desa, $data)) {
            app(SimpanDesaKelurahan::class)->jalankan($data, $desa);
            $naik[] = 'diperbarui';
        }

        $this->kodeDesaBerkas[$kodeDesa] = $n;

        return $naik;
    }

    private function jenis(string $isian, string $kodeDesa): string
    {
        $isian = strtolower(trim($isian));

        if (in_array($isian, ['desa', 'kelurahan'], true)) {
            return $isian;
        }

        if ($isian !== '') {
            throw new DomainException("Jenis '{$isian}' tidak dikenal; gunakan desa atau kelurahan.");
        }

        // Konvensi Kemendagri: digit ke-7 kode desa 1 = kelurahan, 2 = desa.
        return match ($kodeDesa[6] ?? '') {
            '1' => 'kelurahan',
            '2' => 'desa',
            default => throw new DomainException('Jenis kosong dan tidak dapat ditentukan dari kode.'),
        };
    }

    /**
     * @param  array<string, string>  $d
     * @return array{0: string|null, 1: string|null}
     */
    private function koordinat(array $d, ?DesaKelurahan $desa): array
    {
        $lat = trim($d['latitude'] ?? '');
        $lng = trim($d['longitude'] ?? '');

        if ($lat === '' && $lng === '') {
            return [$desa?->latitude, $desa?->longitude]; // tidak diisi: pertahankan yang ada
        }

        foreach ([$lat, $lng] as $v) {
            if ($v !== '' && ! is_numeric(str_replace(',', '.', $v))) {
                throw new DomainException('Koordinat harus berupa angka.');
            }
        }

        return [$lat === '' ? null : str_replace(',', '.', $lat), $lng === '' ? null : str_replace(',', '.', $lng)];
    }

    /** @param  array<string, mixed>  $data */
    private function berubah(DesaKelurahan $desa, array $data): bool
    {
        return $desa->kecamatan_id !== $data['kecamatan_id']
            || $desa->nama !== $data['nama']
            || $desa->jenis->value !== $data['jenis']
            || (string) $desa->latitude !== (string) $data['latitude']
            || (string) $desa->longitude !== (string) $data['longitude'];
    }
}
