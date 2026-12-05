<?php

namespace App\Models\Concerns;

use App\Models\Team;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToCurrentTeam
{
    protected static function bootBelongsToCurrentTeam(): void
    {
        static::addGlobalScope('current_team', function (Builder $query): void {
            if (auth()->check()) {
                $teamId = request()->attributes->get('tenant.id');
                $requestedTeam = request()->route('current_team');

                if (! $teamId && $requestedTeam) {
                    $slug = $requestedTeam instanceof Team ? $requestedTeam->slug : $requestedTeam;
                    $teamId = Team::query()->where('slug', $slug)->value('id');
                }

                $teamId ??= auth()->user()->current_team_id;
                $teamId
                    ? $query->where($query->getModel()->qualifyColumn('team_id'), $teamId)
                    : $query->whereRaw('1 = 0');
            }
        });

        static::creating(function ($model): void {
            if (! $model->team_id && request()->attributes->get('tenant.id')) {
                $model->team_id = request()->attributes->get('tenant.id');
            }
        });
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
