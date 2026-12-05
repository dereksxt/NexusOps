<?php

namespace App\Notifications;

use App\Models\WorkOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class WorkOrderAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(public WorkOrder $workOrder) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'team_id' => $this->workOrder->team_id,
            'title' => 'Nueva orden asignada',
            'body' => $this->workOrder->number.' · '.$this->workOrder->title,
            'url' => '/'.$this->workOrder->team?->slug.'/dashboard?view=work-orders',
            'work_order_id' => $this->workOrder->id,
        ];
    }
}
