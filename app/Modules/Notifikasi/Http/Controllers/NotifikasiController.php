<?php

namespace App\Modules\Notifikasi\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** US-12.1: daftar pemberitahuan milik pengguna sendiri; tidak pernah menampilkan milik orang lain. */
class NotifikasiController
{
    public function index(Request $request): View
    {
        return view('app.notifikasi.index', ['daftar' => $this->pengguna($request)->notifications()->paginate(20)]);
    }

    public function baca(Request $request, string $id): RedirectResponse
    {
        $n = $this->pengguna($request)->notifications()->whereKey($id)->firstOrFail();
        $n->markAsRead();
        $tautan = (string) ($n->data['tautan'] ?? '');

        return redirect($this->aman($tautan) ? $tautan : route('app.notifikasi'));
    }

    public function bacaSemua(Request $request): RedirectResponse
    {
        $this->pengguna($request)->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'Semua pemberitahuan ditandai terbaca.');
    }

    private function pengguna(Request $request): User
    {
        $u = $request->user();
        assert($u instanceof User);

        return $u;
    }

    /** Hanya jalur internal /app/...; mencegah pengalihan terbuka. */
    private function aman(string $tautan): bool
    {
        return preg_match('#^/(app|admin)(/[A-Za-z0-9_\-/]*)?$#', $tautan) === 1;
    }
}
