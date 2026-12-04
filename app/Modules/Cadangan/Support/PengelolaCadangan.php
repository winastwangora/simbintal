<?php

namespace App\Modules\Cadangan\Support;

use DomainException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

/**
 * E13: cadangan harian = dump basis data + seluruh berkas disk private, dalam satu arsip ZIP yang disandikan
 * (BACKUP_KEY) dan disertai manifest dengan checksum. Retensi 30 hari; uji pemulihan memverifikasi isi arsip.
 */
class PengelolaCadangan
{
    public function disk(): Filesystem
    {
        return Storage::disk('cadangan');
    }

    /** @return array<string, mixed> manifest */
    public function buat(): array
    {
        $kunci = EnkripsiBerkas::kunci(config('simbintal.cadangan.kunci'));
        $tmp = $this->direktoriSementara();

        try {
            $dump = $this->dumpBasisData($tmp);
            $zip = new ZipArchive;
            $zip->open($tmp.'/isi.zip', ZipArchive::CREATE | ZipArchive::OVERWRITE);
            $zip->addFile($dump, basename($dump));
            $privat = Storage::disk('private');
            $n = 0;

            foreach ($privat->allFiles() as $berkas) {
                $zip->addFile($privat->path($berkas), 'berkas/'.$berkas);
                $n++;
            }

            $zip->close();
            $nama = 'cadangan-'.now()->format('Ymd-His');
            EnkripsiBerkas::enkripsi($tmp.'/isi.zip', $tmp.'/isi.enc', $kunci);
            $h = fopen($tmp.'/isi.enc', 'rb');
            $this->disk()->writeStream("{$nama}.zip.enc", $h);
            fclose($h);
            $manifest = [
                'nama' => $nama, 'waktu' => now()->toIso8601String(), 'driver' => basename($dump) === 'db.sql' ? 'mysql' : 'sqlite',
                'berkas' => $n, 'ukuran' => filesize($tmp.'/isi.enc'), 'sha256' => hash_file('sha256', $tmp.'/isi.enc'),
            ];
            $this->disk()->put("{$nama}.json", (string) json_encode($manifest, JSON_PRETTY_PRINT));

            return $manifest;
        } finally {
            $this->hapusDirektori($tmp);
        }
    }

    /** @return list<array<string, mixed>> manifest, terbaru dahulu */
    public function daftar(): array
    {
        $hasil = [];

        foreach ($this->disk()->files() as $f) {
            if (str_ends_with($f, '.json')) {
                $m = json_decode((string) $this->disk()->get($f), true);

                if (is_array($m) && isset($m['nama'], $m['waktu'])) {
                    $hasil[] = $m;
                }
            }
        }

        usort($hasil, fn ($a, $b) => strcmp($b['waktu'], $a['waktu']));

        return $hasil;
    }

    /** @return int jumlah cadangan dihapus; cadangan terbaru tidak pernah dihapus */
    public function bersihkan(?int $hari = null): int
    {
        $batas = now()->subDays($hari ?? (int) config('simbintal.cadangan.retensi_hari', 30));
        $n = 0;

        foreach (array_slice($this->daftar(), 1) as $m) {
            if (Carbon::parse($m['waktu'])->lt($batas)) {
                $this->disk()->delete(["{$m['nama']}.zip.enc", "{$m['nama']}.json"]);
                $n++;
            }
        }

        return $n;
    }

