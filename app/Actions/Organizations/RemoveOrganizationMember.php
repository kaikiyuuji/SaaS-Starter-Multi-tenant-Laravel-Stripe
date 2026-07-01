<?php

namespace App\Actions\Organizations;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PermissionService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class RemoveOrganizationMember
{
    public function __construct(
        private PermissionService $permissions,
        private AuditLogger $audit,
    ) {}

    public function handle(User $actor, Organization $organization, User $member): void
    {
        Gate::forUser($actor)->authorize('members:remove', $organization);

        $targetMembership = $this->permissions->membership($member, $organization);

        if ($targetMembership === null) {
            throw new NotFoundHttpException;
        }

        $actorMembership = $this->permissions->membership($actor, $organization);

        if (
            $targetMembership->role === OrganizationMember::ROLE_OWNER
            && $actorMembership?->role !== OrganizationMember::ROLE_OWNER
        ) {
            abort(403);
        }

        $this->guardLastOwner($organization, $targetMembership);

        $this->audit->log('members.removed', $organization, $actor, $targetMembership, [
            'member_user_id' => $member->id,
            'role' => $targetMembership->role,
        ]);

        $targetMembership->delete();
    }

    public function leave(User $user, Organization $organization): void
    {
        $membership = $this->permissions->membership($user, $organization);

        if ($membership === null) {
            abort(403);
        }

        $this->guardLastOwner($organization, $membership);

        $this->audit->log('members.left', $organization, $user, $membership, [
            'member_user_id' => $user->id,
            'role' => $membership->role,
        ]);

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
