<?php

namespace App\Http\Controllers\Organizations;

use App\Actions\Invitations\InviteOrganizationMember;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrganizationInvitationRequest;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;

class OrganizationInvitationController extends Controller
{
    public function store(
        StoreOrganizationInvitationRequest $request,
        Organization $organization,
        InviteOrganizationMember $inviteOrganizationMember
    ): RedirectResponse {
        $validated = $request->validated();

        $inviteOrganizationMember->handle(
            $request->user(),
            $organization,
            $validated['email'],
            $validated['role'],
        );

        return redirect("/organizations/{$organization->id}/members");
    }
}
