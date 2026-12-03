<?php

namespace App\Modules\Notifikasi\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/** US-12.1: pemberitahuan di aplikasi (lonceng) bagi petugas ketika ada usulan menunggu tindakannya. */
class TindakanMenunggu extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $judul, public readonly string $isi, public readonly string $tautan)
    {
        $this->onQueue('notifikasi');
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array{judul: string, isi: string, tautan: string} */
    public function toArray(object $notifiable): array
    {
        return ['judul' => $this->judul, 'isi' => $this->isi, 'tautan' => $this->tautan];
    }
}
