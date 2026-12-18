<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccesoRadicacionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [10, 30, 60, 120];

    public function __construct(
        public string $correo,
        public string $contrasenaTemporal,
        public string $numeroRadicacion,
    ) {
        $this->afterCommit = true;
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url(route('login'));

        return (new MailMessage)
            ->subject('Acceso a su radicación '.$this->numeroRadicacion)
            ->greeting('Hola, '.$notifiable->nombre)
            ->line('Se ha recibido su radicación '.$this->numeroRadicacion.' en '.config('centro.nombre').'.')
            ->line('Puede ingresar al sistema con los siguientes datos:')
            ->line('Correo: '.$this->correo)
            ->line('Contraseña temporal: '.$this->contrasenaTemporal)
            ->action('Ingresar al sistema', $url)
            ->line('Por seguridad, al ingresar deberá cambiar su contraseña.')
            ->salutation('Saludos, '.config('app.name'));
    }
}
