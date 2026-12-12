<?php

namespace App\Modules\Verifikasi\Http\Controllers;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Nominatif\Actions\BukaKunciNominatif;
use App\Modules\Nominatif\Actions\KunciDaftarNominatif;
use App\Modules\Nominatif\Models\DaftarNominatif;
use App\Modules\Notifikasi\Support\Pemberitahuan;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\PenerimaTahunLalu;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Validasi\Enums\StatusHasil;
use App\Modules\Validasi\Jobs\ValidasiMassal;
use App\Modules\Validasi\Models\HasilValidasi;
use App\Modules\Verifikasi\Actions\GugurkanUsulan;
use App\Modules\Verifikasi\Actions\KirimKlarifikasi;
use App\Modules\Verifikasi\Actions\SetujuiMuiKabupaten;
use App\Modules\Verifikasi\Actions\ValidasiKabupaten;
use App\Modules\Verifikasi\Models\KeputusanVerifikasi;
use App\Modules\Verifikasi\Support\TemuanDuplikasi;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/** E10: Tim Verifikator Kesra (admin_kesra), MUI Kabupaten, validasi massal, kunci nominatif, dan klarifikasi. */
class VerifikasiKabupatenController
{
    public function index(Request $request): View
    {
        $user = $this->petugas($request);
        $tahun = TahunAnggaran::aktif();
        $mui = $user->hasRole('mui_kabupaten');
        $pilihan = [StatusUsulan::DirekomendasikanKecamatan, StatusUsulan::DivalidasiKesra, StatusUsulan::DisetujuiMuiKabupaten, StatusUsulan::Nominatif, StatusUsulan::PerluRevisi, StatusUsulan::Ditolak];
        $status = collect($pilihan)->first(fn (StatusUsulan $s) => $s->value === $request->query('status')) ?? ($mui ? StatusUsulan::DivalidasiKesra : StatusUsulan::DirekomendasikanKecamatan);
        $program = ProgramInsentif::tryFrom((string) $request->query('program'));

        $daftar = Usulan::with(['pemohon.pengguna', 'desaKelurahan.kecamatan'])
            ->when($tahun, fn ($q) => $q->where('tahun_anggaran_id', $tahun->id))
            ->where('status', $status->value)
            ->when($program, fn ($q) => $q->where('program', $program->value))
            ->oldest('updated_at')
            ->paginate(20)
            ->withQueryString();

        return view('app.verifikasi-kabupaten.index', ['daftar' => $daftar, 'status' => $status, 'pilihan' => $pilihan, 'mui' => $mui, 'tahun' => $tahun]);
    }

    public function tampil(Request $request, Usulan $usulan): View
    {
        $user = $this->petugas($request);
        $usulan->load(['berkas', 'pemohon.pengguna', 'desaKelurahan.kecamatan', 'riwayat']);
        app(CatatAudit::class)->jalankan('usulan.lihat_nik', $usulan, null, null, $user->getKey());

        return view('app.verifikasi-kabupaten.tampil', [
            'usulan' => $usulan, 'pemohon' => $usulan->pemohon, 'mui' => $user->hasRole('mui_kabupaten'),
            'keputusan' => KeputusanVerifikasi::where('usulan_id', $usulan->id)->latest('id')->get(),
            'validasi' => HasilValidasi::where('usulan_id', $usulan->id)->orderBy('kode_aturan')->get(),
            'penerimaLalu' => PenerimaTahunLalu::where('nik_hmac', $usulan->pemohon->nik_hmac)->orderByDesc('tahun')->get(),
            'urlBerkas' => $usulan->berkas->mapWithKeys(fn ($b) => [$b->jenis->value => URL::temporarySignedRoute('berkas.usulan', now()->addMinutes(5), ['berkas' => $b->ulid])]),
        ]);
    }

