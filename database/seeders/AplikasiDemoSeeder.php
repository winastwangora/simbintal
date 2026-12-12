<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Akun\Actions\BuatAkunPetugas;
use App\Modules\Akun\Actions\DaftarPemohon;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Akun\Support\PeranPetugas;
use App\Modules\Notifikasi\Notifications\TindakanMenunggu;
use App\Modules\Usulan\Actions\SiapkanDrafUsulan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Wilayah\Models\DesaKelurahan;
use App\Modules\Wilayah\Models\Jadwal;
use App\Modules\Wilayah\Models\Kecamatan;
use App\Modules\Wilayah\Models\Kuota;
use App\Modules\Wilayah\Models\NominalInsentif;
use App\Modules\Wilayah\Models\TahunAnggaran;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Data DEMO untuk uji browser aplikasi /app (axe-core, tangkapan layar). Akun per peran dengan kata sandi
 * KataSandi123! dan rahasia TOTP tetap untuk peran 2FA. Tidak pernah dijalankan di production.
 */
class AplikasiDemoSeeder extends Seeder
{
    public const SANDI = 'KataSandi123!';

    public const RAHASIA_TOTP = 'JBSWY3DPEHPK3PXP';

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Seeder demo tidak boleh dijalankan di production.');
        }

        $this->call(PermissionSeeder::class);
        $kec = Kecamatan::firstOrCreate(['kode_kemendagri' => '360301'], ['nama' => 'Balaraja']);
        $desa = DesaKelurahan::firstOrCreate(['kode_kemendagri' => '3603012003'], ['kecamatan_id' => $kec->id, 'nama' => 'Cangkudu', 'jenis' => 'desa']);
        $tahun = TahunAnggaran::firstOrCreate(['tahun' => 2027], ['aktif' => true]);

        foreach (['pendaftaran', 'verifikasi_desa', 'verifikasi_kecamatan', 'validasi_kabupaten', 'klarifikasi'] as $tahap) {
            Jadwal::updateOrCreate(['tahun_anggaran_id' => $tahun->id, 'program' => 'guru_ngaji', 'tahap' => $tahap], ['mulai' => now()->subDay(), 'selesai' => now()->addDays(30)]);
        }

        Kuota::unguarded(fn () => Kuota::updateOrCreate(['desa_kelurahan_id' => $desa->id, 'tahun_anggaran_id' => $tahun->id, 'program' => 'guru_ngaji'], ['jumlah' => 5, 'terpilih' => 0]));
        NominalInsentif::updateOrCreate(['tahun_anggaran_id' => $tahun->id, 'program' => 'guru_ngaji'], ['nominal' => 300000]);

        $akun = [
            'operator_desa' => [$desa->id], 'kasi_kecamatan' => [$kec->id], 'camat' => [$kec->id], 'mui_kecamatan' => [$kec->id],
            'admin_kesra' => [null], 'mui_kabupaten' => [null], 'pimpinan' => [null],
        ];

        foreach ($akun as $peran => [$wilayah]) {
            $this->petugas($peran, "{$peran}@demo.test", $wilayah);
        }

        $status = [StatusUsulan::Dikirim, StatusUsulan::DirekomendasikanKecamatan, StatusUsulan::DirekomendasikanKecamatan, StatusUsulan::DiajukanDesa, StatusUsulan::DiverifikasiKecamatan];

        foreach ($status as $i => $s) {
            $this->pemohon($desa->id, 3603011501900001 + $i, "pemohon{$i}@demo.test", $s);
        }

        User::where('email', 'admin_kesra@demo.test')->first()?->notify(new TindakanMenunggu('Usulan menunggu tindakan', 'Status: Direkomendasikan kecamatan.', '/app/verifikasi-kabupaten'));
    }

    private function petugas(string $peran, string $surel, ?int $wilayah): void
    {
        $u = User::where('email', $surel)->first() ?? app(BuatAkunPetugas::class)->jalankan(['nama' => ucwords(str_replace('_', ' ', $peran)), 'email' => $surel, 'peran' => $peran, 'wilayah_id' => $wilayah]);
        $u->forceFill(['status' => StatusAkun::Aktif, 'password' => Hash::make(self::SANDI), 'email_verified_at' => now()])->save();

        if ($peran === 'admin_kesra') {
            $u->givePermissionTo(PeranPetugas::HAK_TAMBAHAN);
        }

        if ($u->wajibDuaFaktor()) {
            $provider = AppAuthentication::make();
            $provider->saveSecret($u, self::RAHASIA_TOTP);
            $provider->saveRecoveryCodes($u, $provider->generateRecoveryCodes());
        }
    }

    private function pemohon(int $desaId, int $nik, string $surel, StatusUsulan $status): void
    {
        $im = imagecreatetruecolor(900, 600);
        ob_start();
        imagejpeg($im);
        $jpeg = (string) ob_get_clean();

        $u = User::where('email', $surel)->first() ?? app(DaftarPemohon::class)->jalankan([
            'nik' => (string) $nik, 'kk' => (string) $nik, 'nama' => 'Pemohon Demo '.substr((string) $nik, -2), 'email' => $surel, 'desa_kelurahan_id' => $desaId, 'program' => 'guru_ngaji',
            'sandi' => self::SANDI, 'sandi_confirmation' => self::SANDI, 'setuju' => '1',
        ], $jpeg);
        $u->forceFill(['status' => StatusAkun::Terverifikasi, 'email_verified_at' => now(), 'password' => Hash::make(self::SANDI)])->save();
        Pemohon::withoutGlobalScopes()->where('user_id', $u->id)->firstOrFail()->forceFill(['rekening_bjb' => '1234567890', 'alamat' => 'Jl. Contoh No. 1'])->save();
        $usulan = Usulan::withoutGlobalScopes()->where('user_id', $u->id)->first() ?? app(SiapkanDrafUsulan::class)->jalankan($u);
        $usulan->forceFill(['status' => $status, 'dikirim_pada' => now(), 'data_program' => ['lama_mengajar_tahun' => 5, 'jumlah_murid' => 20, 'tempat_mengajar' => 'Mushola']])->save();
    }
}
