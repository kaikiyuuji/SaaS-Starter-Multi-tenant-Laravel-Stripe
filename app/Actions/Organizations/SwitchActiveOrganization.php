<?php

namespace App\Actions\Organizations;

use App\Models\Organization;
use App\Models\User;
use App\Services\PermissionService;

class SwitchActiveOrganization
{
    public function __construct(private PermissionService $permissions) {}

    public function handle(User $user, Organization $organization): void
    {
        if ($this->permissions->membership($user, $organization) === null) {
            abort(403);
        }

        session(['active_organization_id' => $organization->id]);
    }
}