    public function putuskan(Request $request, Usulan $usulan): RedirectResponse
    {
        $data = $request->validate(['keputusan' => ['required', 'in:'.implode(',', ValidasiKabupaten::KEPUTUSAN)], 'catatan' => ['nullable', 'string', 'max:1000']]);

        return $this->lakukan($request, fn (User $u) => app(ValidasiKabupaten::class)->jalankan($usulan, $u, $data['keputusan'], $data['catatan'] ?? null), 'Keputusan dicatat.');
    }

    /** US-10.1: persetujuan massal atas usulan terpilih; tiap usulan diproses sendiri-sendiri. */
    public function setujuiMassal(Request $request): RedirectResponse
    {
        $data = $request->validate(['ulid' => ['required', 'array', 'min:1', 'max:200'], 'ulid.*' => ['string', 'size:26']]);
        $user = $this->petugas($request);
        $ok = 0;
        $gagal = [];

        foreach (Usulan::whereIn('ulid', $data['ulid'])->get() as $u) {
            try {
                app(ValidasiKabupaten::class)->jalankan($u, $user, 'disetujui', null, true);
                $ok++;
            } catch (DomainException $e) {
                $gagal[] = $e->getMessage();
            }
        }

        if ($ok > 0) {
            Pemberitahuan::kirim(Pemberitahuan::petugas(['mui_kabupaten']), 'Usulan menunggu persetujuan MUI', "{$ok} usulan divalidasi Kesra dan menunggu persetujuan MUI Kabupaten.", '/app/verifikasi-kabupaten');
        }

        $r = back()->with('status', "{$ok} usulan divalidasi.");

        return $gagal === [] ? $r : $r->with('galat', count($gagal).' usulan gagal: '.$gagal[0]);
    }

    public function setujuiMui(Request $request, Usulan $usulan): RedirectResponse
    {
        $data = $request->validate(['keputusan' => ['required', 'in:disetujui,mengembalikan'], 'catatan' => ['nullable', 'string', 'max:1000']]);

        return $this->lakukan($request, fn (User $u) => app(SetujuiMuiKabupaten::class)->jalankan($usulan, $u, $data['keputusan'] === 'disetujui', $data['catatan'] ?? null), 'Keputusan dicatat.');
    }

    public function klarifikasi(Request $request, Usulan $usulan): RedirectResponse
    {
        $data = $request->validate(['catatan' => ['required', 'string', 'max:1000']]);

        return $this->lakukan($request, fn (User $u) => app(KirimKlarifikasi::class)->jalankan($usulan, $u, $data['catatan']), 'Klarifikasi dikirim ke kecamatan.');
    }

    public function nominatif(Request $request, string $program): View
    {
        $user = $this->petugas($request);
        $p = ProgramInsentif::tryFrom($program) ?? abort(404);
        $tahun = TahunAnggaran::aktif() ?? abort(404);
        $daftar = DaftarNominatif::where('tahun_anggaran_id', $tahun->id)->where('program', $p->value)->first();
        $hitung = fn (StatusUsulan $s) => Usulan::where('tahun_anggaran_id', $tahun->id)->where('program', $p->value)->where('status', $s->value)->count();

        return view('app.verifikasi-kabupaten.nominatif', [
            'program' => $p, 'tahun' => $tahun, 'daftar' => $daftar, 'admin' => $user->hasRole('admin_kesra'),
            'disetujui' => $hitung(StatusUsulan::DisetujuiMuiKabupaten), 'nominatif' => $hitung(StatusUsulan::Nominatif),
            'progres' => ValidasiMassal::progres($tahun->id, $p->value),
        ]);
    }

