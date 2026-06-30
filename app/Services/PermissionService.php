<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;

class PermissionService
{
    public const PERMISSIONS = [
        'organization:update',
        'organization:delete',
        'members:view',
        'members:invite',
        'members:update',
        'members:remove',
        'billing:manage',
        'projects:create',
        'projects:update',
        'projects:delete',
    ];

    private const ROLE_PERMISSIONS = [
        'admin' => [
            'organization:update',
            'members:view',
            'members:invite',
            'members:update',
            'members:remove',
            'projects:create',
            'projects:update',
            'projects:delete',
        ],
        'member' => [
            'members:view',
            'projects:create',
            'projects:update',
        ],
        'billing' => [
            'billing:manage',
        ],
        'viewer' => [
            'members:view',
        ],
    ];

    public function can(User $user, string $permission, Organization $organization): bool
    {
        $membership = $this->membership($user, $organization);

        if ($membership === null) {
            return false;
        }

        if ($membership->role === OrganizationMember::ROLE_OWNER) {
            return true;
        }

        return in_array($permission, self::ROLE_PERMISSIONS[$membership->role] ?? [], true);
    }

    /**
     * @return list<string>
     */
    public static function permissions(): array
    {
        return self::PERMISSIONS;
    }

    public function membership(User $user, Organization $organization): ?OrganizationMember
    {
        return OrganizationMember::query()
            ->whereBelongsTo($organization)
            ->whereBelongsTo($user)
            ->first();
    }
}
