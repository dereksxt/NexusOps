<?php

use App\Models\TeamInvitation;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function () {
    TeamInvitation::query()
        ->whereNotNull('expires_at')
        ->where('expires_at', '<', now())
        ->delete();
})->daily()->description('Delete expired team invitations');

Schedule::command('nexusops:generate-preventive')->dailyAt('06:00')->withoutOverlapping();
Schedule::command('nexusops:notify-maintenance')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('nexusops:check-sla')->everyFifteenMinutes()->withoutOverlapping();
