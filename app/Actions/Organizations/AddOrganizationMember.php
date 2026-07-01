<?php

namespace App\Actions\Organizations;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Services\AuditLogger;
use InvalidArgumentException;

class AddOrganizationMember
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(Organization $organization, User $user, string $role = OrganizationMember::ROLE_MEMBER): OrganizationMember
    {
        if (! in_array($role, OrganizationMember::roles(), true)) {
            throw new InvalidArgumentException("Invalid organization role [{$role}].");
        }

        $membership = OrganizationMember::query()->firstOrCreate(
            [
                'organization_id' => $organization->id,
                'user_id' => $user->id,
            ],
            ['role' => $role],
        );

        if ($membership->wasRecentlyCreated) {
            $this->audit->log('members.created', $organization, null, $membership, [
                'member_user_id' => $user->id,
                'role' => $role,
            ]);
        }

        return $membership;
    }
}
