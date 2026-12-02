<?php

namespace App\Modules\Konten\Actions;

use App\Modules\Konten\Enums\StatusKonten;
use App\Modules\Konten\Events\KontenDiterbitkan;
use App\Modules\Konten\Events\KontenDiturunkan;
use App\Modules\Konten\Models\Konten;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class UbahStatusKonten
{
    private const TRANSISI = [
        'draf' => ['menunggu_tinjauan', 'terjadwal', 'terbit', 'arsip'],
        'menunggu_tinjauan' => ['draf', 'terjadwal', 'terbit'],
        'terjadwal' => ['draf', 'terbit'],
        'terbit' => ['turun', 'arsip'],
        'turun' => ['draf', 'terbit', 'arsip'],
        'arsip' => ['draf'],
    ];

    public function ajukanTinjauan(Konten $konten): Konten
    {
        return $this->pindah($konten, StatusKonten::MenungguTinjauan);
    }

    public function terbitkan(Konten $konten, ?Carbon $pada = null, ?int $peninjauId = null): Konten
    {
        $terjadwal = $pada !== null && $pada->isFuture();

        return $this->pindah(
            $konten,
            $terjadwal ? StatusKonten::Terjadwal : StatusKonten::Terbit,
            ['terbit_pada' => $terjadwal ? $pada : ($pada ?? now()), 'peninjau_id' => $peninjauId, 'alasan_turun' => null],
        );
    }

    public function turunkan(Konten $konten, string $alasan): Konten
    {
        if (trim($alasan) === '') {
            throw new DomainException('Alasan penurunan wajib diisi.');
        }

        return $this->pindah($konten, StatusKonten::Turun, ['alasan_turun' => $alasan]);
    }

    /** Dipanggil command terjadwal tiap menit (CMS-02). */
    public function terbitkanTerjadwal(): int
    {
        $jumlah = Konten::where('status', StatusKonten::Terjadwal->value)
            ->where('terbit_pada', '<=', now())
            ->update(['status' => StatusKonten::Terbit->value]);

        if ($jumlah > 0) {
            event(new KontenDiterbitkan);
        }

        return $jumlah;
    }

    /** @param  array<string, mixed>  $tambahan */
    private function pindah(Konten $konten, StatusKonten $ke, array $tambahan = []): Konten
    {
        $hasil = DB::transaction(function () use ($konten, $ke, $tambahan) {
            $konten = Konten::whereKey($konten->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($ke->value, self::TRANSISI[$konten->status->value], true)) {
                throw new DomainException("Transisi {$konten->status->value} ke {$ke->value} tidak diizinkan.");
            }

            $konten->update(['status' => $ke] + $tambahan);

            return $konten;
        });

        // Setelah commit agar cache tidak diisi ulang dengan data lama.
        match ($ke) {
            StatusKonten::Terbit, StatusKonten::Terjadwal => event(new KontenDiterbitkan),
            StatusKonten::Turun, StatusKonten::Arsip => event(new KontenDiturunkan),
            default => null,
        };

        return $hasil;
    }
}
