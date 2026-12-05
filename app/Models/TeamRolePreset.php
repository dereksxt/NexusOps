<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentTeam;
use Illuminate\Database\Eloquent\Model;

class TeamRolePreset extends Model
{
    use BelongsToCurrentTeam;

    protected $table = 'team_roles';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['permissions' => 'array'];
    }
}
