<?php

namespace App\Modules\Audit\Actions;

use App\Modules\Audit\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Menulis baris audit_log (append-only). Atribut sensitif tidak pernah dicatat terbuka (PRD 10.2).
 */
class CatatAudit
{
    private const SENSITIF = ['password', 'remember_token', 'nik', 'kk', 'alamat', 'rekening_bjb', 'npwp',
        'app_authentication_secret', 'app_authentication_recovery_codes'];

    /**
     * @param  array<string, mixed>|null  $sebelum
     * @param  array<string, mixed>|null  $sesudah
     */
    public function jalankan(string $aksi, ?Model $entitas = null, ?array $sebelum = null, ?array $sesudah = null, ?int $penggunaId = null): AuditLog
    {
        $request = request();

        return AuditLog::create([
            'user_id' => $penggunaId ?? auth()->id(),
            'aksi' => $aksi,
            'entitas' => $entitas?->getTable(),
            'entitas_id' => $entitas?->getKey() !== null ? (string) $entitas->getKey() : null,
            'data_sebelum' => $sebelum === null ? null : $this->samarkan($sebelum),
            'data_sesudah' => $sesudah === null ? null : $this->samarkan($sesudah),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent() === null ? null : mb_substr($request->userAgent(), 0, 255),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function samarkan(array $data): array
    {
        foreach ($data as $kunci => $nilai) {
            if (in_array($kunci, self::SENSITIF, true)) {
                $data[$kunci] = '[disamarkan]';
            }
        }

        return $data;
    }
}
