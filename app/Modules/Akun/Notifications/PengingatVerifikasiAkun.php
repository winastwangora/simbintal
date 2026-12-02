<?php

namespace App\Modules\Akun\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** O-13: pengingat operator desa atas akun pemohon yang menunggu lebih dari 3 hari kerja. */
class PengingatVerifikasiAkun extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly int $jumlah)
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
            ->subject("{$this->jumlah} akun pemohon menunggu verifikasi Anda")
            ->line("Ada {$this->jumlah} akun pemohon di desa/kelurahan Anda yang menunggu verifikasi lebih dari 3 hari kerja.")
            ->action('Verifikasi sekarang', url('/app/verifikasi-akun'));
    }
}
