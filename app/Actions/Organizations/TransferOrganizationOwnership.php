<?php

namespace App\Actions\Organizations;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class TransferOrganizationOwnership
{
    public function __construct(private PermissionService $permissions) {}

    public function handle(User $actor, Organization $organization, User $newOwner): void
    {
        $actorMembership = $this->permissions->membership($actor, $organization);

        if ($actorMembership?->role !== OrganizationMember::ROLE_OWNER) {
            throw new HttpException(403);
        }

        $newOwnerMembership = $this->permissions->membership($newOwner, $organization);

        if ($newOwnerMembership === null) {
            throw new NotFoundHttpException;
        }

        DB::transaction(function () use ($actor, $actorMembership, $newOwner, $newOwnerMembership): void {
            $newOwnerMembership->update(['role' => OrganizationMember::ROLE_OWNER]);

            if ((int) $actor->id !== (int) $newOwner->id) {
                $actorMembership->update(['role' => OrganizationMember::ROLE_ADMIN]);
            }
        });
    }
}
