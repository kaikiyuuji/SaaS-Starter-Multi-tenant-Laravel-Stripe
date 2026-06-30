<?php

namespace App\Actions\Organizations;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class RemoveOrganizationMember
{
    public function __construct(private PermissionService $permissions) {}

    public function handle(User $actor, Organization $organization, User $member): void
    {
        if (! $actor->canInOrganization('members:remove', $organization)) {
            throw new HttpException(403);
        }

        $targetMembership = $this->permissions->membership($member, $organization);

        if ($targetMembership === null) {
            throw new NotFoundHttpException;
        }

        $actorMembership = $this->permissions->membership($actor, $organization);

        if (
            $targetMembership->role === OrganizationMember::ROLE_OWNER
            && $actorMembership?->role !== OrganizationMember::ROLE_OWNER
        ) {
            throw new HttpException(403);
        }

        $this->guardLastOwner($organization, $targetMembership);

        $targetMembership->delete();
    }

    public function leave(User $user, Organization $organization): void
    {
        $membership = $this->permissions->membership($user, $organization);

        if ($membership === null) {
            throw new HttpException(403);
        }

        $this->guardLastOwner($organization, $membership);

        $membership->delete();
    }

    private function guardLastOwner(Organization $organization, OrganizationMember $membership): void
    {
        if ($membership->role !== OrganizationMember::ROLE_OWNER) {
            return;
        }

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
