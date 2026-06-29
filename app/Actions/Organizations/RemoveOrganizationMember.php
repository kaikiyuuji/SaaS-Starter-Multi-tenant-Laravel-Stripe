<?php

namespace App\Actions\Organizations;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class RemoveOrganizationMember
{
    public function handle(User $actor, Organization $organization, User $member): void
    {
        if (! $actor->canInOrganization('members:remove', $organization)) {
            throw new HttpException(403);
        }

        $targetMembership = $this->membership($organization, $member);

        if ($targetMembership === null) {
            throw new NotFoundHttpException;
        }

        $actorMembership = $this->membership($organization, $actor);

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
        $membership = $this->membership($organization, $user);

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

    private function membership(Organization $organization, User $user): ?OrganizationMember
    {
        return OrganizationMember::query()
            ->whereBelongsTo($organization)
            ->whereBelongsTo($user)
            ->first();
    }
}
