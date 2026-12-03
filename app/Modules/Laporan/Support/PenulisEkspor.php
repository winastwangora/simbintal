<?php

namespace App\Modules\Laporan\Support;

use App\Modules\Akun\Models\Pemohon;
use App\Modules\Laporan\Models\EksporLaporan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\Kecamatan;
use App\Modules\Wilayah\Models\TahunAnggaran;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** US-12.4: ekspor daftar usulan. Hanya data tersamar (NIK 6+4); alamat, rekening, dan NPWP tidak pernah diekspor. */
class PenulisEkspor
{
    public const KOLOM = ['No', 'Tahun', 'Program', 'Kecamatan', 'Desa/Kelurahan', 'Nama', 'NIK (tersamar)', 'Status'];

    public static function jumlah(EksporLaporan $e): int
    {
        return self::dasar($e)->count();
    }

    public function tulis(EksporLaporan $e): void
    {
        $path = "ekspor/{$e->user_id}/{$e->id}.{$e->format}";
        $tmp = tempnam(sys_get_temp_dir(), 'eks');
        $n = $e->format === 'csv' ? $this->csv($e, $tmp) : $this->xlsx($e, $tmp);
        Storage::disk('private')->put($path, (string) file_get_contents($tmp));
        @unlink($tmp);
        $e->forceFill(['status' => 'selesai', 'path' => $path, 'jumlah' => $n, 'pesan_galat' => null])->save();
    }

    /** Mencegah injeksi rumus pada Excel/CSV. */
    public static function aman(string $nilai): string
    {
        return $nilai !== '' && str_contains("=+-@\t\r", $nilai[0]) ? "'".$nilai : $nilai;
    }

    /** @return Builder<Usulan> */
    private static function dasar(EksporLaporan $e): Builder
    {
        return Usulan::withoutGlobalScopes()->where('tahun_anggaran_id', $e->tahun_anggaran_id)->when($e->program, fn ($q) => $q->where('program', $e->program));
    }

    /** @return Generator<int, list<string>> */
    private function baris(EksporLaporan $e): Generator
    {
        $kec = Kecamatan::query()->pluck('nama', 'id');
        $tahun = (string) TahunAnggaran::query()->whereKey($e->tahun_anggaran_id)->value('tahun');
        $no = 0;

        $terakhir = 0;

        while (($kelompok = self::dasar($e)->with('desaKelurahan')->where('id', '>', $terakhir)->orderBy('id')->limit(500)->get())->isNotEmpty()) {
            $pemohon = Pemohon::withoutGlobalScopes()->with('pengguna')->whereIn('id', $kelompok->pluck('pemohon_id'))->get()->keyBy('id');
            $terakhir = (int) $kelompok->last()?->id;

            foreach ($kelompok as $u) {
                $p = $pemohon[$u->pemohon_id];
                yield [(string) ++$no, $tahun, $u->program->label(), (string) ($kec[$u->kecamatan_id] ?? ''), $u->desaKelurahan->nama, self::aman((string) $p->pengguna->name), $p->nikTersamar(), $u->status->label()];
            }
        }
    }

    private function csv(EksporLaporan $e, string $tmp): int
    {
        $h = fopen($tmp, 'w');
        fwrite($h, "\xEF\xBB\xBF");
        fputcsv($h, self::KOLOM, ',', '"', '');
        $n = 0;

        foreach ($this->baris($e) as $baris) {
            fputcsv($h, $baris, ',', '"', '');
            $n++;
        }

        fclose($h);

        return $n;
    }

    private function xlsx(EksporLaporan $e, string $tmp): int
    {
        $buku = new Spreadsheet;
        $lembar = $buku->getActiveSheet();
        $r = 1;
        foreach (self::KOLOM as $c => $judul) {
            $lembar->setCellValueExplicit([$c + 1, $r], $judul, DataType::TYPE_STRING);
        }

        foreach ($this->baris($e) as $baris) {
            $r++;
            foreach ($baris as $c => $nilai) {
                $lembar->setCellValueExplicit([$c + 1, $r], $nilai, DataType::TYPE_STRING);
            }
        }

        (new Xlsx($buku))->save($tmp);

        return $r - 1;
    }

    public static function programDari(?string $kode): ?ProgramInsentif
    {
        return $kode === null ? null : ProgramInsentif::tryFrom($kode);
    }
}
