<?php

namespace App\Enums;

enum TeamRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Member = 'member';
    case Manager = 'manager';
    case Technician = 'technician';
    case Viewer = 'viewer';

    /**
     * Get the display label for the role.
     */
    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * Get all the permissions for this role.
     *
     * @return array<TeamPermission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Owner => TeamPermission::cases(),
            self::Admin => [
                TeamPermission::UpdateTeam,
                TeamPermission::AddMember,
                TeamPermission::CreateInvitation,
                TeamPermission::CancelInvitation,
            ],
            self::Manager => [
                TeamPermission::UpdateTeam,
                TeamPermission::CreateInvitation,
                TeamPermission::CancelInvitation,
            ],
            self::Member, self::Technician, self::Viewer => [],
        };
    }

    /** @return list<string> */
    public function operationalPermissions(): array
    {
        $all = ['orders.view', 'orders.create', 'orders.update', 'assets.view', 'assets.manage', 'maintenance.view', 'maintenance.manage', 'inventory.view', 'inventory.manage', 'reports.view', 'team.manage'];

        return match ($this) {
            self::Owner, self::Admin => $all,
            self::Manager => array_values(array_diff($all, ['team.manage'])),
            self::Technician => ['orders.view', 'orders.create', 'orders.update', 'assets.view', 'maintenance.view', 'inventory.view'],
            self::Viewer => ['orders.view', 'assets.view', 'maintenance.view', 'inventory.view', 'reports.view'],
            self::Member => ['orders.view', 'orders.create', 'assets.view', 'maintenance.view'],
        };
    }

    /**
     * Determine if the role has the given permission.
     */
    public function hasPermission(TeamPermission $permission): bool
    {
        return in_array($permission, $this->permissions());
    }

    /**
     * Get the hierarchy level for this role.
     * Higher numbers indicate higher privileges.
     */
    public function level(): int
    {
        return match ($this) {
            self::Owner => 3,
            self::Admin, self::Manager => 2,
            self::Member, self::Technician, self::Viewer => 1,
        };
    }

    /**
     * Check if this role is at least as privileged as another role.
     */
    public function isAtLeast(TeamRole $role): bool
    {
        return $this->level() >= $role->level();
    }

    /**
     * Get the roles that can be assigned to team members (excludes Owner).
     *
     * @return array<array{value: string, label: string}>
     */
    public static function assignable(): array
    {
        return collect(self::cases())
            ->filter(fn (self $role) => $role !== self::Owner)
            ->map(fn (self $role) => ['value' => $role->value, 'label' => $role->label()])
            ->values()
            ->toArray();
    }
}
