<?php

namespace App\Models;

use App\Concerns\GeneratesUniqueTeamSlugs;
use App\Enums\TeamRole;
use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property bool $is_personal
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, TeamInvitation> $invitations
 * @property-read Collection<int, Membership> $memberships
 * @property-read Collection<int, User> $members
 */
#[Fillable(['name', 'slug', 'is_personal'])]
class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use GeneratesUniqueTeamSlugs, HasFactory, SoftDeletes;

    /**
     * Bootstrap the model and its traits.
     */
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Team $team) {
            if (empty($team->slug)) {
                $team->slug = static::generateUniqueTeamSlug($team->name);
            }
        });

        static::updating(function (Team $team) {
            if ($team->isDirty('name')) {
                $team->slug = static::generateUniqueTeamSlug($team->name, $team->id);
            }
        });

        static::created(function (Team $team): void {
            $now = now();
            DB::table('work_order_statuses')->insert([
                ['team_id' => $team->id, 'name' => 'Abierta', 'key' => 'open', 'color' => 'blue', 'sort_order' => 0, 'is_terminal' => false, 'is_resolved' => false, 'created_at' => $now, 'updated_at' => $now],
                ['team_id' => $team->id, 'name' => 'En curso', 'key' => 'in_progress', 'color' => 'mint', 'sort_order' => 1, 'is_terminal' => false, 'is_resolved' => false, 'created_at' => $now, 'updated_at' => $now],
                ['team_id' => $team->id, 'name' => 'En pausa', 'key' => 'on_hold', 'color' => 'amber', 'sort_order' => 2, 'is_terminal' => false, 'is_resolved' => false, 'created_at' => $now, 'updated_at' => $now],
                ['team_id' => $team->id, 'name' => 'Resuelta', 'key' => 'completed', 'color' => 'green', 'sort_order' => 3, 'is_terminal' => true, 'is_resolved' => true, 'created_at' => $now, 'updated_at' => $now],
                ['team_id' => $team->id, 'name' => 'Cancelada', 'key' => 'cancelled', 'color' => 'slate', 'sort_order' => 4, 'is_terminal' => true, 'is_resolved' => false, 'created_at' => $now, 'updated_at' => $now],
            ]);
            TeamSubscription::create(['team_id' => $team->id, 'plan' => 'free', 'status' => 'trialing', 'trial_ends_at' => now()->addDays(14)]);
        });
    }

    /**
     * Get the team owner.
     */
    public function owner(): ?Model
    {
        return $this->members()
            ->wherePivot('role', TeamRole::Owner->value)
            ->first();
    }

    /**
     * Get all members of this team.
     *
     * @return BelongsToMany<User, $this, Membership, 'pivot'>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'team_members', 'team_id', 'user_id')
            ->using(Membership::class)
            ->withPivot(['role', 'custom_role_id'])
            ->withTimestamps();
    }

    /**
     * Get all memberships for this team.
     *
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * Get all invitations for this team.
     *
     * @return HasMany<TeamInvitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(TeamInvitation::class);
    }

    /** @return HasMany<TeamRolePreset, $this> */
    public function customRoles(): HasMany
    {
        return $this->hasMany(TeamRolePreset::class);
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(TeamSubscription::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_personal' => 'boolean',
        ];
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
