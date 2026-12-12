<?php

namespace App\Modules\Notifikasi\Listeners;

use App\Modules\Notifikasi\Support\Pemberitahuan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Events\StatusUsulanBerubah;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Verifikasi\Models\RekapKecamatan;

/**
 * US-12.1: petugas jenjang berikutnya diberi tahu ketika usulan sampai ke mejanya. Admin Kesra baru diberi tahu
 * setelah rekap kecamatan ditutup (TutupRekapKecamatan mengirim ringkasannya); usulan yang direkomendasikan ulang
 * setelah klarifikasi diberitahukan satu per satu. Aksi massal tidak diberitahukan per usulan.
 */
class PemberitahuanPetugas
{
    public function handle(StatusUsulanBerubah $e): void
    {
        if ($e->massal) {
            return;
        }

        $usulan = Usulan::withoutGlobalScopes()->with('desaKelurahan')->find($e->usulanId);

        if ($usulan === null) {
            return;
        }

        $kecamatanId = $usulan->desaKelurahan->kecamatan_id;

        [$penerima, $tautan] = match ($e->ke) {
            StatusUsulan::Dikirim => [Pemberitahuan::operatorDesa($usulan->desa_kelurahan_id), '/app/verifikasi-desa'],
            StatusUsulan::DiajukanDesa => [Pemberitahuan::kecamatan(['kasi_kecamatan'], $kecamatanId), '/app/verifikasi-kecamatan'],
            StatusUsulan::DiverifikasiKecamatan => [Pemberitahuan::kecamatan(['camat', 'mui_kecamatan'], $kecamatanId), '/app/verifikasi-kecamatan'],
            StatusUsulan::DirekomendasikanKecamatan => [$this->rekapDitutup($usulan) ? Pemberitahuan::petugas(['admin_kesra']) : collect(), '/app/verifikasi-kabupaten'],
            StatusUsulan::DisetujuiMuiKabupaten => [Pemberitahuan::petugas(['admin_kesra']), '/app/verifikasi-kabupaten'],
            StatusUsulan::DivalidasiKesra => [Pemberitahuan::petugas(['mui_kabupaten']), '/app/verifikasi-kabupaten'],
            default => [collect(), ''],
        };

        $judul = $e->ke === StatusUsulan::Dikirim ? 'Usulan baru masuk' : 'Usulan menunggu tindakan';
        $isi = 'Status: '.$e->ke->label().'. Desa/Kelurahan '.$usulan->desaKelurahan->nama.'.';

        Pemberitahuan::kirim($penerima, $judul, $isi, $tautan);
    }

    private function rekapDitutup(Usulan $usulan): bool
    {
        return RekapKecamatan::where('kecamatan_id', $usulan->desaKelurahan->kecamatan_id)->where('tahun_anggaran_id', $usulan->tahun_anggaran_id)
            ->where('program', $usulan->program->value)->value('status') === 'ditutup';
    }
}
