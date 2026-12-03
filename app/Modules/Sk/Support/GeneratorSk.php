<?php

namespace App\Modules\Sk\Support;

use App\Modules\Akun\Models\Pemohon;
use App\Modules\Sk\Models\DrafSk;
use App\Modules\Sk\Models\TemplatSk;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Wilayah\Models\NominalInsentif;
use DomainException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\TemplateProcessor;

/**
 * SK-01, SK-03, SK-04: lampiran SK dari daftar nominatif terkunci dalam DOCX, XLSX, dan PDF. Templat aktif berisi
 * placeholder ${nomor_sk}, ${tahun}, ${program}, ${tanggal}, ${jumlah}, ${total} dan blok baris ${no}, ${nama}, ${nik},
 * ${alamat}, ${rekening}, ${nominal}, ${desa}; tanpa templat, dipakai tata letak bawaan.
 */
class GeneratorSk
{
    public const KOLOM = ['no' => 'No', 'nama' => 'Nama', 'nik' => 'NIK', 'alamat' => 'Alamat', 'rekening' => 'Rekening Bank BJB', 'nominal' => 'Nominal (Rp)', 'desa' => 'Desa/Kelurahan'];

    /** @return list<array<string, string>> */
    public function baris(DrafSk $draf): array
    {
        $daftar = $draf->daftar;
        $nominal = (int) (NominalInsentif::where('tahun_anggaran_id', $daftar->tahun_anggaran_id)->where('program', $daftar->program->value)->value('nominal') ?? 0);
        $usulan = Usulan::withoutGlobalScopes()->with('desaKelurahan')->where('tahun_anggaran_id', $daftar->tahun_anggaran_id)->where('program', $daftar->program->value)
            ->where('status', StatusUsulan::Nominatif->value)->orderBy('desa_kelurahan_id')->orderBy('id')->get();
        $pemohon = Pemohon::withoutGlobalScopes()->with('pengguna')->whereIn('id', $usulan->pluck('pemohon_id'))->get()->keyBy('id');
        $baris = [];

        foreach ($usulan as $i => $u) {
            $p = $pemohon[$u->pemohon_id];
            $baris[] = [
                'no' => (string) ($i + 1), 'nama' => $p->pengguna->name, 'nik' => $p->nikTersamar(), 'alamat' => (string) $p->alamat,
                'rekening' => (string) $p->rekening_bjb, 'nominal' => number_format($nominal, 0, ',', '.'), 'desa' => $u->desaKelurahan->nama,
            ];
        }

        return $baris;
    }

    /** @return array<string, string> */
    private function umum(DrafSk $draf, int $jumlah): array
    {
        $daftar = $draf->daftar;
        $nominal = (int) (NominalInsentif::where('tahun_anggaran_id', $daftar->tahun_anggaran_id)->where('program', $daftar->program->value)->value('nominal') ?? 0);

        return [
            'nomor_sk' => $draf->nomor_sk, 'tahun' => (string) $daftar->tahunAnggaran->tahun, 'program' => $daftar->program->label(),
            'tanggal' => now()->translatedFormat('j F Y'), 'jumlah' => (string) $jumlah, 'total' => number_format($nominal * $jumlah, 0, ',', '.'),
        ];
    }

    public function buat(DrafSk $draf): void
    {
        $baris = $this->baris($draf);

        if ($baris === []) {
            throw new DomainException('Tidak ada usulan pada daftar nominatif.');
        }

        $dasar = "sk/{$draf->daftar_nominatif_id}/v{$draf->versi}";
        $docx = $this->docx($draf, $baris);
        $xlsx = $this->xlsx($draf, $baris);
        $pdf = $this->pdf($docx);

        Storage::disk('private')->put("{$dasar}/lampiran.docx", $docx);
        Storage::disk('private')->put("{$dasar}/lampiran.xlsx", $xlsx);
        Storage::disk('private')->put("{$dasar}/lampiran.pdf", $pdf);
        $draf->forceFill(['path_docx' => "{$dasar}/lampiran.docx", 'path_xlsx' => "{$dasar}/lampiran.xlsx", 'path_pdf' => "{$dasar}/lampiran.pdf", 'status' => 'selesai', 'pesan_galat' => null])->save();
    }

    private function templat(DrafSk $draf, string $format): ?string
    {
        $t = TemplatSk::where('jenis_sk', $draf->jenis_sk->value)->where('format', $format)->where('aktif', true)->latest('versi')->first();

        return $t !== null && Storage::disk('private')->exists($t->path) ? Storage::disk('private')->get($t->path) : null;
    }

    private function sementara(string $isi, string $ekstensi): string
    {
        $path = sys_get_temp_dir().'/sk_'.bin2hex(random_bytes(8)).'.'.$ekstensi;
        file_put_contents($path, $isi);

        return $path;
    }

