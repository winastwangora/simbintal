<?php

namespace App\Modules\Verifikasi\Http\Controllers;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Validasi\Models\HasilValidasi;
use App\Modules\Verifikasi\Actions\BeriRekomendasiKecamatan;
use App\Modules\Verifikasi\Actions\BuatBeritaAcara;
use App\Modules\Verifikasi\Actions\PutuskanVerifikasiKecamatan;
use App\Modules\Verifikasi\Actions\TutupRekapKecamatan;
use App\Modules\Verifikasi\Actions\UnggahBeritaAcara;
use App\Modules\Verifikasi\Models\KeputusanVerifikasi;
use App\Modules\Verifikasi\Models\RekapKecamatan;
use App\Modules\Verifikasi\Support\KonteksKecamatan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Enums\TahapJadwal;
use App\Modules\Wilayah\Models\Jadwal;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** E9: Kasi PMD memverifikasi, Camat dan Ketua MUI Kecamatan merekomendasikan, Kasi menutup rekap dengan Berita Acara. */
class VerifikasiKecamatanController
{
    private const PERAN = ['kasi_kecamatan', 'camat', 'mui_kecamatan'];

    public function index(Request $request): View
    {
        $user = $this->petugas($request);
        $peran = $this->peran($user);
        $tahun = TahunAnggaran::aktif();

        $bawaan = $peran === 'kasi_kecamatan' ? StatusUsulan::DiajukanDesa : StatusUsulan::DiverifikasiKecamatan;
        $pilihan = [StatusUsulan::DiajukanDesa, StatusUsulan::DiverifikasiKecamatan, StatusUsulan::DirekomendasikanKecamatan, StatusUsulan::PerluRevisi, StatusUsulan::Ditolak];
        $status = collect($pilihan)->first(fn (StatusUsulan $s) => $s->value === $request->query('status')) ?? $bawaan;
        $program = ProgramInsentif::tryFrom((string) $request->query('program'));

        $daftar = Usulan::with(['pemohon.pengguna', 'desaKelurahan'])
            ->when($tahun, fn ($q) => $q->where('tahun_anggaran_id', $tahun->id))
            ->where('status', $status->value)
            ->when($program, fn ($q) => $q->where('program', $program->value))
            ->oldest('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('app.verifikasi-kecamatan.index', ['daftar' => $daftar, 'status' => $status, 'pilihan' => $pilihan, 'peran' => $peran, 'tahun' => $tahun, 'program' => $program]);
    }

    public function tampil(Request $request, Usulan $usulan): View
    {
        $user = $this->petugas($request);
        $peran = $this->peran($user);
        $usulan->load(['berkas', 'pemohon.pengguna', 'desaKelurahan', 'riwayat']);

        app(CatatAudit::class)->jalankan('usulan.lihat_nik', $usulan, null, null, $user->getKey());

        $jadwal = Jadwal::where('tahun_anggaran_id', $usulan->tahun_anggaran_id)->where('program', $usulan->program->value)->where('tahap', TahapJadwal::VerifikasiKecamatan->value)->first();
        $rekap = RekapKecamatan::where('kecamatan_id', $usulan->kecamatan_id)->where('tahun_anggaran_id', $usulan->tahun_anggaran_id)->where('program', $usulan->program->value)->first();
        $keputusan = KeputusanVerifikasi::where('usulan_id', $usulan->id)->latest('id')->get();
        $sudah = $keputusan->where('berlaku', true)->where('jenjang', $peran)->isNotEmpty();
        $buka = $jadwal?->sedangBerlangsung() === true && $rekap?->ditutup() !== true;

        return view('app.verifikasi-kecamatan.tampil', [
            'usulan' => $usulan, 'pemohon' => $usulan->pemohon, 'peran' => $peran, 'keputusan' => $keputusan,
            'validasi' => HasilValidasi::where('usulan_id', $usulan->id)->orderBy('kode_aturan')->get(),
            'urlBerkas' => $usulan->berkas->mapWithKeys(fn ($b) => [$b->jenis->value => ['url' => URL::temporarySignedRoute('berkas.usulan', now()->addMinutes(5), ['berkas' => $b->ulid]), 'pdf' => $b->mime === 'application/pdf']]),
            'urlKtp' => $usulan->pemohon->ktp_path ? URL::temporarySignedRoute('berkas.ktp', now()->addMinutes(5), ['pemohon' => $usulan->pemohon->ulid]) : null,
            'bisaKasi' => $peran === 'kasi_kecamatan' && $buka && $usulan->status === StatusUsulan::DiajukanDesa,
            'bisaRekomendasi' => $peran !== 'kasi_kecamatan' && $buka && $usulan->status === StatusUsulan::DiverifikasiKecamatan && ! $sudah,
        ]);
    }

    public function putuskan(Request $request, Usulan $usulan): RedirectResponse
    {
        $data = $request->validate(['keputusan' => ['required', 'in:'.implode(',', PutuskanVerifikasiKecamatan::KEPUTUSAN)], 'catatan' => ['nullable', 'string', 'max:1000']]);

        return $this->lakukan($request, fn (User $u) => app(PutuskanVerifikasiKecamatan::class)->jalankan($usulan, $u, $data['keputusan'], $data['catatan'] ?? null), 'Keputusan dicatat.');
    }

    public function rekomendasi(Request $request, Usulan $usulan): RedirectResponse
    {
        $data = $request->validate(['keputusan' => ['required', 'in:merekomendasikan,mengembalikan'], 'catatan' => ['nullable', 'string', 'max:1000']]);

        return $this->lakukan($request, fn (User $u) => app(BeriRekomendasiKecamatan::class)->jalankan($usulan, $u, $this->peran($u), $data['keputusan'] === 'merekomendasikan', $data['catatan'] ?? null), 'Rekomendasi dicatat.');
    }

    public function rekap(Request $request, string $program): View
    {
        $user = $this->kasi($request);
        $p = ProgramInsentif::tryFrom($program) ?? abort(404);
        $tahun = TahunAnggaran::aktif() ?? abort(404);
        $kecId = (int) $user->wilayah_id;

        $rekap = RekapKecamatan::with('beritaAcara')->where('kecamatan_id', $kecId)->where('tahun_anggaran_id', $tahun->id)->where('program', $p->value)->first();
        $ba = $rekap?->beritaAcara;
        $sidik = KonteksKecamatan::sidikRekomendasi($kecId, $tahun->id, $p);
        $url = fn (string $jenis) => URL::temporarySignedRoute('berkas.berita-acara', now()->addMinutes(5), ['tahun' => $tahun->id, 'program' => $p->value, 'jenis' => $jenis]);

        return view('app.verifikasi-kecamatan.rekap', [
            'program' => $p, 'tahun' => $tahun, 'rekap' => $rekap, 'belumFinal' => KonteksKecamatan::jumlahBelumFinal($kecId, $tahun->id, $p),
            'direkomendasikan' => KonteksKecamatan::usulan($kecId, $tahun->id, $p)->where('status', StatusUsulan::DirekomendasikanKecamatan->value)->with('pemohon.pengguna')->orderBy('id')->get(),
            'draf' => $ba?->path_draf !== null && $ba->sidik_draf === $sidik, 'ttd' => $ba?->path_ttd !== null && $ba->sidik_ttd === $sidik,
            'urlDraf' => $ba?->path_draf ? $url('draf') : null, 'urlTtd' => $ba?->path_ttd ? $url('ttd') : null,
        ]);
    }

    public function buatBa(Request $request, string $program): RedirectResponse
    {
        $p = ProgramInsentif::tryFrom($program) ?? abort(404);
        $tahun = TahunAnggaran::aktif() ?? abort(404);

        return $this->lakukan($request, fn (User $u) => app(BuatBeritaAcara::class)->jalankan($u, $tahun, $p), 'Berita Acara dibuat. Cetak, tanda tangani, lalu unggah.');
    }

    public function unggahBa(Request $request, string $program): RedirectResponse
    {
        $p = ProgramInsentif::tryFrom($program) ?? abort(404);
        $tahun = TahunAnggaran::aktif() ?? abort(404);
        $berkas = $request->file('berita_acara');

        if ($berkas === null || ! $berkas->isValid()) {
            return back()->with('galat', 'Pilih berkas PDF terlebih dahulu (maksimal 5 MB).');
        }

        return $this->lakukan($request, fn (User $u) => app(UnggahBeritaAcara::class)->jalankan($u, $tahun, $p, (string) file_get_contents($berkas->getRealPath())), 'Berita Acara bertanda tangan diunggah.');
    }

    public function tutupRekap(Request $request, string $program): RedirectResponse
    {
        $p = ProgramInsentif::tryFrom($program) ?? abort(404);
        $tahun = TahunAnggaran::aktif() ?? abort(404);

        return $this->lakukan($request, fn (User $u) => app(TutupRekapKecamatan::class)->jalankan($u, $tahun, $p), 'Rekap kecamatan ditutup.');
    }

    public function berkasBa(Request $request, int $tahun, string $program, string $jenis): StreamedResponse
    {
        $user = $this->kasi($request);
        $p = ProgramInsentif::tryFrom($program) ?? abort(404);
        $ba = RekapKecamatan::with('beritaAcara')->where('kecamatan_id', (int) $user->wilayah_id)->where('tahun_anggaran_id', $tahun)->where('program', $p->value)->firstOrFail()->beritaAcara ?? abort(404);
        $path = match ($jenis) {
            'draf' => $ba->path_draf, 'ttd' => $ba->path_ttd, default => abort(404)
        };
        abort_if($path === null || ! Storage::disk('private')->exists($path), 404);

        return Storage::disk('private')->response($path, "berita-acara-{$jenis}.pdf", [
            'Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    private function petugas(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->hasAnyRole(self::PERAN)) {
            throw new AuthorizationException('Anda tidak berwenang.');
        }

        return $user;
    }

    private function kasi(Request $request): User
    {
        $user = $this->petugas($request);

        if (! $user->hasRole('kasi_kecamatan') || ! $user->can('kelola-rekap-kecamatan')) {
            throw new AuthorizationException('Hanya Kasi PMD yang mengelola rekap.');
        }

        return $user;
    }

    private function peran(User $user): string
    {
        foreach (self::PERAN as $p) {
            if ($user->hasRole($p)) {
                return $p;
            }
        }

        throw new AuthorizationException('Anda tidak berwenang.');
    }

    /** @param  callable(User): mixed  $aksi */
    private function lakukan(Request $request, callable $aksi, string $sukses): RedirectResponse
    {
        $user = $this->petugas($request);

        try {
            $aksi($user);
        } catch (DomainException $e) {
            return back()->with('galat', $e->getMessage());
        }

        return back()->with('status', $sukses);
    }
}
