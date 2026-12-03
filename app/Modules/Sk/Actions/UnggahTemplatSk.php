<?php

namespace App\Modules\Sk\Actions;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Sk\Enums\JenisSk;
use App\Modules\Sk\Models\TemplatSk;
use App\Modules\Verifikasi\Support\KonteksKabupaten;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** US-11.3: templat DOCX/XLSX berversi; versi terbaru menjadi aktif. */
class UnggahTemplatSk
{
    public const MAKS_BYTE = 5 * 1024 * 1024;

    public function jalankan(User $user, JenisSk $jenis, string $format, string $isi): TemplatSk
    {
        KonteksKabupaten::otorisasi($user, 'admin_kesra', 'kelola-draf-sk');

        if (! in_array($format, ['docx', 'xlsx'], true)) {
            throw new DomainException('Format templat harus DOCX atau XLSX.');
        }

        if (strlen($isi) > self::MAKS_BYTE) {
            throw new DomainException('Ukuran templat maksimal 5 MB.');
        }

        if (! str_starts_with($isi, "PK\x03\x04") || ! $this->arsipOoxml($isi, $format)) {
            throw new DomainException("Berkas bukan templat {$format} yang valid.");
        }

        return DB::transaction(function () use ($user, $jenis, $format, $isi) {
            $versi = (int) TemplatSk::where('jenis_sk', $jenis->value)->where('format', $format)->lockForUpdate()->max('versi') + 1;
            $path = "templat-sk/{$jenis->value}/{$format}-v{$versi}.{$format}";
            Storage::disk('private')->put($path, $isi);
            TemplatSk::where('jenis_sk', $jenis->value)->where('format', $format)->update(['aktif' => false]);
            $t = TemplatSk::create(['jenis_sk' => $jenis->value, 'format' => $format, 'versi' => $versi, 'path' => $path, 'aktif' => true, 'diunggah_oleh' => $user->getKey()]);
            app(CatatAudit::class)->jalankan('sk.templat_unggah', $t, null, ['jenis' => $jenis->value, 'format' => $format, 'versi' => $versi], $user->getKey());

            return $t;
        });
    }

    private function arsipOoxml(string $isi, string $format): bool
    {
        $tmp = tempnam(sys_get_temp_dir(), 'tpl');
        file_put_contents($tmp, $isi);
        $zip = new \ZipArchive;

        try {
            if ($zip->open($tmp) !== true) {
                return false;
            }

            $ada = $zip->locateName($format === 'docx' ? 'word/document.xml' : 'xl/workbook.xml') !== false;
            $zip->close();

            return $ada;
        } finally {
            @unlink($tmp);
        }
    }
}
