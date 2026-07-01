<?php

namespace App\Http\Middleware;

use App\Services\PlanFeatureService;
use App\Services\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFeatureIsAllowed
{
    public function __construct(private TenantContext $tenantContext) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $organization = $this->tenantContext->organization();

        if ($organization === null) {
            abort(Response::HTTP_FORBIDDEN);
        }

        if (! PlanFeatureService::allowed($organization, $feature)) {
            abort(Response::HTTP_PAYMENT_REQUIRED);
        }

        return $next($request);
    }
}
