<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentTeam;
use Illuminate\Database\Eloquent\Model;

class WorkOrderStatus extends Model
{
    use BelongsToCurrentTeam;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_terminal' => 'boolean',
            'is_resolved' => 'boolean',
        ];
    }
}
