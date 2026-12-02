<?php

namespace App\Modules\Usulan\Actions;

use App\Models\User;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Usulan\Enums\JenisBerkas;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Berkas;
use App\Modules\Usulan\Models\RiwayatStatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * REG-01, REG-02, REG-13: draf dibuat otomatis untuk pemohon pada tahun anggaran aktif. Program dan KTP-el
 * dari akun terisi otomatis. Akun yang masih menunggu verifikasi boleh menyiapkan draf (REG-12).
 */
class SiapkanDrafUsulan
{
    public function jalankan(User $user): Usulan
    {
        if (! $user->can('buat-usulan')) {
            throw new AuthorizationException('Anda tidak berwenang membuat usulan.');
        }

        if (! $user->status->bolehMasuk()) {
            throw new DomainException('Akun Anda belum dapat menyiapkan usulan.');
        }

        $tahun = TahunAnggaran::aktif() ?? throw new DomainException('Belum ada tahun anggaran aktif.');
        $pemohon = Pemohon::withoutGlobalScopes()->where('user_id', $user->id)->first() ?? throw new DomainException('Data pemohon tidak ditemukan.');

        $ada = Usulan::where('user_id', $user->id)->where('tahun_anggaran_id', $tahun->id)->first();

        if ($ada !== null) {
            return $ada;
        }

        return DB::transaction(function () use ($user, $tahun, $pemohon) {
            $pemohon->loadMissing('desaKelurahan');

            $usulan = Usulan::create([
                'pemohon_id' => $pemohon->id,
                'user_id' => $user->id,
                'program' => $pemohon->program,
                'tahun_anggaran_id' => $tahun->id,
                'desa_kelurahan_id' => $pemohon->desa_kelurahan_id,
                'kecamatan_id' => $pemohon->desaKelurahan->kecamatan_id,
                'status' => StatusUsulan::Draf,
                'data_program' => [],
            ]);

            RiwayatStatusUsulan::create(['usulan_id' => $usulan->id, 'dari' => null, 'ke' => StatusUsulan::Draf, 'user_id' => $user->id]);

            // REG-02: KTP-el dari akun disalin sebagai berkas usulan (berkas akun tetap utuh).
            if ($pemohon->ktp_path !== null && Storage::disk('private')->exists($pemohon->ktp_path)) {
                $isi = (string) Storage::disk('private')->get($pemohon->ktp_path);
                $path = "berkas-usulan/{$usulan->ulid}/ktp-".Str::ulid().'.jpg';
                Storage::disk('private')->put($path, $isi);
                Berkas::create(['usulan_id' => $usulan->id, 'jenis' => JenisBerkas::Ktp, 'path' => $path, 'mime' => 'image/jpeg', 'ukuran' => strlen($isi), 'sha256' => hash('sha256', $isi)]);
            }

            return $usulan;
        });
    }
}
