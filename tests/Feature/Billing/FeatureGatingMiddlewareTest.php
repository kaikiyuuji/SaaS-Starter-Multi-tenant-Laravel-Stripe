<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

it('allows a protected feature when the active organization has an eligible subscription', function () {
    Route::get('/feature-gate/allowed', fn () => response('ok'))
        ->middleware(['web', 'auth', 'tenant', 'feature:projects:create']);

    $user = User::factory()->create();
    $organization = createTestOrganization([
        'name' => 'Allowed Feature Middleware Workspace',
        'slug' => 'allowed-feature-middleware-workspace',
    ]);

    createTestMembership($user, $organization, 'member');
    createTestSubscription($organization, [
        'stripe_status' => 'active',
        'stripe_price' => 'price_pro_monthly',
        'ends_at' => null,
    ]);

    $this
        ->actingAs($user)
        ->withSession(['active_organization_id' => $organization->id])
        ->get('/feature-gate/allowed')
        ->assertOk();
});

it('blocks a protected feature when the active organization is not eligible', function () {
    Route::get('/feature-gate/blocked', fn () => response('ok'))
        ->middleware(['web', 'auth', 'tenant', 'feature:projects:create']);

    $user = User::factory()->create();
    $organization = createTestOrganization([
        'name' => 'Blocked Feature Middleware Workspace',
        'slug' => 'blocked-feature-middleware-workspace',
    ]);

    createTestMembership($user, $organization, 'member');
    createTestSubscription($organization, [
        'stripe_status' => 'canceled',
        'stripe_price' => 'price_pro_monthly',
        'ends_at' => now()->subDay(),
    ]);

    $this
        ->actingAs($user)
        ->withSession(['active_organization_id' => $organization->id])
        ->get('/feature-gate/blocked')
        ->assertStatus(402);
});
