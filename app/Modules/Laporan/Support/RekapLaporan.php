<?php

namespace App\Modules\Laporan\Support;

use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\Kecamatan;

/** US-12.3: rekap jumlah usulan. Memakai Usulan terskop, jadi tiap petugas hanya melihat wilayahnya. */
class RekapLaporan
{
    /**
     * @return array{total: int, status: array<string, int>, program: array<string, int>, kecamatan: array<string, int>}
     */
    public function untuk(int $tahunId, ?ProgramInsentif $program): array
    {
        $dasar = fn () => Usulan::query()->where('tahun_anggaran_id', $tahunId)->when($program, fn ($q) => $q->where('program', $program->value));

        $status = [];
        foreach ($dasar()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status') as $kode => $n) {
            $status[StatusUsulan::from($kode)->label()] = (int) $n;
        }

        $prog = [];
        foreach ($dasar()->selectRaw('program, count(*) as n')->groupBy('program')->pluck('n', 'program') as $kode => $n) {
            $prog[ProgramInsentif::from($kode)->label()] = (int) $n;
        }

        $nama = Kecamatan::query()->pluck('nama', 'id');
        $kec = [];
        foreach ($dasar()->selectRaw('kecamatan_id, count(*) as n')->groupBy('kecamatan_id')->pluck('n', 'kecamatan_id') as $id => $n) {
            $kec[(string) ($nama[$id] ?? "#{$id}")] = (int) $n;
        }
        ksort($kec);

        return ['total' => array_sum($status), 'status' => $status, 'program' => $prog, 'kecamatan' => $kec];
    }
}
