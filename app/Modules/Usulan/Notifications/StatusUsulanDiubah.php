<?php

namespace App\Modules\Usulan\Notifications;

use App\Modules\Usulan\Enums\StatusUsulan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** REG-11: pemohon diberi tahu setiap perubahan status usulannya. */
class StatusUsulanDiubah extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly StatusUsulan $status, public readonly ?string $catatan)
    {
        $this->onQueue('notifikasi');
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /** @return array{judul: string, isi: string, tautan: string} */
    public function toArray(object $notifiable): array
    {
        return ['judul' => 'Status usulan berubah', 'isi' => $this->status->label().($this->catatan ? '. Catatan: '.$this->catatan : ''), 'tautan' => '/app/usulan'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $surat = (new MailMessage)->subject('Status usulan SIMBINTAL: '.$this->status->label())
            ->greeting('Status usulan Anda berubah')
            ->line('Status terbaru: '.$this->status->label().'.');

        if ($this->catatan !== null && $this->catatan !== '') {
            $surat->line('Catatan: '.$this->catatan);
        }

        return $surat->action('Lihat usulan', url('/app/usulan'));
    }
}
