<?php

namespace App\Actions\Organizations;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class UpdateOrganizationMemberRole
{
    public function __construct(private PermissionService $permissions) {}

    public function handle(User $actor, Organization $organization, User $member, string $role): OrganizationMember
    {
        if (! $actor->canInOrganization('members:update', $organization)) {
            throw new HttpException(403);
        }

        $actorMembership = $this->permissions->membership($actor, $organization);
        $targetMembership = $this->permissions->membership($member, $organization);

        if ($targetMembership === null) {
            throw new NotFoundHttpException;
        }

        if ($role === OrganizationMember::ROLE_OWNER && $actorMembership?->role !== OrganizationMember::ROLE_OWNER) {
            throw new HttpException(403);
        }

        if (
            $targetMembership->role === OrganizationMember::ROLE_OWNER
            && $actorMembership?->role !== OrganizationMember::ROLE_OWNER
        ) {
            throw new HttpException(403);
        }

        if (
            $targetMembership->role === OrganizationMember::ROLE_OWNER
            && $role !== OrganizationMember::ROLE_OWNER
        ) {
            $this->guardLastOwner($organization);
        }

        $targetMembership->update(['role' => $role]);

        return $targetMembership;
    }

    private function guardLastOwner(Organization $organization): void
    {
        $ownerCount = OrganizationMember::query()
            ->whereBelongsTo($organization)
            ->where('role', OrganizationMember::ROLE_OWNER)
            ->count();

        if ($ownerCount <= 1) {
            throw ValidationException::withMessages([
                'owner' => 'The organization must keep at least one owner.',
            ]);
        }
    }
}
