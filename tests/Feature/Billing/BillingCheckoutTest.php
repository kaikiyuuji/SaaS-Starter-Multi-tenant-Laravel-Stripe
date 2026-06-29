<?php

use App\Models\User;
use Mockery\MockInterface;

it('creates a Stripe Checkout redirect for organization billing', function () {
    $owner = User::factory()->create();
    $organization = createTestOrganization([
        'name' => 'Billing Workspace',
        'slug' => 'billing-workspace',
        'stripe_id' => 'cus_test_checkout',
    ]);

    createTestMembership($owner, $organization, 'owner');

    $this->mock(App\Actions\Billing\CreateSubscriptionCheckout::class, function (MockInterface $mock) use ($organization) {
        $mock->shouldReceive('handle')
            ->once()
            ->withArgs(fn (object $checkoutOrganization, string $plan): bool => (int) $checkoutOrganization->id === (int) $organization->id
                && $plan === 'pro')
            ->andReturn('https://checkout.stripe.com/c/test_checkout_session');
    });

    $response = $this
        ->actingAs($owner)
        ->withSession(['active_organization_id' => $organization->id])
        ->post("/organizations/{$organization->id}/billing/checkout", [
            'plan' => 'pro',
        ]);

    $response->assertRedirect('https://checkout.stripe.com/c/test_checkout_session');

    $this->assertDatabaseMissing('subscriptions', [
        'billable_type' => App\Models\Organization::class,
        'billable_id' => $organization->id,
        'stripe_status' => 'active',
    ]);
});
