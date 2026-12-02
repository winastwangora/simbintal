<?php

namespace App\Modules\Akun\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class KodeOtp extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly string $kode, private readonly int $berlakuMenit)
    {
        $this->onQueue('notifikasi');
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode verifikasi SIMBINTAL')
            ->greeting('Kode verifikasi Anda')
            ->line("**{$this->kode}**")
            ->line("Kode berlaku {$this->berlakuMenit} menit dan hanya dapat dipakai untuk akun ini.")
            ->line('Jangan bagikan kode ini kepada siapa pun, termasuk petugas.')
            ->line('Jika Anda tidak merasa mendaftar, abaikan surel ini.');
    }
}
