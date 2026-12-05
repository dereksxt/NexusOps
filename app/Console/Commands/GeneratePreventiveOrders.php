<?php

namespace App\Console\Commands;

use App\Jobs\GeneratePreventiveWorkOrder;
use App\Models\MaintenancePlan;
use Illuminate\Console\Command;

class GeneratePreventiveOrders extends Command
{
    protected $signature = 'nexusops:generate-preventive';

    protected $description = 'Generate work orders for preventive plans due today';

    public function handle(): int
    {
        $plans = MaintenancePlan::query()
            ->where('is_active', true)
            ->whereDate('next_due_at', '<=', today())
            ->get(['id']);

        foreach ($plans as $plan) {
            GeneratePreventiveWorkOrder::dispatch($plan->id);
        }

        $this->info("Queued {$plans->count()} preventive plan(s).");

        return self::SUCCESS;
    }
}
