<?php

namespace App\Modules\Konten\Actions;

use App\Modules\Konten\Models\Konten;
use App\Modules\Konten\Models\KontenVersi;
use DomainException;

class PulihkanVersiKonten
{
    /** Pemulihan membuat versi baru, tidak menimpa riwayat (CMS-08). */
    public function jalankan(Konten $konten, KontenVersi $versi, ?int $penggunaId = null): Konten
    {
        if ($versi->konten_id !== $konten->id) {
            throw new DomainException('Versi bukan milik konten ini.');
        }

        return app(SimpanKonten::class)->jalankan(
            ['judul' => $versi->judul, 'isi' => $versi->isi, 'ringkasan' => $konten->ringkasan],
            $konten,
            $penggunaId,
        );
    }
}
