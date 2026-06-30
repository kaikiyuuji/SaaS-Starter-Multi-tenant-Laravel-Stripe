<?php

namespace App\Actions\Organizations;

use App\Models\Organization;
use App\Models\User;
use App\Services\PermissionService;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SwitchActiveOrganization
{
    public function __construct(private PermissionService $permissions) {}

    public function handle(User $user, Organization $organization): void
    {
        if ($this->permissions->membership($user, $organization) === null) {
            throw new HttpException(403);
        }

        session(['active_organization_id' => $organization->id]);
    }
}
