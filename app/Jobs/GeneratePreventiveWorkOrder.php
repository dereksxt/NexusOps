<?php

namespace App\Jobs;

use App\Events\WorkOrderCreated;
use App\Models\MaintenancePlan;
use App\Models\WorkOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GeneratePreventiveWorkOrder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $maintenancePlanId) {}

    public function handle(): void
    {
        DB::transaction(function (): void {
            $plan = MaintenancePlan::query()->lockForUpdate()->find($this->maintenancePlanId);

            if (! $plan || ! $plan->is_active || $plan->next_due_at->isFuture()) {
                return;
            }

            $order = WorkOrder::create([
                'team_id' => $plan->team_id,
                'asset_id' => $plan->asset_id,
                'maintenance_plan_id' => $plan->id,
                'assigned_to' => $plan->assigned_to,
                'reported_by' => null,
                'number' => 'NX-'.now()->format('ymd').'-'.Str::upper(Str::random(4)),
                'title' => $plan->title,
                'description' => $plan->instructions,
                'type' => 'preventive',
                'priority' => 'low',
                'status' => 'open',
                'due_at' => $plan->next_due_at->endOfDay(),
                'sla_minutes' => 10080,
            ]);

            $plan->last_generated_at = now();
            $plan->next_due_at = match ($plan->interval_unit) {
                'day' => $plan->next_due_at->addDays($plan->interval_value),
                'week' => $plan->next_due_at->addWeeks($plan->interval_value),
                'year' => $plan->next_due_at->addYears($plan->interval_value),
                default => $plan->next_due_at->addMonths($plan->interval_value),
            };
            $plan->save();

            WorkOrderCreated::dispatch($order);
        });
    }
}
