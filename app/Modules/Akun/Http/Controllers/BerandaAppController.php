<?php

namespace App\Modules\Akun\Http\Controllers;

use App\Models\User;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Pemohon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BerandaAppController
{
    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $menunggu = $user->can('verifikasi-akun-pemohon')
            ? Pemohon::whereHas('pengguna', fn ($q) => $q->where('status', StatusAkun::MenungguVerifikasi->value))->count()
            : 0;

        return view('app.beranda', ['user' => $user, 'peran' => (string) $user->getRoleNames()->first(), 'menunggu' => $menunggu]);
    }
}
