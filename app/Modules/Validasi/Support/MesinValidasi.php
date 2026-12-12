<?php

namespace App\Modules\Validasi\Support;

use App\Modules\Akun\Models\Pemohon;
use App\Modules\Usulan\Enums\JenisPernyataan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Validasi\Enums\StatusHasil;
use App\Modules\Validasi\Enums\TahapValidasi;
use App\Modules\Validasi\Models\HasilValidasi;
use App\Modules\Validasi\Rules\AturanValidasi;
use App\Modules\Validasi\Rules\Val01FormatNik;
use App\Modules\Validasi\Rules\Val02NikGandaProgram;
use App\Modules\Validasi\Rules\Val03NikRangkap;
use App\Modules\Validasi\Rules\Val04KkGanda;
use App\Modules\Validasi\Rules\Val05KuotaDesa;
use App\Modules\Validasi\Rules\Val06SyaratGuruNgaji;
use App\Modules\Validasi\Rules\Val07Val08Pernyataan;
use App\Modules\Validasi\Rules\Val09KelengkapanBerkas;
use App\Modules\Wilayah\Enums\TindakanAturan;
use App\Modules\Wilayah\Models\ParameterAturan;
use Illuminate\Support\Collection;

/**
 * PRD 9: memuat parameter aturan aktif (di-cache per tahun anggaran dan program), menjalankan aturan yang berlaku,
 * menerapkan tindakan dari parameter, dan menyimpan hasil (upsert per usulan per kode aturan).
 */
class MesinValidasi
{
    /** @var list<AturanValidasi>|null */
    private ?array $aturan = null;

    /** @return list<AturanValidasi> */
    public function aturan(): array
    {
        return $this->aturan ??= [
            new Val01FormatNik, new Val02NikGandaProgram, new Val03NikRangkap, new Val04KkGanda, new Val05KuotaDesa,
            new Val06SyaratGuruNgaji,
            new Val07Val08Pernyataan('VAL-07', JenisPernyataan::BukanKetuaRtRw),
            new Val07Val08Pernyataan('VAL-08', JenisPernyataan::TidakMenerimaBantuan),
            new Val09KelengkapanBerkas,
        ];
    }

    /** @return Collection<int, HasilValidasi> */
    public function jalankan(Usulan $usulan, TahapValidasi $tahap): Collection
    {
        $pemohon = $usulan->relationLoaded('pemohon') && $usulan->pemohon instanceof Pemohon
            ? $usulan->pemohon
            : Pemohon::withoutGlobalScopes()->findOrFail($usulan->pemohon_id);
        $parameter = ParameterAturan::aktif($usulan->tahun_anggaran_id, $usulan->program);
        $sekarang = now();
        $baris = [];
        $kodeAktif = [];

        foreach ($this->aturan() as $aturan) {
            $p = $parameter->get($aturan->kode());

            if ($p === null || ! $aturan->berlakuUntuk($usulan->program)) {
                continue;
            }

            $kodeAktif[] = $aturan->kode();
            $mentah = $aturan->periksa(new KonteksValidasi($usulan, $pemohon, $tahap, $p));

            $status = match ($mentah->hasil) {
                HasilAturan::GAGAL => $p->tindakan === TindakanAturan::Blokir ? StatusHasil::Diblokir : StatusHasil::Ditandai,
                HasilAturan::PERLU_MANUSIA => StatusHasil::PerluManusia,
                default => StatusHasil::Lolos,
            };

            $baris[] = [
                'usulan_id' => $usulan->id, 'kode_aturan' => $aturan->kode(), 'tahap' => $tahap->value, 'hasil' => $status->value,
                'tindakan' => $p->tindakan->value, 'pesan' => $mentah->pesan, 'dijalankan_pada' => $sekarang,
            ];
        }

        if ($baris !== []) {
            HasilValidasi::upsert($baris, ['usulan_id', 'kode_aturan'], ['tahap', 'hasil', 'tindakan', 'pesan', 'dijalankan_pada']);
        }

        // Aturan yang dinonaktifkan atau tidak berlaku lagi tidak meninggalkan hasil lama.
        HasilValidasi::where('usulan_id', $usulan->id)->whereNotIn('kode_aturan', $kodeAktif)->delete();

        return HasilValidasi::where('usulan_id', $usulan->id)->orderBy('kode_aturan')->get();
    }

    /** @param  Collection<int, HasilValidasi>  $hasil */
    public static function adaBlokir(Collection $hasil): bool
    {
        return $hasil->contains(fn (HasilValidasi $h) => $h->hasil === StatusHasil::Diblokir);
    }
}
