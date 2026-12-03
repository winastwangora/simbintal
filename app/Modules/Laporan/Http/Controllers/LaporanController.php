<?php

namespace App\Modules\Laporan\Http\Controllers;

use App\Models\User;
use App\Modules\Laporan\Actions\MintaEksporLaporan;
use App\Modules\Laporan\Models\EksporLaporan;
use App\Modules\Laporan\Support\PenulisEkspor;
use App\Modules\Laporan\Support\RekapLaporan;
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

/** E12: rekap laporan (semua petugas, terskop wilayah), dasbor pimpinan, dan ekspor (Admin Kesra). */
class LaporanController
{
    public function index(Request $request): View
    {
        $user = $this->pengguna($request);

        if (! $user->can('lihat-laporan')) {
            throw new AuthorizationException('Anda tidak berwenang.');
        }

        $tahun = TahunAnggaran::aktif();
        $program = ProgramInsentif::tryFrom((string) $request->query('program'));
        $ekspor = $user->hasRole('admin_kesra') && $user->can('ekspor-data');

        return view('app.laporan.index', [
            'tahun' => $tahun, 'program' => $program, 'ekspor' => $ekspor,
            'rekap' => $tahun ? app(RekapLaporan::class)->untuk($tahun->id, $program) : null,
            'riwayat' => $ekspor ? EksporLaporan::where('user_id', $user->getKey())->latest('id')->limit(10)->get()->map(fn (EksporLaporan $e) => [
                'model' => $e, 'url' => $e->status === 'selesai' ? URL::temporarySignedRoute('berkas.ekspor', now()->addMinutes(5), ['ekspor' => $e->id]) : null,
            ]) : collect(),
        ]);
    }

    public function dasbor(Request $request): View
    {
        $user = $this->pengguna($request);

        if (! $user->can('lihat-dasbor-pimpinan')) {
            throw new AuthorizationException('Anda tidak berwenang.');
        }

        $tahun = TahunAnggaran::aktif();

        return view('app.laporan.dasbor', ['tahun' => $tahun, 'rekap' => $tahun ? app(RekapLaporan::class)->untuk($tahun->id, null) : null]);
    }

    public function ekspor(Request $request): RedirectResponse
    {
        $data = $request->validate(['format' => ['required', 'in:xlsx,csv'], 'program' => ['nullable', 'in:'.implode(',', array_column(ProgramInsentif::cases(), 'value'))]]);
        $tahun = TahunAnggaran::aktif() ?? abort(404);

        try {
            $e = app(MintaEksporLaporan::class)->jalankan($this->pengguna($request), $tahun, PenulisEkspor::programDari($data['program'] ?? null), $data['format']);
        } catch (DomainException $ex) {
            return back()->with('galat', $ex->getMessage());
        }

        return back()->with('status', $e->status === 'selesai' ? 'Ekspor siap diunduh.' : 'Ekspor besar diproses di latar belakang. Muat ulang halaman nanti.');
    }

    public function unduh(Request $request, EksporLaporan $ekspor): StreamedResponse
    {
        $user = $this->pengguna($request);
        abort_unless($ekspor->user_id === $user->getKey() && $ekspor->status === 'selesai' && $ekspor->path !== null && Storage::disk('private')->exists($ekspor->path), 404);

        return Storage::disk('private')->download($ekspor->path, "usulan-{$ekspor->id}.{$ekspor->format}", [
            'Content-Type' => $ekspor->format === 'csv' ? 'text/csv; charset=UTF-8' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function pengguna(Request $request): User
    {
        $u = $request->user();
        assert($u instanceof User);

        return $u;
    }
}
