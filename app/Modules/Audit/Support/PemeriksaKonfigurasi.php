<?php

namespace App\Modules\Audit\Support;

/** E13: daftar periksa hardening konfigurasi untuk staging/production. Tidak mengubah apa pun. */
class PemeriksaKonfigurasi
{
    /** @return list<array{kode: string, ok: bool, pesan: string}> */
    public function periksa(): array
    {
        $hasil = [];
        $cek = function (string $kode, bool $ok, string $pesan) use (&$hasil): void {
            $hasil[] = ['kode' => $kode, 'ok' => $ok, 'pesan' => $pesan];
        };

        $blind = $this->kunci32((string) config('simbintal.blind_index_key'));
        $backup = $this->kunci32((string) config('simbintal.cadangan.kunci'));
        $appKey = (string) config('app.key');

        $cek('app.env', config('app.env') === 'production', 'APP_ENV harus production.');
        $cek('app.debug', config('app.debug') === false, 'APP_DEBUG harus false.');
        $cek('app.key', $appKey !== '', 'APP_KEY harus diatur.');
        $cek('app.url', str_starts_with((string) config('app.url'), 'https://'), 'APP_URL harus https://.');
        $cek('session.secure', config('session.secure') === true, 'SESSION_SECURE_COOKIE harus true.');
        $cek('session.http_only', config('session.http_only') === true, 'Cookie sesi harus HttpOnly.');
        $cek('session.same_site', in_array(config('session.same_site'), ['lax', 'strict'], true), 'SESSION_SAME_SITE harus lax atau strict.');
        $cek('session.lifetime', (int) config('session.lifetime') <= 60, 'SESSION_LIFETIME maksimal 60 menit.');
        $cek('session.driver', in_array(config('session.driver'), ['database', 'redis'], true), 'SESSION_DRIVER harus database atau redis.');
        $cek('queue', config('queue.default') !== 'sync', 'QUEUE_CONNECTION tidak boleh sync.');
        $cek('mail', ! in_array(config('mail.default'), ['log', 'array'], true), 'MAIL_MAILER tidak boleh log atau array (surel OTP dan notifikasi tidak terkirim).');
        $cek('db', config('database.default') === 'mysql', 'DB_CONNECTION harus mysql.');
        $cek('blind_index_key', $blind !== null, 'BLIND_INDEX_KEY harus base64 dari 32 byte.');
        $cek('blind_index_terpisah', $blind !== null && $blind !== $backup && ! str_contains($appKey, base64_encode($blind)), 'BLIND_INDEX_KEY harus berbeda dari APP_KEY dan BACKUP_KEY.');
        $cek('backup_key', $backup !== null, 'BACKUP_KEY harus base64 dari 32 byte.');
        $cek('sandi_bocor', config('simbintal.sandi.cek_bocor') === true, 'SANDI_CEK_BOCOR harus true.');
        $cek('gotenberg', (string) config('simbintal.gotenberg_url') !== '', 'GOTENBERG_URL harus diatur.');

        $privat = realpath((string) config('filesystems.disks.private.root', config('filesystems.disks.local.root'))) ?: (string) config('filesystems.disks.local.root');
        $cadangan = (string) config('filesystems.disks.cadangan.root');
        $cek('cadangan_terpisah', ! str_starts_with($cadangan, rtrim($privat, '/').'/') && $cadangan !== $privat, 'BACKUP_PATH harus di luar direktori berkas private (sebaiknya volume terpisah).');

        return $hasil;
    }

    private function kunci32(string $nilai): ?string
    {
        $d = $nilai === '' ? false : base64_decode($nilai, true);

        return $d !== false && strlen($d) === 32 ? $d : null;
    }
}
