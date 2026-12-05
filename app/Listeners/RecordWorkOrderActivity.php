<?php

namespace App\Listeners;

use App\Events\WorkOrderCreated;
use App\Events\WorkOrderStatusChanged;
use App\Models\ActivityLog;
use App\Notifications\WorkOrderAssignedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class RecordWorkOrderActivity implements ShouldQueue
{
    public function handle(WorkOrderCreated|WorkOrderStatusChanged $event): void
    {
        $order = $event->workOrder;
        $created = $event instanceof WorkOrderCreated;
        $userId = $order->reported_by;
        $action = $created ? 'work_order.created' : 'work_order.status_changed';

        ActivityLog::create([
            'team_id' => $order->team_id,
            'user_id' => $userId,
            'subject_type' => $order::class,
            'subject_id' => $order->id,
            'action' => $action,
            'properties' => $created
                ? ['number' => $order->number, 'title' => $order->title]
                : ['from' => $event->previousStatus, 'to' => $order->status],
        ]);

        if ($created && $order->assignee) {
            $order->assignee->notify(new WorkOrderAssignedNotification($order));
        }
    }
}
