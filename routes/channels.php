<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\User;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

Broadcast::channel('teams.{teamId}', function (User $user, int $teamId): bool {
    return $user->teams()->whereKey($teamId)->exists();
});
