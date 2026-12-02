<?php

namespace App\Modules\Akun\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** US-5.4: pemohon diberi tahu hasil verifikasi akunnya. */
class AkunDiputuskan extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly string $keputusan, private readonly ?string $catatan)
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
        $surat = (new MailMessage)->greeting('Hasil verifikasi akun SIMBINTAL');

        return match ($this->keputusan) {
            'terverifikasi' => $surat->subject('Akun SIMBINTAL Anda terverifikasi')
                ->line('Akun Anda telah diverifikasi oleh operator desa/kelurahan. Anda dapat mengajukan usulan saat pendaftaran dibuka.')
                ->action('Buka SIMBINTAL', url('/app')),
            'perlu_perbaikan' => $surat->subject('Akun SIMBINTAL Anda perlu diperbaiki')
                ->line('Operator desa/kelurahan meminta Anda memperbaiki data akun.')
                ->line('Catatan: '.$this->catatan)
                ->action('Perbaiki akun', url('/app/akun/perbaiki')),
            default => $surat->subject('Akun SIMBINTAL Anda ditolak')
                ->line('Maaf, akun Anda ditolak oleh operator desa/kelurahan.')
                ->line('Alasan: '.$this->catatan)
                ->line('Hubungi operator desa/kelurahan Anda bila ada yang perlu diklarifikasi.'),
        };
    }
}
