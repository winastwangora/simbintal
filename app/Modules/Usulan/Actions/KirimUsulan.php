<?php

namespace App\Modules\Usulan\Actions;

use App\Models\User;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Usulan\Enums\JenisBerkas;
use App\Modules\Usulan\Enums\JenisPernyataan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Usulan\Support\AturanFormulir;
use App\Modules\Validasi\Enums\StatusHasil;
use App\Modules\Validasi\Enums\TahapValidasi;
use App\Modules\Validasi\Support\MesinValidasi;
use App\Modules\Wilayah\Enums\TahapJadwal;
use App\Modules\Wilayah\Models\Jadwal;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * US-6.5, REG-12: draf menjadi dikirim hanya bila akun terverifikasi, dalam jadwal pendaftaran, isian dan 5 berkas
 * lengkap, pernyataan disetujui, dan NIK belum dipakai usulan lain pada tahun anggaran yang sama (VAL-02/03).
 */
class KirimUsulan
{
    public const GALAT_NIK_GANDA = 'NIK ini sudah tercatat pada usulan lain di tahun anggaran ini.';

    public function jalankan(Usulan $usulan, User $user): Usulan
    {
        if ($usulan->user_id !== $user->id || ! $user->can('kirim-usulan')) {
            throw new AuthorizationException('Anda tidak berwenang mengirim usulan ini.');
        }

        return DB::transaction(function () use ($usulan, $user) {
            $kunci = Usulan::withoutGlobalScopes()->lockForUpdate()->findOrFail($usulan->id);

            if ($kunci->status !== StatusUsulan::Draf) {
                throw new DomainException('Usulan ini sudah dikirim.');
            }

            if ($user->status !== StatusAkun::Terverifikasi) {
                throw new DomainException('Usulan baru dapat dikirim setelah akun Anda diverifikasi operator desa/kelurahan.');
            }

            $jadwal = Jadwal::where('tahun_anggaran_id', $kunci->tahun_anggaran_id)->where('program', $kunci->program->value)->where('tahap', TahapJadwal::Pendaftaran->value)->first();

            if ($jadwal === null || ! $jadwal->sedangBerlangsung()) {
                throw new DomainException('Pendaftaran program ini sedang tidak dibuka.');
            }

            $pemohon = Pemohon::withoutGlobalScopes()->findOrFail($kunci->pemohon_id);
            $isian = ['data_program' => $kunci->data_program ?? [], 'kk' => $pemohon->kk, 'rekening_bjb' => $pemohon->rekening_bjb, 'npwp' => $pemohon->npwp];
            $v = Validator::make($isian, AturanFormulir::aturan($kunci->program, true), AturanFormulir::pesan());

            if ($v->fails()) {
                throw new DomainException('Isian belum lengkap: '.$v->errors()->first());
            }

            $ada = $kunci->berkas()->pluck('jenis')->map(fn ($j) => $j->value)->all();
            $kurang = collect(JenisBerkas::cases())->reject(fn (JenisBerkas $j) => in_array($j->value, $ada, true))->map(fn (JenisBerkas $j) => $j->label());

            if ($kurang->isNotEmpty()) {
                throw new DomainException('Berkas belum lengkap: '.$kurang->implode(', ').'.');
            }

            $disetujui = $kunci->pernyataan()->where('versi_teks', JenisPernyataan::VERSI)->pluck('jenis')->map(fn ($j) => $j->value)->all();

            foreach (JenisPernyataan::untuk($kunci->program) as $p) {
                if (! in_array($p->value, $disetujui, true)) {
                    throw new DomainException('Setujui "'.$p->judul().'" terlebih dahulu.');
                }
            }

            $hasil = app(MesinValidasi::class)->jalankan($kunci, TahapValidasi::Kirim);

            if (MesinValidasi::adaBlokir($hasil)) {
                throw new DomainException('Usulan belum dapat dikirim: '.$hasil->filter(fn ($h) => $h->hasil === StatusHasil::Diblokir)->pluck('pesan')->implode(' '));
            }

            try {
                DB::table('usulan_nik_unik')->insert(['usulan_id' => $kunci->id, 'nik_hmac' => $pemohon->nik_hmac, 'tahun_anggaran_id' => $kunci->tahun_anggaran_id, 'created_at' => now(), 'updated_at' => now()]);
            } catch (UniqueConstraintViolationException) {
                throw new DomainException(self::GALAT_NIK_GANDA);
            }

            $kunci->forceFill(['dikirim_pada' => now(), 'nomor' => $kunci->nomor ?? Usulan::nomorUntuk($kunci)])->save();

            return app(UbahStatusUsulan::class)->jalankan($kunci, StatusUsulan::Dikirim, $user);
        });
    }
}
