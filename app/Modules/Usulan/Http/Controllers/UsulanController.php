<?php

namespace App\Modules\Usulan\Http\Controllers;

use App\Models\User;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Usulan\Actions\AjukanUlangRevisi;
use App\Modules\Usulan\Actions\KirimUsulan;
use App\Modules\Usulan\Actions\SetujuiPernyataan;
use App\Modules\Usulan\Actions\SiapkanDrafUsulan;
use App\Modules\Usulan\Actions\SimpanDrafUsulan;
use App\Modules\Usulan\Actions\UnggahBerkasUsulan;
use App\Modules\Usulan\Enums\JenisBerkas;
use App\Modules\Usulan\Enums\JenisPernyataan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Usulan\Support\AturanFormulir;
use App\Modules\Validasi\Enums\TahapValidasi;
use App\Modules\Validasi\Models\HasilValidasi;
use App\Modules\Validasi\Support\MesinValidasi;
use App\Modules\Wilayah\Enums\TahapJadwal;
use App\Modules\Wilayah\Models\Jadwal;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

/** E6: formulir, berkas, pernyataan, kirim, dan status usulan milik pemohon yang login. */
class UsulanController
{
    public function tampil(Request $request): View|RedirectResponse
    {
        $user = $this->pengguna($request);

        try {
            $usulan = app(SiapkanDrafUsulan::class)->jalankan($user);
        } catch (DomainException $e) {
            return redirect()->route('app.beranda')->with('galat', $e->getMessage());
        }

        $usulan->load(['berkas', 'pernyataan', 'riwayat', 'desaKelurahan']);
        $pemohon = Pemohon::withoutGlobalScopes()->findOrFail($usulan->pemohon_id);
        $jadwal = Jadwal::where('tahun_anggaran_id', $usulan->tahun_anggaran_id)->where('program', $usulan->program->value)->where('tahap', TahapJadwal::Pendaftaran->value)->first();

        $validasi = $usulan->status->bisaDiubahPemohon()
            ? app(MesinValidasi::class)->jalankan($usulan, TahapValidasi::Input)
            : HasilValidasi::where('usulan_id', $usulan->id)->orderBy('kode_aturan')->get();

        return view('app.usulan.tampil', [
            'usulan' => $usulan,
            'validasi' => $validasi,
            'peringatan' => $usulan->status->bisaDiubahPemohon()
                ? AturanFormulir::peringatan($usulan->program, ['data_program' => $usulan->data_program ?? [], 'kk' => $pemohon->kk, 'rekening_bjb' => $pemohon->rekening_bjb, 'npwp' => $pemohon->npwp])
                : [],
            'pemohon' => $pemohon,
            'jadwal' => $jadwal,
            'jadwalBuka' => $jadwal?->sedangBerlangsung() ?? false,
            'berkas' => $usulan->berkas->keyBy(fn ($b) => $b->jenis->value),
            'urlBerkas' => $usulan->berkas->mapWithKeys(fn ($b) => [$b->jenis->value => URL::temporarySignedRoute('berkas.usulan', now()->addMinutes(5), ['berkas' => $b->ulid])]),
            'setuju' => $usulan->pernyataan->where('versi_teks', JenisPernyataan::VERSI)->map(fn ($p) => $p->jenis->value)->all(),
            'bisaKirim' => $user->can('kirim-usulan') && $user->status === StatusAkun::Terverifikasi && $jadwal?->sedangBerlangsung() === true,
            'sebelumnya' => Usulan::where('user_id', $user->id)->whereKeyNot($usulan->id)->with('tahunAnggaran')->get()->sortByDesc(fn (Usulan $u) => $u->tahunAnggaran->tahun)->values(),
        ]);
    }

    /** REG-08: simpan otomatis; JSON agar dipanggil skrip tanpa memuat ulang halaman. */
    public function simpanDraf(Request $request): JsonResponse
    {
        $user = $this->pengguna($request);
        $usulan = $this->usulanAktif($user);

        try {
            $peringatan = app(SimpanDrafUsulan::class)->jalankan($usulan, $user, $request->only(['data_program', 'kk', 'rekening_bjb', 'npwp']));
        } catch (ValidationException $e) {
            return response()->json(['galat' => $e->errors()], 422);
        } catch (DomainException $e) {
            return response()->json(['pesan' => $e->getMessage()], 409);
        }

        return response()->json(['tersimpan_pada' => now()->format('H:i:s'), 'peringatan' => $peringatan]);
    }

    public function unggah(Request $request, string $jenis): RedirectResponse
    {
        $user = $this->pengguna($request);
        $jenisBerkas = JenisBerkas::tryFrom($jenis) ?? abort(404);
        $usulan = $this->usulanAktif($user);
        $berkas = $request->file('berkas');

        if ($berkas === null || ! $berkas->isValid()) {
            return back()->withErrors([$jenisBerkas->value => 'Pilih berkas terlebih dahulu (maksimal 10 MB).'], 'berkas');
        }

        try {
            app(UnggahBerkasUsulan::class)->jalankan($usulan, $user, $jenisBerkas, (string) file_get_contents($berkas->getRealPath()));
        } catch (DomainException $e) {
            return back()->withErrors([$jenisBerkas->value => $e->getMessage()], 'berkas');
        }

        return redirect()->to(route('app.usulan').'#berkas-'.$jenisBerkas->value)->with('status', $jenisBerkas->label().' tersimpan.');
    }

    public function setuju(Request $request): RedirectResponse
    {
        $user = $this->pengguna($request);
        $usulan = $this->usulanAktif($user);

        try {
            foreach (JenisPernyataan::untuk($usulan->program) as $jenis) {
                if ($request->boolean('pernyataan.'.$jenis->value)) {
                    app(SetujuiPernyataan::class)->jalankan($usulan, $user, $jenis, $request->ip());
                }
            }
        } catch (DomainException $e) {
            return back()->withErrors(['umum' => $e->getMessage()]);
        }

        return redirect()->to(route('app.usulan').'#pernyataan')->with('status', 'Persetujuan tersimpan.');
    }

    public function kirim(Request $request): RedirectResponse
    {
        $user = $this->pengguna($request);
        $usulan = $this->usulanAktif($user);

        try {
            app(KirimUsulan::class)->jalankan($usulan, $user);
        } catch (DomainException $e) {
            return back()->withErrors(['umum' => $e->getMessage()]);
        }

        return redirect()->route('app.usulan')->with('status', 'Usulan terkirim. Pantau statusnya di halaman ini.');
    }

    /** Pemohon mengajukan ulang usulan perlu_revisi setelah memperbaiki data. */
    public function ajukanUlang(Request $request): RedirectResponse
    {
        $user = $this->pengguna($request);
        $usulan = $this->usulanAktif($user);

        try {
            app(AjukanUlangRevisi::class)->jalankan($usulan, $user);
        } catch (DomainException $e) {
            return back()->with('galat', $e->getMessage());
        }

        return back()->with('status', 'Usulan diajukan ulang.');
    }

    /** Aksi pemohon hanya untuk usulan tahun anggaran aktif; usulan tahun lalu hanya dapat dilihat. */
    private function usulanAktif(User $user): Usulan
    {
        return Usulan::where('user_id', $user->id)->where('tahun_anggaran_id', TahunAnggaran::aktif()->id ?? 0)->firstOrFail();
    }

    private function pengguna(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
