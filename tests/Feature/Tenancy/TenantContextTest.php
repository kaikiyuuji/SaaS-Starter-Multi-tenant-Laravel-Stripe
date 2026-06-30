<?php

use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Support\Facades\Route;

it('resolves the tenant context from a validated active organization session', function () {
    Route::get('/tenant-context/session', fn (TenantContext $tenantContext) => response()->json([
        'organization_id' => $tenantContext->id(),
    ]))->middleware(['web', 'auth', 'tenant']);

    $user = User::factory()->create();
    $organization = createTestOrganization([
        'name' => 'Session Tenant Workspace',
        'slug' => 'session-tenant-workspace',
    ]);

    createTestMembership($user, $organization, 'member');

    $this
        ->actingAs($user)
        ->withSession(['active_organization_id' => $organization->id])
        ->get('/tenant-context/session')
        ->assertOk()
        ->assertJson([
            'organization_id' => $organization->id,
        ]);
});

it('rejects an active organization session when membership is missing', function () {
    Route::get('/tenant-context/forbidden', fn () => response('ok'))
        ->middleware(['web', 'auth', 'tenant']);

    $user = User::factory()->create();
    $organization = createTestOrganization([
        'name' => 'Allowed Tenant Workspace',
        'slug' => 'allowed-tenant-workspace',
    ]);
    $otherOrganization = createTestOrganization([
        'name' => 'Forbidden Tenant Workspace',
        'slug' => 'forbidden-tenant-workspace',
    ]);

    createTestMembership($user, $organization, 'member');

    $this
        ->actingAs($user)
        ->withSession(['active_organization_id' => $otherOrganization->id])
        ->get('/tenant-context/forbidden')
        ->assertForbidden()
        ->assertSessionMissing('active_organization_id');
});
