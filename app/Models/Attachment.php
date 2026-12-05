<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentTeam;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Attachment extends Model
{
    use BelongsToCurrentTeam;

    protected $guarded = ['id'];

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }
}
