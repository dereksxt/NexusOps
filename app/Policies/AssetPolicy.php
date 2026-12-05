<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\Team;
use App\Models\User;

class AssetPolicy
{
    public function viewAny(User $user, Team $team): bool
    {
        return $user->canOperate($team, 'assets.view');
    }

    public function create(User $user, Team $team): bool
    {
        return $user->canOperate($team, 'assets.manage');
    }

    public function update(User $user, Asset $asset): bool
    {
        return $user->canOperate($asset->team, 'assets.manage');
    }
}
