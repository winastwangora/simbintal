<?php

namespace App\Modules\Nominatif\Actions;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Nominatif\Models\DaftarNominatif;
use App\Modules\Usulan\Actions\UbahStatusUsulan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Validasi\Enums\StatusHasil;
use App\Modules\Validasi\Models\HasilValidasi;
use App\Modules\Verifikasi\Support\KonteksKabupaten;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\Kuota;
use App\Modules\Wilayah\Models\NominalInsentif;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * US-10.3, VKB-04, G2: kunci daftar nominatif hanya bila validasi massal terakhir lebih baru daripada perubahan usulan
 * terakhir, nominal insentif sudah ditetapkan, tidak ada aturan blokir yang gagal, dan kuota desa/kelurahan tidak terlampaui. Simpanan pemohon pada usulan
 * Draf atau Perlu Revisi tidak dihitung; usulan itu baru memengaruhi hasil validasi setelah dikirim atau diajukan ulang.
 */
class KunciDaftarNominatif
{
    /** @return int jumlah usulan dikunci */
    public function jalankan(User $user, TahunAnggaran $tahun, ProgramInsentif $program): int
    {
        KonteksKabupaten::otorisasi($user, 'admin_kesra', 'kunci-nominatif');

        return DB::transaction(function () use ($user, $tahun, $program) {
            $daftar = DaftarNominatif::firstOrCreate(['tahun_anggaran_id' => $tahun->id, 'program' => $program->value]);
            $daftar = DaftarNominatif::lockForUpdate()->findOrFail($daftar->id);

            if ($daftar->terkunci) {
                throw new DomainException('Daftar nominatif program ini sudah dikunci.');
            }

            $usulan = Usulan::withoutGlobalScopes()->where('tahun_anggaran_id', $tahun->id)->where('program', $program->value)->where('status', StatusUsulan::DisetujuiMuiKabupaten->value)->orderBy('id')->get();

            if ($usulan->isEmpty()) {
                throw new DomainException('Belum ada usulan yang disetujui MUI Kabupaten.');
            }

            NominalInsentif::wajib($tahun->id, $program);

            $terakhir = Usulan::withoutGlobalScopes()->where('tahun_anggaran_id', $tahun->id)->where('program', $program->value)
                ->whereNotIn('status', [StatusUsulan::Draf->value, StatusUsulan::PerluRevisi->value])
                ->max('updated_at');

            if ($daftar->validasi_massal_pada === null || ($terakhir !== null && $daftar->validasi_massal_pada->lt($terakhir))) {
                throw new DomainException('Jalankan validasi massal terlebih dahulu; hasil terakhir lebih lama daripada perubahan usulan.');
            }

            if (HasilValidasi::whereIn('usulan_id', $usulan->pluck('id'))->where('hasil', StatusHasil::Diblokir->value)->exists()) {
                throw new DomainException('Masih ada usulan dengan aturan validasi berstatus blokir.');
            }

            foreach ($usulan->groupBy('desa_kelurahan_id') as $desaId => $kelompok) {
                $kuota = Kuota::where('desa_kelurahan_id', $desaId)->where('tahun_anggaran_id', $tahun->id)->where('program', $program->value)->first();

                if ($kuota === null || ($kuota->jumlah !== null && $kelompok->count() > $kuota->jumlah)) {
                    throw new DomainException('Jumlah usulan melampaui kuota desa/kelurahan (atau kuota belum ditetapkan).');
                }
            }

            $ubah = app(UbahStatusUsulan::class);

            foreach ($usulan as $u) {
                $ubah->jalankan($u, StatusUsulan::Nominatif, $user, 'Daftar nominatif dikunci.', true);
            }

            $daftar->forceFill(['terkunci' => true, 'dikunci_oleh' => $user->id, 'dikunci_pada' => now()])->save();
            app(CatatAudit::class)->jalankan('nominatif.kunci', $daftar, null, ['program' => $program->value, 'jumlah' => $usulan->count()], $user->getKey());

            return $usulan->count();
        });
    }
}
