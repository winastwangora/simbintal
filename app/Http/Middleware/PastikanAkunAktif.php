<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * AUTH-08: akun yang dinonaktifkan kehilangan sesinya pada permintaan berikutnya, apa pun driver
 * sesinya (Redis tidak bisa dicari per pengguna, jadi status diperiksa di setiap permintaan).
 */
class PastikanAkunAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ! $user->status->bolehMasuk()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'Akun tidak aktif.'], 401)
                : redirect('/masuk')->withErrors(['email' => 'Akun Anda tidak aktif. Hubungi Admin Kesra.']);
        }

        return $next($request);
    }
}
