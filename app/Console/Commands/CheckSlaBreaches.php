<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\WorkOrder;
use App\Models\WorkOrderStatus;
use Illuminate\Console\Command;

class CheckSlaBreaches extends Command
{
    protected $signature = 'nexusops:check-sla';

    protected $description = 'Record SLA breaches for overdue work orders';

    public function handle(): int
    {
        WorkOrder::query()
            ->whereNotNull('due_at')
            ->where('due_at', '<', now())
            ->whereNotIn('status', WorkOrderStatus::query()
                ->select('key')
                ->whereColumn('work_order_statuses.team_id', 'work_orders.team_id')
                ->where('is_terminal', true))
            ->each(function (WorkOrder $order): void {
                $exists = ActivityLog::query()
                    ->where('subject_type', WorkOrder::class)
                    ->where('subject_id', $order->id)
                    ->where('action', 'sla.breached')
                    ->exists();

                if (! $exists) {
                    ActivityLog::create([
                        'team_id' => $order->team_id,
                        'user_id' => null,
                        'subject_type' => WorkOrder::class,
                        'subject_id' => $order->id,
                        'action' => 'sla.breached',
                        'properties' => ['number' => $order->number, 'due_at' => $order->due_at->toIso8601String()],
                    ]);
                }
            });

        $this->info('SLA sweep completed.');

        return self::SUCCESS;
    }
}
