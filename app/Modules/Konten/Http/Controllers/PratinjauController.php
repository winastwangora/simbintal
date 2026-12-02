<?php

namespace App\Modules\Konten\Http\Controllers;

use App\Modules\Konten\Models\Konten;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;

/**
 * CMS-09: pratinjau konten apa pun statusnya. Tautan bertanda tangan dan berumur pendek, tetapi tetap
 * butuh sesi admin yang berwenang melihat konten: tautan yang bocor tidak membuka konten draf.
 */
class PratinjauController
{
    public const MENIT = 30;

    public function bingkai(Request $request, Konten $konten): View
    {
        $this->izinkan($request, $konten);

        $ponsel = $request->query('lebar') === 'ponsel';

        return view('public.pratinjau', [
            'konten' => $konten,
            'ponsel' => $ponsel,
            'isi' => URL::temporarySignedRoute('pratinjau.isi', now()->addMinutes(self::MENIT), ['konten' => $konten->ulid]),
            'urlDesktop' => URL::temporarySignedRoute('pratinjau', now()->addMinutes(self::MENIT), ['konten' => $konten->ulid]),
            'urlPonsel' => URL::temporarySignedRoute('pratinjau', now()->addMinutes(self::MENIT), ['konten' => $konten->ulid, 'lebar' => 'ponsel']),
        ]);
    }

    public function isi(Request $request, Konten $konten): Response
    {
        $this->izinkan($request, $konten);

        $konten->load('gambarUtama');

        $html = view('public.konten', ['konten' => $konten, 'pratinjau' => true])->render();

        // Hanya halaman ini yang boleh dibingkai (oleh bingkai pratinjau di asal yang sama).
        return response($html, 200, ['X-Frame-Options' => 'SAMEORIGIN', 'Cache-Control' => 'no-store, private']);
    }

    private function izinkan(Request $request, Konten $konten): void
    {
        abort_unless($request->user()?->can('view', $konten), 403);
    }
}
