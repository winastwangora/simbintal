<?php

namespace App\Modules\Verifikasi\Http\Controllers;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Validasi\Models\HasilValidasi;
use App\Modules\Verifikasi\Actions\AjukanUsulanDesa;
use App\Modules\Verifikasi\Actions\BatalPilihUsulanDesa;
use App\Modules\Verifikasi\Actions\BuatSuratPengantar;
use App\Modules\Verifikasi\Actions\KembalikanUsulanDesa;
use App\Modules\Verifikasi\Actions\PilihUsulanDesa;
use App\Modules\Verifikasi\Actions\TutupPemilihanDesa;
use App\Modules\Verifikasi\Actions\UnggahSuratPengantar;
use App\Modules\Verifikasi\Models\SuratPengantar;
use App\Modules\Verifikasi\Support\DaftarTerpilih;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TahapJadwal;
use App\Modules\Wilayah\Models\Jadwal;
use App\Modules\Wilayah\Models\Kuota;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** E8 (US-8.1..8.4): operator desa/kelurahan memilih usulan sesuai kuota, membuat surat pengantar, dan mengajukan. */
class VerifikasiDesaController
{
    public function index(Request $request): View
    {
        $user = $this->operator($request);
        $tahun = TahunAnggaran::aktif();
        $desaId = (int) $user->wilayah_id;

        $status = collect(StatusUsulan::cases())->first(fn (StatusUsulan $s) => $s->value === $request->query('status'));
        $program = ProgramInsentif::tryFrom((string) $request->query('program'));

        $daftar = Usulan::with(['pemohon.pengguna'])
            ->where('status', '!=', StatusUsulan::Draf->value)
            ->when($tahun, fn ($q) => $q->where('tahun_anggaran_id', $tahun->id))
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->when($program, fn ($q) => $q->where('program', $program->value))
            ->latest('dikirim_pada')
            ->paginate(15)
            ->withQueryString();

        $ringkasan = collect(ProgramInsentif::cases())->map(function (ProgramInsentif $p) use ($tahun, $desaId) {
            $kuota = $tahun ? Kuota::where('desa_kelurahan_id', $desaId)->where('tahun_anggaran_id', $tahun->id)->where('program', $p->value)->first() : null;
            $surat = $tahun ? SuratPengantar::where('desa_kelurahan_id', $desaId)->where('tahun_anggaran_id', $tahun->id)->where('program', $p->value)->first() : null;

            return ['program' => $p, 'kuota' => $kuota, 'surat' => $surat];
        });

        return view('app.verifikasi-desa.index', [
            'daftar' => $daftar, 'ringkasan' => $ringkasan, 'tahun' => $tahun,
            'status' => $status, 'program' => $program, 'statusOpsi' => [StatusUsulan::Dikirim, StatusUsulan::DiajukanDesa, StatusUsulan::TidakDiajukan],
        ]);
    }

    public function tampil(Request $request, Usulan $usulan): View
    {
        $this->operator($request);
        $usulan->load(['berkas', 'pemohon.pengguna', 'riwayat']);

        // NIK penuh dibandingkan dengan KTP-el; setiap pembukaan dicatat tanpa memuat NIK-nya.
        app(CatatAudit::class)->jalankan('usulan.lihat_nik', $usulan, null, null, $request->user()?->getKey());

        $kuota = Kuota::where('desa_kelurahan_id', $usulan->desa_kelurahan_id)->where('tahun_anggaran_id', $usulan->tahun_anggaran_id)->where('program', $usulan->program->value)->first();
        $jadwal = Jadwal::where('tahun_anggaran_id', $usulan->tahun_anggaran_id)->where('program', $usulan->program->value)->where('tahap', TahapJadwal::VerifikasiDesa->value)->first();
        $terkunci = SuratPengantar::where('desa_kelurahan_id', $usulan->desa_kelurahan_id)->where('tahun_anggaran_id', $usulan->tahun_anggaran_id)->where('program', $usulan->program->value)->whereNotNull('diajukan_pada')->exists();

        return view('app.verifikasi-desa.tampil', [
            'usulan' => $usulan,
            'pemohon' => $usulan->pemohon,
            'kuota' => $kuota,
            'validasi' => HasilValidasi::where('usulan_id', $usulan->id)->orderBy('kode_aturan')->get(),
            'urlBerkas' => $usulan->berkas->mapWithKeys(fn ($b) => [$b->jenis->value => URL::temporarySignedRoute('berkas.usulan', now()->addMinutes(5), ['berkas' => $b->ulid])]),
            'urlKtp' => $usulan->pemohon->ktp_path ? URL::temporarySignedRoute('berkas.ktp', now()->addMinutes(5), ['pemohon' => $usulan->pemohon->ulid]) : null,
            'bisaUbah' => $jadwal?->sedangBerlangsung() === true && ! $terkunci && $usulan->status === StatusUsulan::Dikirim,
        ]);
    }

    public function pilih(Request $request, Usulan $usulan): RedirectResponse
    {
        return $this->lakukan($request, fn (User $u) => app(PilihUsulanDesa::class)->jalankan($usulan, $u), 'Usulan dipilih.', back());
    }

    public function kembalikan(Request $request, Usulan $usulan): RedirectResponse
    {
        $data = $request->validate(['catatan' => ['required', 'string', 'max:1000']]);

        return $this->lakukan($request, fn (User $u) => app(KembalikanUsulanDesa::class)->jalankan($usulan, $u, $data['catatan']), 'Usulan dikembalikan ke pemohon.', back());
    }

    public function batalPilih(Request $request, Usulan $usulan): RedirectResponse
    {
        return $this->lakukan($request, fn (User $u) => app(BatalPilihUsulanDesa::class)->jalankan($usulan, $u), 'Pilihan dibatalkan.', back());
    }

