<?php

namespace App\Providers;

use App\Models\Organization;
use App\Models\OrganizationInvitation;
use App\Policies\OrganizationInvitationPolicy;
use App\Policies\OrganizationPolicy;
use App\Services\PermissionService;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Cashier\Cashier;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);

        Cashier::ignoreRoutes();
        Cashier::useCustomerModel(Organization::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Organization::class, OrganizationPolicy::class);
        Gate::policy(OrganizationInvitation::class, OrganizationInvitationPolicy::class);

        foreach (PermissionService::permissions() as $permission) {
            Gate::define($permission, fn ($user, Organization $organization): bool => $user->canInOrganization($permission, $organization));
        }
    }
}