    /**
     * Uji pemulihan: dekripsi, cocokkan checksum, buka arsip, dan periksa isinya sesuai manifest.
     *
     * @return array<string, mixed> manifest yang lolos
     */
    public function uji(?string $nama = null): array
    {
        $manifest = $this->manifest($nama);
        $tmp = $this->direktoriSementara();

        try {
            $zip = $this->bukaArsip($manifest, $tmp);
            $db = $manifest['driver'] === 'mysql' ? 'db.sql' : 'db.sqlite';
            $isi = $zip->getFromName($db);
            $berkas = 0;

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $berkas += str_starts_with((string) $zip->getNameIndex($i), 'berkas/') && ! str_ends_with((string) $zip->getNameIndex($i), '/') ? 1 : 0;
            }

            $zip->close();

            if ($isi === false || $isi === '') {
                throw new DomainException('Dump basis data tidak ada di arsip.');
            }

            $valid = $manifest['driver'] === 'mysql' ? str_contains($isi, 'CREATE TABLE') : str_starts_with($isi, 'SQLite format 3');

            if (! $valid) {
                throw new DomainException('Isi dump basis data tidak valid.');
            }

            if ($berkas !== $manifest['berkas']) {
                throw new DomainException("Jumlah berkas tidak cocok (arsip {$berkas}, manifest {$manifest['berkas']}).");
            }

            return $manifest;
        } finally {
            $this->hapusDirektori($tmp);
        }
    }

    /** Mengekstrak cadangan ke direktori kosong untuk pemulihan manual. */
    public function ekstrak(string $nama, string $tujuan): void
    {
        if (is_dir($tujuan) && count(array_diff((array) scandir($tujuan), ['.', '..'])) > 0) {
            throw new DomainException('Direktori tujuan harus kosong.');
        }

        $manifest = $this->manifest($nama);
        $tmp = $this->direktoriSementara();

        try {
            $zip = $this->bukaArsip($manifest, $tmp);
            @mkdir($tujuan, 0700, true);
            $zip->extractTo($tujuan);
            $zip->close();
        } finally {
            $this->hapusDirektori($tmp);
        }
    }

    /** @return array<string, mixed> */
    private function manifest(?string $nama): array
    {
        $daftar = $this->daftar();
        $m = $nama === null ? ($daftar[0] ?? null) : collect($daftar)->firstWhere('nama', $nama);

        if ($m === null) {
            throw new DomainException('Cadangan tidak ditemukan.');
        }

        return $m;
    }

    /** @param  array<string, mixed>  $manifest */
    private function bukaArsip(array $manifest, string $tmp): ZipArchive
    {
        $kunci = EnkripsiBerkas::kunci(config('simbintal.cadangan.kunci'));
        $h = $this->disk()->readStream("{$manifest['nama']}.zip.enc");

        if ($h === null) {
            throw new DomainException('Berkas cadangan tidak ditemukan.');
        }

        file_put_contents($tmp.'/isi.enc', $h);

        if (! hash_equals((string) $manifest['sha256'], (string) hash_file('sha256', $tmp.'/isi.enc'))) {
            throw new DomainException('Checksum cadangan tidak cocok; berkas rusak atau diubah.');
        }

        EnkripsiBerkas::dekripsi($tmp.'/isi.enc', $tmp.'/isi.zip', $kunci);
        $zip = new ZipArchive;

        if ($zip->open($tmp.'/isi.zip') !== true) {
            throw new DomainException('Arsip cadangan tidak dapat dibuka.');
        }

        return $zip;
    }

    private function dumpBasisData(string $tmp): string
    {
        $koneksi = config('simbintal.cadangan.koneksi') ?: config('database.default');
        $c = config("database.connections.{$koneksi}");

        if ($c['driver'] === 'sqlite') {
            $db = (string) $c['database'];

            if ($db === ':memory:' || ! is_file($db)) {
                throw new DomainException('Basis data SQLite berkas tidak ditemukan.');
            }

            copy($db, $tmp.'/db.sqlite');

            return $tmp.'/db.sqlite';
        }

        // --result-file menulis langsung ke berkas (tanpa menampung dump di memori PHP).
        $hasil = Process::timeout(1800)->env(['MYSQL_PWD' => (string) ($c['password'] ?? '')])->run(
            ['mysqldump', '--single-transaction', '--routines', '--no-tablespaces', '--result-file='.$tmp.'/db.sql', '-h', (string) $c['host'], '-P', (string) $c['port'], '-u', (string) $c['username'], (string) $c['database']],
        );

        if (! $hasil->successful()) {
            throw new DomainException('mysqldump gagal: '.mb_substr(trim($hasil->errorOutput()), 0, 200));
        }

        return $tmp.'/db.sql';
    }

    private function direktoriSementara(): string
    {
        $d = sys_get_temp_dir().'/cad_'.bin2hex(random_bytes(8));
        mkdir($d, 0700);

        return $d;
    }

    private function hapusDirektori(string $d): void
    {
        foreach (glob($d.'/*') ?: [] as $f) {
            @unlink($f);
        }

        @rmdir($d);
    }
}