    public function surat(Request $request, string $program): View
    {
        $user = $this->operator($request);
        $p = ProgramInsentif::tryFrom($program) ?? abort(404);
        $tahun = TahunAnggaran::aktif() ?? abort(404);
        $desaId = (int) $user->wilayah_id;

        $surat = SuratPengantar::where('desa_kelurahan_id', $desaId)->where('tahun_anggaran_id', $tahun->id)->where('program', $p->value)->first();
        $sidik = DaftarTerpilih::sidik($desaId, $tahun->id, $p);
        $kuota = Kuota::where('desa_kelurahan_id', $desaId)->where('tahun_anggaran_id', $tahun->id)->where('program', $p->value)->first();
        $jadwal = Jadwal::where('tahun_anggaran_id', $tahun->id)->where('program', $p->value)->where('tahap', TahapJadwal::VerifikasiDesa->value)->first();

        return view('app.verifikasi-desa.surat', [
            'program' => $p, 'tahun' => $tahun, 'surat' => $surat, 'kuota' => $kuota,
            'terpilih' => DaftarTerpilih::terpilih($desaId, $tahun->id, $p)->with('pemohon.pengguna')->orderBy('id')->get(),
            'draf' => $surat?->path_draf !== null && $surat->sidik_draf === $sidik,
            'ttd' => $surat?->path_ttd !== null && $surat->sidik_ttd === $sidik,
            'buka' => $jadwal?->sedangBerlangsung() === true,
            'urlDraf' => $surat?->path_draf ? URL::temporarySignedRoute('berkas.surat', now()->addMinutes(5), ['tahun' => $tahun->id, 'program' => $p->value, 'jenis' => 'draf']) : null,
            'urlTtd' => $surat?->path_ttd ? URL::temporarySignedRoute('berkas.surat', now()->addMinutes(5), ['tahun' => $tahun->id, 'program' => $p->value, 'jenis' => 'ttd']) : null,
        ]);
    }

    public function buatSurat(Request $request, string $program): RedirectResponse
    {
        $p = ProgramInsentif::tryFrom($program) ?? abort(404);
        $tahun = TahunAnggaran::aktif() ?? abort(404);

        return $this->lakukan($request, fn (User $u) => app(BuatSuratPengantar::class)->jalankan($u, $tahun, $p), 'Surat pengantar dibuat. Cetak, tanda tangani, lalu unggah.', back());
    }

    public function unggahSurat(Request $request, string $program): RedirectResponse
    {
        $p = ProgramInsentif::tryFrom($program) ?? abort(404);
        $tahun = TahunAnggaran::aktif() ?? abort(404);
        $berkas = $request->file('surat');

        if ($berkas === null || ! $berkas->isValid()) {
            return back()->with('galat', 'Pilih berkas PDF terlebih dahulu (maksimal 5 MB).');
        }

        return $this->lakukan($request, fn (User $u) => app(UnggahSuratPengantar::class)->jalankan($u, $tahun, $p, (string) file_get_contents($berkas->getRealPath())), 'Surat bertanda tangan diunggah.', back());
    }

    public function ajukan(Request $request, string $program): RedirectResponse
    {
        $p = ProgramInsentif::tryFrom($program) ?? abort(404);
        $tahun = TahunAnggaran::aktif() ?? abort(404);
        $n = 0;
        $r = $this->lakukan($request, function (User $u) use ($tahun, $p, &$n) {
            $n = app(AjukanUsulanDesa::class)->jalankan($u, $tahun, $p);
        }, 'Usulan diajukan ke kecamatan.', back());

        return $n > 0 ? $r->with('status', "{$n} usulan diajukan ke kecamatan.") : $r;
    }

    public function tutup(Request $request, string $program): RedirectResponse
    {
        $p = ProgramInsentif::tryFrom($program) ?? abort(404);
        $tahun = TahunAnggaran::aktif() ?? abort(404);
        $n = 0;
        $r = $this->lakukan($request, function (User $u) use ($tahun, $p, &$n) {
            $n = app(TutupPemilihanDesa::class)->jalankan((int) $u->wilayah_id, $tahun->id, $p, $u);
        }, 'Pemilihan ditutup.', back());

        return $r->with('status', "Pemilihan ditutup. {$n} usulan tidak terpilih.");
    }

    public function berkasSurat(Request $request, int $tahun, string $program, string $jenis): StreamedResponse
    {
        $user = $this->operator($request);
        $p = ProgramInsentif::tryFrom($program) ?? abort(404);
        $surat = SuratPengantar::where('desa_kelurahan_id', (int) $user->wilayah_id)->where('tahun_anggaran_id', $tahun)->where('program', $p->value)->firstOrFail();
        $path = match ($jenis) {
            'draf' => $surat->path_draf, 'ttd' => $surat->path_ttd, default => abort(404)
        };
        abort_if($path === null || ! Storage::disk('private')->exists($path), 404);
        app(CatatAudit::class)->jalankan('surat_pengantar.unduh', $surat, null, ['jenis' => $jenis], $user->getKey());

        return Storage::disk('private')->response($path, "surat-pengantar-{$jenis}.pdf", [
            'Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    private function operator(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->can('verifikasi-desa') || ! $user->hasRole('operator_desa')) {
            throw new AuthorizationException('Anda tidak berwenang.');
        }

        return $user;
    }

    /** @param  callable(User): mixed  $aksi */
    private function lakukan(Request $request, callable $aksi, string $sukses, RedirectResponse $kembali): RedirectResponse
    {
        $user = $this->operator($request);

        try {
            $aksi($user);
        } catch (DomainException $e) {
            return $kembali->with('galat', $e->getMessage());
        }

        return $kembali->with('status', $sukses);
    }
}
