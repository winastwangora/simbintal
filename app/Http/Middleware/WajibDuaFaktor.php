<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** AUTH-03: Admin Kesra dan MUI Kabupaten tanpa 2FA hanya dapat membuka halaman aktivasi TOTP. */
class WajibDuaFaktor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->wajibDuaFaktor() && ! $user->punyaDuaFaktor() && ! $request->routeIs('app.dua-faktor.*', 'keluar')) {
            return redirect()->route('app.dua-faktor.aktifkan');
        }

        return $next($request);
    }
}
