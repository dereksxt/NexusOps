<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;
use App\Models\WorkOrder;

class WorkOrderPolicy
{
    public function viewAny(User $user, Team $team): bool
    {
        return $user->canOperate($team, 'orders.view');
    }

    public function view(User $user, WorkOrder $workOrder): bool
    {
        return $user->canOperate($workOrder->team, 'orders.view');
    }

    public function create(User $user, Team $team): bool
    {
        return $user->canOperate($team, 'orders.create');
    }

    public function update(User $user, WorkOrder $workOrder): bool
    {
        return $user->canOperate($workOrder->team, 'orders.update');
    }
}
