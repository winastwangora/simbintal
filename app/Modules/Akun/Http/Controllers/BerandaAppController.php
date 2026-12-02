<?php

namespace App\Modules\Akun\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BerandaAppController
{
    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('app.beranda', ['user' => $user, 'peran' => (string) $user->getRoleNames()->first()]);
    }
}
