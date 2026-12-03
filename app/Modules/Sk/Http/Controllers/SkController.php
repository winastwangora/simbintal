<?php

namespace App\Modules\Sk\Http\Controllers;

use App\Models\User;
use App\Modules\Nominatif\Models\DaftarNominatif;
use App\Modules\Sk\Actions\BuatDrafSk;
use App\Modules\Sk\Actions\UnggahSkBertandatangan;
use App\Modules\Sk\Actions\UnggahTemplatSk;
use App\Modules\Sk\Enums\JenisSk;
use App\Modules\Sk\Models\DrafSk;
use App\Modules\Sk\Models\TemplatSk;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\TahunAnggaran;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** E11: draf SK, templat, dan SK bertanda tangan (Admin Kesra). */
class SkController
{
    public function index(Request $request, string $program): View
    {
        $this->admin($request);
        $p = ProgramInsentif::tryFrom($program) ?? abort(404);
        $tahun = TahunAnggaran::aktif() ?? abort(404);
        $daftar = DaftarNominatif::where('tahun_anggaran_id', $tahun->id)->where('program', $p->value)->first();
        $draf = $daftar ? DrafSk::where('daftar_nominatif_id', $daftar->id)->orderByDesc('versi')->get() : collect();
        $jenis = JenisSk::untuk($p);

        return view('app.sk.index', [
            'program' => $p, 'tahun' => $tahun, 'daftar' => $daftar, 'jenis' => $jenis,
            'draf' => $draf->map(fn (DrafSk $d) => [
                'model' => $d,
                'url' => collect(['docx', 'xlsx', 'pdf', 'ttd'])->mapWithKeys(fn ($f) => [$f => URL::temporarySignedRoute('berkas.sk', now()->addMinutes(5), ['draf' => $d->id, 'jenis' => $f])]),
            ]),
            'templat' => TemplatSk::where('jenis_sk', $jenis->value)->orderBy('format')->orderByDesc('versi')->get(),
        ]);
    }

    public function buat(Request $request, string $program): RedirectResponse
    {
        $p = ProgramInsentif::tryFrom($program) ?? abort(404);
        $tahun = TahunAnggaran::aktif() ?? abort(404);
        $data = $request->validate(['nomor_sk' => ['required', 'string', 'max:100']]);

        return $this->lakukan($request, fn (User $u) => app(BuatDrafSk::class)->jalankan($u, $tahun, $p, $data['nomor_sk']), 'Draf SK dijadwalkan. Muat ulang halaman untuk melihat hasilnya.');
    }

    public function unggahTemplat(Request $request, string $program): RedirectResponse
    {
        $p = ProgramInsentif::tryFrom($program) ?? abort(404);
        $data = $request->validate(['format' => ['required', 'in:docx,xlsx'], 'templat' => ['required', 'file', 'max:5120']]);

        return $this->lakukan($request, fn (User $u) => app(UnggahTemplatSk::class)->jalankan($u, JenisSk::untuk($p), $data['format'], (string) file_get_contents($request->file('templat')->getRealPath())), 'Templat diunggah dan diaktifkan.');
    }

    public function unggahSk(Request $request, DrafSk $draf): RedirectResponse
    {
        $request->validate(['sk' => ['required', 'file', 'max:10240']]);

        return $this->lakukan($request, fn (User $u) => app(UnggahSkBertandatangan::class)->jalankan($u, $draf, (string) file_get_contents($request->file('sk')->getRealPath())), 'SK diunggah; usulan berstatus SK ditetapkan.');
    }

    public function berkas(Request $request, DrafSk $draf, string $jenis): StreamedResponse
    {
        $this->admin($request);
        [$path, $mime] = match ($jenis) {
            'docx' => [$draf->path_docx, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'xlsx' => [$draf->path_xlsx, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            'pdf' => [$draf->path_pdf, 'application/pdf'],
            'ttd' => [$draf->path_sk_ttd, 'application/pdf'],
            default => abort(404),
        };
        abort_if($path === null || ! Storage::disk('private')->exists($path), 404);
        $nama = 'sk-v'.$draf->versi.'-'.($jenis === 'ttd' ? 'ttd.pdf' : 'lampiran.'.$jenis);

        return Storage::disk('private')->download($path, $nama, [
            'Content-Type' => $mime, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    private function admin(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->hasRole('admin_kesra') || ! $user->can('kelola-draf-sk')) {
            throw new AuthorizationException('Anda tidak berwenang.');
        }

        return $user;
    }

    /** @param  callable(User): mixed  $aksi */
    private function lakukan(Request $request, callable $aksi, string $sukses): RedirectResponse
    {
        $user = $this->admin($request);

        try {
            $aksi($user);
        } catch (DomainException $e) {
            return back()->with('galat', $e->getMessage());
        }

        return back()->with('status', $sukses);
    }
}
