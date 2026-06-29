<?php

namespace App\Http\Controllers\Organizations;

use App\Actions\Organizations\SwitchActiveOrganization;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SwitchActiveOrganizationController extends Controller
{
    public function store(Request $request, SwitchActiveOrganization $switchActiveOrganization): RedirectResponse
    {
        $validated = $request->validate([
            'organization_id' => ['required', 'integer', 'exists:organizations,id'],
        ]);

        $organization = Organization::query()->findOrFail($validated['organization_id']);

        $switchActiveOrganization->handle($request->user(), $organization);

        return redirect('/dashboard');
    }
}
