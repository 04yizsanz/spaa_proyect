<?php

namespace App\Notifications;

use App\Models\Cita;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CitaConfirmadaNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Cita $cita
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $profesional = trim(($this->cita->empleado?->nombre ?? '').' '.($this->cita->empleado?->apellido ?? ''));

        return (new MailMessage)
            ->subject('Tu cita fue confirmada — Asha Spa')
            ->greeting("Hola, {$notifiable->nombre}")
            ->line('Tu solicitud de cita fue confirmada.')
            ->line('Servicio: '.($this->cita->servicio?->nombre ?? 'Servicio'))
            ->line('Fecha: '.$this->cita->fecha?->format('d/m/Y'))
            ->line('Hora: '.substr((string) $this->cita->hora, 0, 5))
            ->line('Profesional: '.($profesional !== '' ? $profesional : 'Por asignar'))
            ->action('Ver mis citas', route('citas.show', $this->cita->citas_id))
            ->salutation('Equipo de Asha Spa');
    }
}
