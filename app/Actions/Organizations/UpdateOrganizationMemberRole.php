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

class UpdateOrganizationMemberRole
{
    public function __construct(
        private PermissionService $permissions,
        private AuditLogger $audit,
    ) {}

    public function handle(User $actor, Organization $organization, User $member, string $role): OrganizationMember
    {
        Gate::forUser($actor)->authorize('members:update', $organization);

        if (! in_array($role, OrganizationMember::roles(), true)) {
            throw ValidationException::withMessages([
                'role' => 'The selected role is invalid.',
            ]);
        }

        $actorMembership = $this->permissions->membership($actor, $organization);
        $targetMembership = $this->permissions->membership($member, $organization);

        if ($targetMembership === null) {
            throw new NotFoundHttpException;
        }

        if ($role === OrganizationMember::ROLE_OWNER && $actorMembership?->role !== OrganizationMember::ROLE_OWNER) {
            abort(403);
        }

        if (
            $targetMembership->role === OrganizationMember::ROLE_OWNER
            && $actorMembership?->role !== OrganizationMember::ROLE_OWNER
        ) {
            abort(403);
        }

        if (
            $targetMembership->role === OrganizationMember::ROLE_OWNER
            && $role !== OrganizationMember::ROLE_OWNER
        ) {
            $this->guardLastOwner($organization);
        }

        $oldRole = $targetMembership->role;

        $targetMembership->update(['role' => $role]);

        $this->audit->log('members.role_updated', $organization, $actor, $targetMembership, [
            'member_user_id' => $member->id,
            'old_role' => $oldRole,
            'new_role' => $role,
        ]);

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
