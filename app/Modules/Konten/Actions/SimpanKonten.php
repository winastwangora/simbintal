<?php

namespace App\Modules\Konten\Actions;

use App\Modules\Konten\Enums\StatusKonten;
use App\Modules\Konten\Events\KontenDiubah;
use App\Modules\Konten\Models\Konten;
use App\Modules\Konten\Support\SanitasiHtml;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SimpanKonten
{
    /**
     * @param  array{tipe?: string, judul: string, slug?: string|null, ringkasan?: string|null, isi?: string|null, gambar_utama_id?: int|null}  $data
     */
    public function jalankan(array $data, ?Konten $konten = null, ?int $penggunaId = null): Konten
    {
        $hasil = DB::transaction(function () use ($data, $konten, $penggunaId) {
            $isi = SanitasiHtml::bersihkan($data['isi'] ?? null);

            $atribut = [
                'judul' => $data['judul'],
                'ringkasan' => $data['ringkasan'] ?? null,
                'isi' => $isi,
            ];

            if (array_key_exists('gambar_utama_id', $data)) {
                $atribut['gambar_utama_id'] = $data['gambar_utama_id'];
            }

            if ($konten === null) {
                $konten = Konten::create($atribut + [
                    'tipe' => $data['tipe'],
                    'slug' => $this->slugUnik($data['slug'] ?? $data['judul']),
                    'status' => StatusKonten::Draf,
                    'penulis_id' => $penggunaId,
                ]);
            } else {
                $konten->update($atribut);
            }

            $konten->versi()->create([
                'judul' => $konten->judul,
                'isi' => $konten->isi,
                'dibuat_oleh' => $penggunaId,
            ]);

            return $konten;
        });

        // Perubahan pada konten yang sudah tayang harus tampil segera.
        if (in_array($hasil->status, [StatusKonten::Terbit, StatusKonten::Terjadwal], true)) {
            event(new KontenDiubah);
        }

        return $hasil;
    }

    private function slugUnik(string $sumber): string
    {
        $dasar = Str::slug($sumber) ?: 'konten';
        $slug = $dasar;
        $i = 2;

        while (Konten::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $dasar.'-'.$i++;
        }

        return $slug;
    }
}
