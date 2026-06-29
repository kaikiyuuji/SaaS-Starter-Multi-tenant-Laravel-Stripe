<?php

namespace App\Actions\Organizations;

use App\Models\Organization;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SwitchActiveOrganization
{
    public function handle(User $user, Organization $organization): void
    {
        $isMember = $user->organizationMemberships()
            ->whereBelongsTo($organization)
            ->exists();

        if (! $isMember) {
            throw new HttpException(403);
        }

        session(['active_organization_id' => $organization->id]);
    }
}
