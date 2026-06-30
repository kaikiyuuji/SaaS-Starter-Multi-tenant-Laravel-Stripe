<?php

namespace App\Http\Controllers\Invitations;

use App\Actions\Invitations\AcceptOrganizationInvitation;
use App\Http\Controllers\Controller;
use App\Models\OrganizationInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AcceptOrganizationInvitationController extends Controller
{
    public function store(
        Request $request,
        OrganizationInvitation $invitation,
        AcceptOrganizationInvitation $acceptOrganizationInvitation
    ): RedirectResponse {
        $validated = $request->validate([
            'token' => ['required', 'string'],
        ]);

        $acceptOrganizationInvitation->handle($request->user(), $invitation, $validated['token']);

        $request->session()->put('active_organization_id', $invitation->organization_id);

        return redirect('/dashboard');
    }
}
