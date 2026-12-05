<?php

namespace App\Providers;

use App\Events\WorkOrderCreated;
use App\Events\WorkOrderStatusChanged;
use App\Listeners\RecordWorkOrderActivity;
use App\Models\Asset;
use App\Models\WorkOrder;
use App\Policies\AssetPolicy;
use App\Policies\WorkOrderPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        Event::listen(WorkOrderCreated::class, RecordWorkOrderActivity::class);
        Event::listen(WorkOrderStatusChanged::class, RecordWorkOrderActivity::class);
        Gate::policy(WorkOrder::class, WorkOrderPolicy::class);
        Gate::policy(Asset::class, AssetPolicy::class);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
