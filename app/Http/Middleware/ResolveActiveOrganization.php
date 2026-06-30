<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Models\User;
use App\Services\PermissionService;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveActiveOrganization
{
    public function __construct(
        private TenantContext $tenantContext,
        private PermissionService $permissions,
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->tenantContext->clear();

        /** @var User|null $user */
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        $organization = $this->organizationFromRoute($request)
            ?? $this->organizationFromSession($request)
            ?? $this->organizationFromMembership($user);

        if ($organization === null) {
            return $next($request);
        }

        if ($this->permissions->membership($user, $organization) === null) {
            if ((int) $request->session()->get('active_organization_id') === (int) $organization->id) {
                $request->session()->forget('active_organization_id');
            }

            abort(Response::HTTP_FORBIDDEN);
        }

        $this->tenantContext->set($organization);
        $request->attributes->set('active_organization', $organization);
        $request->session()->put('active_organization_id', $organization->id);

        return $next($request);
    }

    private function organizationFromRoute(Request $request): ?Organization
    {
        $routeOrganization = $request->route()?->parameter('organization');

        if ($routeOrganization instanceof Organization) {
            return $routeOrganization;
        }

        if ($routeOrganization === null || ! is_numeric($routeOrganization)) {
            return null;
        }

        return Organization::query()->find((int) $routeOrganization);
    }

    private function organizationFromSession(Request $request): ?Organization
    {
        $organizationId = $request->session()->get('active_organization_id');

        if ($organizationId === null) {
            return null;
        }

        return Organization::query()->find((int) $organizationId);
    }

    private function organizationFromMembership(User $user): ?Organization
    {
        return $user->organizations()
            ->orderBy('organizations.id')
            ->first();
    }
}