    /** A-08: temuan pemeriksaan massal dengan tindakan per temuan. */
    public function temuan(Request $request, string $program): View
    {
        $user = $this->petugas($request);
        $p = ProgramInsentif::tryFrom($program) ?? abort(404);
        $tahun = TahunAnggaran::aktif() ?? abort(404);
        $temuan = TemuanDuplikasi::untuk($tahun->id, $p);

        return view('app.verifikasi-kabupaten.temuan', [
            'program' => $p, 'tahun' => $tahun, 'temuan' => $temuan, 'admin' => $user->hasRole('admin_kesra'),
            'daftar' => DaftarNominatif::where('tahun_anggaran_id', $tahun->id)->where('program', $p->value)->first(),
            'diperiksa' => Usulan::where('tahun_anggaran_id', $tahun->id)->where('program', $p->value)->whereIn('status', array_map(fn (StatusUsulan $s) => $s->value, TemuanDuplikasi::STATUS_KABUPATEN))->count(),
            'blokir' => $temuan->where('hasil', StatusHasil::Diblokir)->count(),
            'klarifikasi' => KeputusanVerifikasi::where('jenjang', 'kesra')->where('keputusan', 'klarifikasi')->where('berlaku', true)
                ->whereIn('usulan_id', Usulan::where('tahun_anggaran_id', $tahun->id)->where('program', $p->value)->select('id'))->count(),
            'progres' => ValidasiMassal::progres($tahun->id, $p->value),
        ]);
    }

    public function gugurkan(Request $request, Usulan $usulan): RedirectResponse
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'max:1000']]);

        return $this->lakukan($request, fn (User $u) => app(GugurkanUsulan::class)->jalankan($usulan, $u, $data['alasan']), 'Usulan digugurkan.');
    }

    public function jalankanValidasiMassal(Request $request, string $program): RedirectResponse
    {
        $user = $this->petugas($request);
        $p = ProgramInsentif::tryFrom($program) ?? abort(404);
        $tahun = TahunAnggaran::aktif() ?? abort(404);

        if (! $user->hasRole('admin_kesra') || ! $user->can('kunci-nominatif')) {
            throw new AuthorizationException('Hanya Admin Kesra yang menjalankan validasi massal.');
        }

        $sedang = ValidasiMassal::progres($tahun->id, $p->value);

        if (($sedang['status'] ?? null) === 'berjalan') {
            return back()->with('galat', 'Validasi massal sedang berjalan.');
        }

        ValidasiMassal::dispatch($tahun->id, $p->value);
        app(CatatAudit::class)->jalankan('validasi.massal_mulai', $tahun, null, ['program' => $p->value], $user->getKey());

        return back()->with('status', 'Validasi massal dijadwalkan. Muat ulang halaman untuk melihat progres.');
    }

    public function progres(Request $request, string $program): JsonResponse
    {
        $this->petugas($request);
        $p = ProgramInsentif::tryFrom($program) ?? abort(404);
        $tahun = TahunAnggaran::aktif() ?? abort(404);

        return response()->json(ValidasiMassal::progres($tahun->id, $p->value) ?? ['total' => 0, 'selesai' => 0, 'status' => 'belum'])->header('Cache-Control', 'private, no-store');
    }

    public function kunci(Request $request, string $program): RedirectResponse
    {
        $p = ProgramInsentif::tryFrom($program) ?? abort(404);
        $tahun = TahunAnggaran::aktif() ?? abort(404);

        return $this->lakukan($request, fn (User $u) => app(KunciDaftarNominatif::class)->jalankan($u, $tahun, $p), 'Daftar nominatif dikunci.');
    }

    public function bukaKunci(Request $request, string $program): RedirectResponse
    {
        $p = ProgramInsentif::tryFrom($program) ?? abort(404);
        $tahun = TahunAnggaran::aktif() ?? abort(404);
        $data = $request->validate(['alasan' => ['required', 'string', 'max:1000']]);

        return $this->lakukan($request, fn (User $u) => app(BukaKunciNominatif::class)->jalankan($u, $tahun, $p, $data['alasan']), 'Kunci nominatif dibuka.');
    }

    private function petugas(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->hasAnyRole(['admin_kesra', 'mui_kabupaten'])) {
            throw new AuthorizationException('Anda tidak berwenang.');
        }

        return $user;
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
