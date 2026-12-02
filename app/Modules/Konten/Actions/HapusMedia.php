<?php

namespace App\Modules\Konten\Actions;

use App\Modules\Konten\Models\Media;
use Illuminate\Support\Facades\DB;

class HapusMedia
{
    /** Berkas dihapus; konten yang memakainya kehilangan gambar utama (FK nullOnDelete). */
    public function jalankan(Media $media): void
    {
        DB::transaction(function () use ($media) {
            $media->hapusBerkas();
            $media->delete();
        });
    }
}