    /** @param  list<array<string, string>>  $baris */
    private function docx(DrafSk $draf, array $baris): string
    {
        $umum = $this->umum($draf, count($baris));
        $templat = $this->templat($draf, 'docx');

        if ($templat !== null) {
            $path = $this->sementara($templat, 'docx');

            try {
                $p = new TemplateProcessor($path);
                foreach ($umum as $k => $v) {
                    $p->setValue($k, $v);
                }
                $p->cloneRow('no', count($baris));
                foreach ($baris as $i => $b) {
                    foreach ($b as $k => $v) {
                        $p->setValue($k.'#'.($i + 1), $v);
                    }
                }
                $p->saveAs($path);

                return (string) file_get_contents($path);
            } finally {
                @unlink($path);
            }
        }

        $word = new PhpWord;
        $bagian = $word->addSection(['orientation' => 'landscape']);
        $bagian->addText(strtoupper($draf->jenis_sk->label()), ['bold' => true], ['alignment' => 'center']);
        $bagian->addText("Nomor: {$umum['nomor_sk']} — {$umum['program']} Tahun {$umum['tahun']}", [], ['alignment' => 'center']);
        $tabel = $bagian->addTable(['borderSize' => 6]);
        $tabel->addRow();
        foreach (self::KOLOM as $judul) {
            $tabel->addCell(2000)->addText($judul, ['bold' => true]);
        }
        foreach ($baris as $b) {
            $tabel->addRow();
            foreach (array_keys(self::KOLOM) as $k) {
                $tabel->addCell(2000)->addText($b[$k]);
            }
        }
        $bagian->addText("Jumlah penerima: {$umum['jumlah']}; total: Rp {$umum['total']}");

        $path = $this->sementara('', 'docx');

        try {
            \PhpOffice\PhpWord\IOFactory::createWriter($word, 'Word2007')->save($path);

            return (string) file_get_contents($path);
        } finally {
            @unlink($path);
        }
    }

    /** @param  list<array<string, string>>  $baris */
    private function xlsx(DrafSk $draf, array $baris): string
    {
        $umum = $this->umum($draf, count($baris));
        $templat = $this->templat($draf, 'xlsx');
        $path = $this->sementara('', 'xlsx');

        try {
            if ($templat !== null) {
                file_put_contents($path, $templat);
                $buku = IOFactory::load($path);
                $lembar = $buku->getActiveSheet();
                $barisTemplat = null;

                foreach ($lembar->getRowIterator() as $row) {
                    foreach ($row->getCellIterator() as $sel) {
                        if (str_contains((string) $sel->getValue(), '${no}')) {
                            $barisTemplat = $row->getRowIndex();
                            break 2;
                        }
                    }
                }

                if ($barisTemplat === null) {
                    throw new DomainException('Templat XLSX tidak memuat baris dengan ${no}.');
                }

                $kolomMaks = $lembar->getHighestColumn();
                $contoh = [];
                foreach ($lembar->rangeToArray("A{$barisTemplat}:{$kolomMaks}{$barisTemplat}", null, false, false)[0] as $i => $nilai) {
                    $contoh[$i] = (string) $nilai;
                }

                if (count($baris) > 1) {
                    $lembar->insertNewRowBefore($barisTemplat + 1, count($baris) - 1);
                }

                foreach ($baris as $n => $b) {
                    foreach ($contoh as $i => $teks) {
                        $isi = $teks;
                        foreach ($b as $k => $v) {
                            $isi = str_replace('${'.$k.'}', $v, $isi);
                        }
                        $lembar->setCellValueExplicit([$i + 1, $barisTemplat + $n], $isi, DataType::TYPE_STRING);
                    }
                }

                foreach ($lembar->getRowIterator() as $row) {
                    foreach ($row->getCellIterator() as $sel) {
                        $nilai = $sel->getValue();
                        if (is_string($nilai) && str_contains($nilai, '${')) {
                            foreach ($umum as $k => $v) {
                                $nilai = str_replace('${'.$k.'}', $v, $nilai);
                            }
                            $sel->setValueExplicit($nilai, DataType::TYPE_STRING);
                        }
                    }
                }
            } else {
                $buku = new Spreadsheet;
                $lembar = $buku->getActiveSheet();
                $lembar->setCellValue('A1', strtoupper($draf->jenis_sk->label()).' Nomor '.$umum['nomor_sk']);
                $lembar->setCellValue('A2', "{$umum['program']} Tahun {$umum['tahun']}");
                foreach (array_merge([self::KOLOM], $baris) as $r => $isiBaris) {
                    foreach (array_values($isiBaris) as $c => $nilai) {
                        $lembar->setCellValueExplicit([$c + 1, 4 + $r], $nilai, DataType::TYPE_STRING);
                    }
                }
            }

            (new Xlsx($buku))->save($path);

            return (string) file_get_contents($path);
        } finally {
            @unlink($path);
        }
    }

    private function pdf(string $docx): string
    {
        $url = config('simbintal.gotenberg_url');

        if (! is_string($url) || $url === '') {
            throw new DomainException('Layanan pembuat PDF belum dikonfigurasi (GOTENBERG_URL).');
        }

        $respons = Http::timeout(120)->attach('files', $docx, 'lampiran.docx')->post(rtrim($url, '/').'/forms/libreoffice/convert');

        if (! $respons->successful() || ! str_starts_with($respons->body(), '%PDF-')) {
            throw new DomainException('Konversi PDF gagal. Coba lagi beberapa saat.');
        }

        return $respons->body();
    }
}
