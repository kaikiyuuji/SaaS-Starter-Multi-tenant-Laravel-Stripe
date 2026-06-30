<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\OrganizationInvitation;
use App\Models\User;

class OrganizationInvitationPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, OrganizationInvitation $organizationInvitation): bool
    {
        return $user->canInOrganization('members:view', $organizationInvitation->organization);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user, Organization $organization): bool
    {
        return $user->canInOrganization('members:invite', $organization);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, OrganizationInvitation $organizationInvitation): bool
    {
        return $user->canInOrganization('members:invite', $organizationInvitation->organization);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, OrganizationInvitation $organizationInvitation): bool
    {
        return $user->canInOrganization('members:invite', $organizationInvitation->organization);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, OrganizationInvitation $organizationInvitation): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, OrganizationInvitation $organizationInvitation): bool
    {
        return false;
    }
}
