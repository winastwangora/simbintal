<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * AUTH-08: akun yang dinonaktifkan, dan sesi yang dicabut (ganti peran, atur ulang sandi), berakhir pada permintaan
 * berikutnya apa pun driver sesinya (Redis tidak bisa dicari per pengguna, jadi diperiksa di setiap permintaan).
 */
class PastikanAkunAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        if (! $user->status->bolehMasuk()) {
            return $this->keluarkan($request, 'Akun tidak aktif.', 'Akun Anda tidak aktif. Hubungi Admin Kesra.');
        }

        if ($request->hasSession() && (int) $request->session()->get('versi_sesi', 0) !== $user->versi_sesi) {
            return $this->keluarkan($request, 'Sesi berakhir.', 'Sesi Anda berakhir karena ada perubahan pada akun. Silakan masuk kembali.');
        }

        return $next($request);
    }

    private function keluarkan(Request $request, string $json, string $pesan): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson()
            ? response()->json(['message' => $json], 401)
            : redirect('/masuk')->withErrors(['email' => $pesan]);
    }
}
