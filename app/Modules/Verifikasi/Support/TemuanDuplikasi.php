<?php

namespace App\Modules\Verifikasi\Support;

use App\Modules\Akun\Models\Pemohon;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Validasi\Enums\StatusHasil;
use App\Modules\Validasi\Models\HasilValidasi;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\Kuota;
use Illuminate\Support\Collection;

/**
 * A-08, BPMN 05.1-05.2: temuan pemeriksaan massal (NIK ganda, rangkap program, KK sama, kuota terlampaui) atas
 * usulan di meja kabupaten, lengkap dengan usulan pembandingnya, untuk digugurkan atau diklarifikasi Tim Verifikator.
 */
final class TemuanDuplikasi
{
    public const JENIS = ['VAL-02' => 'NIK ganda', 'VAL-03' => 'Rangkap program', 'VAL-04' => 'KK sama', 'VAL-05' => 'Kuota terlampaui'];

    /** @var list<StatusUsulan> */
    public const STATUS_KABUPATEN = [StatusUsulan::DirekomendasikanKecamatan, StatusUsulan::DivalidasiKesra, StatusUsulan::DisetujuiMuiKabupaten];

    /** @return Collection<int, array{kode: string, jenis: string, hasil: StatusHasil, pesan: string, usulan: Usulan, identitas: string, pembanding: Collection<int, Usulan>, keterangan: string|null}> */
    public static function untuk(int $tahunId, ProgramInsentif $program): Collection
    {
        $hasil = HasilValidasi::with(['usulan' => fn ($q) => $q->withoutGlobalScopes()->with(['pemohon' => fn ($p) => $p->withoutGlobalScopes(), 'desaKelurahan.kecamatan'])])
            ->whereIn('kode_aturan', array_keys(self::JENIS))
            ->whereIn('hasil', [StatusHasil::Diblokir->value, StatusHasil::Ditandai->value])
            ->whereHas('usulan', fn ($q) => $q->withoutGlobalScopes()->where('tahun_anggaran_id', $tahunId)->where('program', $program->value)
                ->whereIn('status', array_map(fn (StatusUsulan $s) => $s->value, self::STATUS_KABUPATEN)))
            ->orderBy('kode_aturan')->orderBy('usulan_id')->get();

        $temuan = collect();

        foreach ($hasil as $h) {
            $u = $h->usulan;

            if ($u === null) {
                continue;
            }

            $p = $u->pemohon;
            [$identitas, $pembanding, $keterangan] = match ($h->kode_aturan) {
                'VAL-02', 'VAL-03' => [$p->nikTersamar(), self::pembanding($u, $tahunId, 'nik_hmac', $p->nik_hmac, $h->kode_aturan === 'VAL-02'), null],
                'VAL-04' => ['KK sama', $p->kk_hmac === null ? self::kosong() : self::pembanding($u, $tahunId, 'kk_hmac', $p->kk_hmac, true), null],
                default => [$u->desaKelurahan->nama, self::kosong(), self::kuota($u)],
            };

            $temuan->push(['kode' => $h->kode_aturan, 'jenis' => self::JENIS[$h->kode_aturan], 'hasil' => $h->hasil, 'pesan' => (string) $h->pesan,
                'usulan' => $u, 'identitas' => $identitas, 'pembanding' => $pembanding, 'keterangan' => $keterangan]);
        }

        return $temuan;
    }

    /** @return Collection<int, Usulan> */
    private static function kosong(): Collection
    {
        return collect();
    }

    /** @return Collection<int, Usulan> */
    private static function pembanding(Usulan $u, int $tahunId, string $kolom, string $nilai, bool $programSama): Collection
    {
        $pemohon = Pemohon::withoutGlobalScopes()->where($kolom, $nilai)->whereKeyNot($u->pemohon_id)->pluck('id');

        return Usulan::withoutGlobalScopes()->with('desaKelurahan.kecamatan')->where('tahun_anggaran_id', $tahunId)->whereIn('pemohon_id', $pemohon)
            ->when($programSama, fn ($q) => $q->where('program', $u->program->value), fn ($q) => $q->where('program', '!=', $u->program->value))
            ->whereNotIn('status', [StatusUsulan::Draf->value, StatusUsulan::Ditolak->value, StatusUsulan::TidakDiajukan->value])->get();
    }

    private static function kuota(Usulan $u): string
    {
        $kuota = Kuota::where('desa_kelurahan_id', $u->desa_kelurahan_id)->where('tahun_anggaran_id', $u->tahun_anggaran_id)->where('program', $u->program->value)->value('jumlah');
        $jumlah = Usulan::withoutGlobalScopes()->where('desa_kelurahan_id', $u->desa_kelurahan_id)->where('tahun_anggaran_id', $u->tahun_anggaran_id)
            ->where('program', $u->program->value)->whereIn('status', array_map(fn (StatusUsulan $s) => $s->value, self::STATUS_KABUPATEN))->count();

        return "{$jumlah} usulan, kuota ".($kuota ?? 'belum ditetapkan');
    }
}
