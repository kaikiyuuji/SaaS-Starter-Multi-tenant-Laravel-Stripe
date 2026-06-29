<?php

use App\Services\PlanFeatureService;

it('blocks paid features when the organization subscription is canceled', function () {
    $organization = createTestOrganization([
        'name' => 'Canceled Feature Workspace',
        'slug' => 'canceled-feature-workspace',
    ]);

    createTestSubscription($organization, [
        'stripe_status' => 'canceled',
        'stripe_price' => 'price_pro_monthly',
        'ends_at' => now()->subDay(),
    ]);

    expect(PlanFeatureService::allowed($organization, 'projects:create'))->toBeFalse();
});

it('allows paid features when the organization has an active eligible subscription', function () {
    $organization = createTestOrganization([
        'name' => 'Active Feature Workspace',
        'slug' => 'active-feature-workspace',
    ]);

    createTestSubscription($organization, [
        'stripe_status' => 'active',
        'stripe_price' => 'price_pro_monthly',
        'ends_at' => null,
    ]);

    expect(PlanFeatureService::allowed($organization, 'projects:create'))->toBeTrue();
});
