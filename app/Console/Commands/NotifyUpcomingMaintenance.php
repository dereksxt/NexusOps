<?php

namespace App\Console\Commands;

use App\Models\MaintenancePlan;
use App\Notifications\MaintenanceDueNotification;
use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;

class NotifyUpcomingMaintenance extends Command
{
    protected $signature = 'nexusops:notify-maintenance';

    protected $description = 'Notify workspace members about preventive plans due tomorrow';

    public function handle(): int
    {
        $plans = MaintenancePlan::query()
            ->with(['team', 'asset:id,name', 'assignee:id,name'])
            ->where('is_active', true)
            ->whereDate('next_due_at', today()->addDay())
            ->get();
        $sent = 0;

        foreach ($plans as $plan) {
            $recipients = $plan->assignee
                ? collect([$plan->assignee])
                : $plan->team->members()->wherePivotIn('role', ['owner', 'admin', 'manager'])->get();

            foreach ($recipients as $recipient) {
                $alreadySent = $recipient->notifications()
                    ->where('type', MaintenanceDueNotification::class)
                    ->get(['data'])
                    ->contains(fn (DatabaseNotification $notification): bool =>
                        (int) ($notification->data['maintenance_plan_id'] ?? 0) === $plan->id
                        && ($notification->data['due_date'] ?? null) === $plan->next_due_at->toDateString()
                    );

                if (! $alreadySent) {
                    $recipient->notify(new MaintenanceDueNotification($plan));
                    $sent++;
                }
            }
        }

        $this->info("Sent {$sent} maintenance reminder(s).");

        return self::SUCCESS;
    }
}
