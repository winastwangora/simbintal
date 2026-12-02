<?php

namespace App\Modules\Akun\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class UndanganAktivasi extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct()
    {
        $this->onQueue('notifikasi');
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $jam = (int) config('simbintal.akun.aktivasi_jam');
        $tautan = URL::temporarySignedRoute('aktivasi', now()->addHours($jam), ['user' => $notifiable->ulid]);

        return (new MailMessage)
            ->subject('Aktivasi akun SIMBINTAL')
            ->greeting("Halo {$notifiable->name},")
            ->line('Akun SIMBINTAL Anda telah dibuat. Klik tombol di bawah untuk menetapkan kata sandi dan mengaktifkan akun.')
            ->action('Aktifkan akun', $tautan)
            ->line("Tautan berlaku {$jam} jam dan hanya dapat dipakai sekali.")
            ->line('Jika Anda tidak merasa meminta akun ini, abaikan surel ini.');
    }
}
