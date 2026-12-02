<?php

namespace App\Modules\Akun\Http\Controllers;

use App\Models\User;
use App\Modules\Akun\Actions\PutuskanVerifikasiAkun;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Akun\Models\VerifikasiAkun;
use App\Modules\Audit\Actions\CatatAudit;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;

/** US-5.4: operator desa/kelurahan memverifikasi akun pemohon di desanya (WilayahScope: desa lain = 404). */
class VerifikasiAkunController
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Pemohon::class);

        $diminta = $request->query('status');
        $boleh = [StatusAkun::MenungguVerifikasi, StatusAkun::PerluPerbaikan, StatusAkun::Terverifikasi, StatusAkun::Ditolak];
        $status = StatusAkun::MenungguVerifikasi->value;
        foreach ($boleh as $s) {
            if ($s->value === $diminta) {
                $status = $s->value;
            }
        }

        $daftar = Pemohon::with(['pengguna', 'desaKelurahan'])
            ->whereHas('pengguna', fn ($q) => $q->where('status', $status))
            ->oldest('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('app.verifikasi-akun.index', ['daftar' => $daftar, 'status' => $status, 'pilihan' => $boleh]);
    }

    public function tampil(Request $request, Pemohon $pemohon): View
    {
        Gate::authorize('view', $pemohon);

        $pemohon->load(['pengguna', 'desaKelurahan.kecamatan']);

        // Operator desa membandingkan NIK penuh dengan KTP-el; setiap pembukaan dicatat (tanpa memuat NIK-nya).
        app(CatatAudit::class)->jalankan('akun.lihat_nik', $pemohon, null, null, $request->user()?->getKey());

        return view('app.verifikasi-akun.tampil', [
            'pemohon' => $pemohon,
            'urlKtp' => $pemohon->ktp_path ? URL::temporarySignedRoute('berkas.ktp', now()->addMinutes(5), ['pemohon' => $pemohon->ulid]) : null,
            'riwayat' => VerifikasiAkun::where('user_id', $pemohon->user_id)->latest('id')->get(),
            'bisaPutuskan' => Gate::allows('verifikasi', $pemohon) && $pemohon->pengguna->status === StatusAkun::MenungguVerifikasi,
        ]);
    }

    public function putuskan(Request $request, Pemohon $pemohon): RedirectResponse
    {
        /** @var User $pelaku */
        $pelaku = $request->user();

        try {
            app(PutuskanVerifikasiAkun::class)->jalankan($pemohon, (string) $request->input('keputusan'), $request->input('catatan'), $pelaku);
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['catatan' => $e->getMessage()]);
        }

        return redirect()->route('app.verifikasi-akun')->with('status', 'Keputusan tersimpan dan pemohon telah diberi tahu.');
    }
}
