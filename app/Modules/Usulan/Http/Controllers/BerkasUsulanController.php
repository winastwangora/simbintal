<?php

namespace App\Modules\Usulan\Http\Controllers;

use App\Models\User;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Usulan\Models\Berkas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Berkas usulan hanya lewat tautan bertanda tangan, sesi login, dan cakupan wilayah/pemilik; akses tercatat. */
class BerkasUsulanController
{
    public function __invoke(Request $request, string $berkas): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        // Usulan dimuat lewat WilayahScope: pemohon lain dan petugas wilayah lain mendapat 404.
        $model = Berkas::where('ulid', $berkas)->firstOrFail();
        $usulan = $model->usulan()->firstOrFail();
        Gate::authorize('lihat-usulan');
        abort_unless(Storage::disk('private')->exists($model->path), 404);

        app(CatatAudit::class)->jalankan('usulan.lihat_berkas', $usulan, null, ['jenis' => $model->jenis->value], $user->getKey());

        return Storage::disk('private')->response($model->path, $model->jenis->value.'.'.($model->mime === 'application/pdf' ? 'pdf' : 'jpg'), [
            'Content-Type' => $model->mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}
