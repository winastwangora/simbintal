<?php

namespace App\Modules\Akun\Http\Controllers;

use App\Models\User;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Audit\Actions\CatatAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * SEC-05: foto KTP disajikan hanya lewat tautan bertanda tangan 5 menit DAN sesi yang berwenang (Policy);
 * tautan yang bocor tidak berguna bagi pihak lain. Setiap akses dicatat di audit.
 */
class BerkasKtpController
{
    public function __invoke(Request $request, Pemohon $pemohon): StreamedResponse
    {
        Gate::authorize('lihatBerkas', $pemohon);

        abort_unless($pemohon->ktp_path !== null && Storage::disk('private')->exists($pemohon->ktp_path), 404);

        /** @var User $pengguna */
        $pengguna = $request->user();
        app(CatatAudit::class)->jalankan('akun.lihat_ktp', $pemohon, null, null, $pengguna->getKey());

        return Storage::disk('private')->response($pemohon->ktp_path, 'ktp.jpg', [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-store',
            'Content-Disposition' => 'inline; filename="ktp.jpg"',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
