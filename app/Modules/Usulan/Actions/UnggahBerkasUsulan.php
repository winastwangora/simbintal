<?php

namespace App\Modules\Usulan\Actions;

use App\Models\User;
use App\Modules\Usulan\Enums\JenisBerkas;
use App\Modules\Usulan\Models\Berkas;
use App\Modules\Usulan\Models\Usulan;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * REG-04 sampai REG-07, SEC-05: jenis berkas dipastikan dari isinya (magic bytes), gambar dikodekan ulang ke
 * JPEG sisi terpanjang 1.600 px (metadata terbuang), PDF disimpan apa adanya; batas 2 MB setelah kompresi (O-07).
 */
class UnggahBerkasUsulan
{
    public const MAKS_MENTAH = 10 * 1024 * 1024;

    public const MAKS_AKHIR = 2 * 1024 * 1024;

    public const MAKS_PIKSEL = 25_000_000;

    public function jalankan(Usulan $usulan, User $user, JenisBerkas $jenis, string $isi): Berkas
    {
        if ($usulan->user_id !== $user->id || ! $user->can('buat-usulan')) {
            throw new AuthorizationException('Anda tidak berwenang mengubah usulan ini.');
        }

        if (! $usulan->status->bisaDiubahPemohon()) {
            throw new DomainException('Usulan yang sudah dikirim tidak dapat diubah.');
        }

        [$isi, $mime, $ekstensi] = $this->olah($jenis, $isi);

        if (strlen($isi) > self::MAKS_AKHIR) {
            throw new DomainException($jenis->label().' terlalu besar (maksimal 2 MB setelah diperkecil). Foto ulang dengan resolusi lebih rendah.');
        }

        $path = "berkas-usulan/{$usulan->ulid}/{$jenis->value}-".Str::ulid().'.'.$ekstensi;
        $lama = null;

        try {
            $berkas = DB::transaction(function () use ($usulan, $jenis, $isi, $mime, $path, &$lama) {
                $kunci = Usulan::withoutGlobalScopes()->lockForUpdate()->findOrFail($usulan->id);

                if (! $kunci->status->bisaDiubahPemohon()) {
                    throw new DomainException('Usulan yang sudah dikirim tidak dapat diubah.');
                }

                Storage::disk('private')->put($path, $isi);
                $berkas = Berkas::where('usulan_id', $usulan->id)->where('jenis', $jenis->value)->first() ?? new Berkas(['usulan_id' => $usulan->id, 'jenis' => $jenis]);
                $lama = $berkas->path ?? null;
                $berkas->fill(['path' => $path, 'mime' => $mime, 'ukuran' => strlen($isi), 'sha256' => hash('sha256', $isi)])->save();

                return $berkas;
            });
        } catch (Throwable $e) {
            Storage::disk('private')->delete($path);

            throw $e;
        }

        if ($lama !== null && $lama !== $path) {
            Storage::disk('private')->delete($lama);
        }

        return $berkas;
    }

    /** @return array{0: string, 1: string, 2: string} */
    private function olah(JenisBerkas $jenis, string $isi): array
    {
        if ($isi === '') {
            throw new DomainException('Berkas kosong.');
        }

        if (strlen($isi) > self::MAKS_MENTAH) {
            throw new DomainException($jenis->label().' terlalu besar (maksimal 10 MB sebelum diperkecil).');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($isi);

        if ($mime === 'application/pdf' && str_starts_with($isi, '%PDF-')) {
            return [$isi, 'application/pdf', 'pdf'];
        }

        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new DomainException($jenis->label().' harus berupa foto (JPEG, PNG, WebP) atau PDF.');
        }

        $ukuran = @getimagesizefromstring($isi);

        if ($ukuran === false || $ukuran[0] * $ukuran[1] > self::MAKS_PIKSEL) {
            throw new DomainException($jenis->label().' rusak atau resolusinya terlalu besar.');
        }

        try {
            $jpeg = (new ImageManager(new Driver))->read($isi)->orient()->scaleDown(width: 1600, height: 1600)->toJpeg(quality: 80)->toString();
        } catch (Throwable) {
            throw new DomainException($jenis->label().' tidak dapat dibaca. Coba foto ulang.');
        }

        return [$jpeg, 'image/jpeg', 'jpg'];
    }
}
