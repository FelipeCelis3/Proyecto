<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RadicacionConfirmacionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [10, 30, 60, 120];

    public function __construct(public string $numeroRadicacion)
    {
        $this->afterCommit = true;
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Solicitud recibida '.$this->numeroRadicacion)
            ->greeting('Hola')
            ->line('Hemos recibido tu solicitud. Número de radicado: '.$this->numeroRadicacion.'.')
            ->line('El centro se comunicará contigo para entregarte tu acceso.')
            ->salutation('Saludos, '.config('centro.nombre'));
    }
}
