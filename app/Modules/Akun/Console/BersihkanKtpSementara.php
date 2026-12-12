<?php

namespace App\Modules\Akun\Console;

use App\Modules\Akun\Actions\SimpanBerkasKtp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class BersihkanKtpSementara extends Command
{
    protected $signature = 'akun:bersihkan-ktp-sementara';

    protected $description = 'Hapus foto KTP pendaftaran yang tidak dilanjutkan (lebih dari 24 jam)';

    public function handle(): int
    {
        $disk = Storage::disk('private');
        $batas = now()->subDay()->getTimestamp();
        $hapus = collect($disk->files(SimpanBerkasKtp::FOLDER_SEMENTARA))->filter(fn (string $f) => $disk->lastModified($f) < $batas)->values();

        $disk->delete($hapus->all());
        $this->info($hapus->count().' foto KTP sementara dihapus.');

        return self::SUCCESS;
    }
}
