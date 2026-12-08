<?php

namespace App\Modules\Konten\Actions;

use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Konten\Models\Media;
use Illuminate\Support\Facades\DB;

class HapusMedia
{
    /** Berkas dihapus setelah baris terhapus dan tercatat di audit; konten yang memakainya kehilangan gambar utama (FK nullOnDelete). */
    public function jalankan(Media $media): void
    {
        DB::transaction(function () use ($media) {
            $media->delete();
            app(CatatAudit::class)->jalankan('konten.media.hapus', $media, ['ulid' => $media->ulid, 'nama' => $media->nama, 'alt' => $media->alt], null);
        });

        $media->hapusBerkas();
    }
}
