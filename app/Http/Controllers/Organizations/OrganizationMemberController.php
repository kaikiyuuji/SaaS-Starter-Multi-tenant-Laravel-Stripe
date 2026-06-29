<?php

namespace App\Http\Controllers\Organizations;

use App\Actions\Organizations\RemoveOrganizationMember;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class OrganizationMemberController extends Controller
{
    public function index(Request $request, Organization $organization): JsonResponse
    {
        abort_unless($request->user()->canInOrganization('members:view', $organization), HttpResponse::HTTP_FORBIDDEN);

        $members = $organization->users()
            ->select('users.id', 'users.name', 'users.email')
            ->orderBy('users.name')
            ->get();

        return response()->json(['data' => $members]);
    }

    public function destroy(
        Request $request,
        Organization $organization,
        User $user,
        RemoveOrganizationMember $removeMember
    ): Response|JsonResponse|RedirectResponse {
        try {
            $removeMember->handle($request->user(), $organization, $user);
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                    'errors' => $exception->errors(),
                ], HttpResponse::HTTP_UNPROCESSABLE_ENTITY);
            }

            throw $exception;
        }

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return redirect("/organizations/{$organization->id}/members");
    }

    public function leave(
        Request $request,
        Organization $organization,
        RemoveOrganizationMember $removeMember
    ): Response|JsonResponse|RedirectResponse {
        try {
            $removeMember->leave($request->user(), $organization);
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                    'errors' => $exception->errors(),
                ], HttpResponse::HTTP_UNPROCESSABLE_ENTITY);
            }

            throw $exception;
        }

        if ((int) $request->session()->get('active_organization_id') === (int) $organization->id) {
            $request->session()->forget('active_organization_id');
        }

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return redirect('/dashboard');
    }
}
