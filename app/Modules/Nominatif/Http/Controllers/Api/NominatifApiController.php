<?php

namespace App\Modules\Nominatif\Http\Controllers\Api;

use App\Models\User;
use App\Modules\Akun\Enums\StatusAkun;
use App\Modules\Akun\Models\Pemohon;
use App\Modules\Audit\Actions\CatatAudit;
use App\Modules\Usulan\Enums\StatusUsulan;
use App\Modules\Usulan\Models\Usulan;
use App\Modules\Wilayah\Enums\ProgramInsentif;
use App\Modules\Wilayah\Models\Kecamatan;
use App\Modules\Wilayah\Models\NominalInsentif;
use App\Modules\Wilayah\Models\TahunAnggaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NominatifApiController
{
    /**
     * Daftar nominatif.
     *
     * Penerima insentif yang sudah masuk daftar nominatif atau SK ditetapkan. NIK selalu tersamar (6 depan dan 4 belakang);
     * alamat, rekening, dan NPWP tidak pernah dikembalikan.
     *
     * @queryParam tahun int Tahun anggaran; bawaan tahun aktif. Example: 2027
     * @queryParam program string guru_ngaji atau pemulasaran_jenazah. Example: guru_ngaji
     * @queryParam per_page int Jumlah per halaman, maksimal 100. Example: 50
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User || $user->status !== StatusAkun::Aktif || ! $user->hasAnyRole(['admin_kesra', 'pimpinan'])) {
            return response()->json(['message' => 'Akun tidak berwenang mengakses API.'], 403);
        }

        $data = $request->validate([
            'tahun' => ['nullable', 'integer'],
            'program' => ['nullable', 'in:'.implode(',', array_column(ProgramInsentif::cases(), 'value'))],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $tahun = isset($data['tahun']) ? TahunAnggaran::where('tahun', $data['tahun'])->first() : TahunAnggaran::aktif();

        if ($tahun === null) {
            return response()->json(['message' => 'Tahun anggaran tidak ditemukan.'], 404);
        }

        $halaman = Usulan::withoutGlobalScopes()->with('desaKelurahan')->where('tahun_anggaran_id', $tahun->id)
            ->whereIn('status', [StatusUsulan::Nominatif->value, StatusUsulan::SkDitetapkan->value])
            ->when($data['program'] ?? null, fn ($q, $p) => $q->where('program', $p))
            ->orderBy('id')->paginate((int) ($data['per_page'] ?? 50))->withQueryString();

        $pemohon = Pemohon::withoutGlobalScopes()->with('pengguna')->whereIn('id', $halaman->pluck('pemohon_id'))->get()->keyBy('id');
        $nominal = NominalInsentif::where('tahun_anggaran_id', $tahun->id)->pluck('nominal', 'program');
        $kec = Kecamatan::query()->pluck('nama', 'id');

        app(CatatAudit::class)->jalankan('api.nominatif_baca', null, null, ['tahun' => $tahun->tahun, 'program' => $data['program'] ?? null, 'halaman' => $halaman->currentPage()], $user->getKey());

        return response()->json([
            'data' => $halaman->getCollection()->map(fn (Usulan $u) => [
                'id' => $u->ulid, 'nama' => $pemohon[$u->pemohon_id]->pengguna->name, 'nik' => $pemohon[$u->pemohon_id]->nikTersamar(),
                'program' => $u->program->value, 'kecamatan' => $kec[$u->kecamatan_id] ?? null, 'desa_kelurahan' => $u->desaKelurahan->nama,
                'nominal' => (int) ($nominal[$u->program->value] ?? 0), 'status' => $u->status->value,
            ])->values(),
            'meta' => ['tahun' => $tahun->tahun, 'halaman' => $halaman->currentPage(), 'per_halaman' => $halaman->perPage(), 'total' => $halaman->total(), 'halaman_terakhir' => $halaman->lastPage()],
        ])->header('Cache-Control', 'private, no-store');
    }
}
