<?php

namespace App\Modules\Akun\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** AUTH-05: tautan atur ulang kata sandi; masa berlaku mengikuti config auth.passwords.users.expire. */
class TautanAturUlangSandi extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $token)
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
        $menit = (int) config('auth.passwords.users.expire');
        $tautan = route('sandi.atur-ulang', ['token' => $this->token, 'email' => $notifiable->email]);

        return (new MailMessage)
            ->subject('Atur ulang kata sandi SIMBINTAL')
            ->greeting("Halo {$notifiable->name},")
            ->line('Kami menerima permintaan mengatur ulang kata sandi akun SIMBINTAL Anda.')
            ->action('Atur ulang kata sandi', $tautan)
            ->line("Tautan berlaku {$menit} menit dan hanya dapat dipakai sekali.")
            ->line('Jika Anda tidak merasa memintanya, abaikan surel ini; kata sandi Anda tidak berubah.');
    }
}
