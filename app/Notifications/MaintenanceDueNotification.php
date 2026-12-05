<?php

namespace App\Notifications;

use App\Models\MaintenancePlan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MaintenanceDueNotification extends Notification
{
    use Queueable;

    public function __construct(public MaintenancePlan $plan) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        $team = $this->plan->team;

        return [
            'team_id' => $this->plan->team_id,
            'maintenance_plan_id' => $this->plan->id,
            'due_date' => $this->plan->next_due_at->toDateString(),
            'title' => 'Mantenimiento próximo',
            'body' => $this->plan->title.' · '.($this->plan->asset?->name ?? 'Activo'),
            'url' => '/'.$team->slug.'/dashboard?view=maintenance',
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Mantenimiento programado para mañana')
            ->greeting('Hola '.$notifiable->name)
            ->line('La intervención «'.$this->plan->title.'» está prevista para mañana, '.$this->plan->next_due_at->format('d/m/Y').'.')
            ->line('Activo: '.($this->plan->asset?->name ?? 'sin activo asociado').'.')
            ->action('Abrir NexusOps', url('/'.$this->plan->team->slug.'/dashboard?view=maintenance'))
            ->line('Este recordatorio se ha enviado al equipo de mantenimiento.');
    }
}
