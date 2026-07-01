<?php

use App\Actions\Billing\CreateSubscriptionCheckout;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Mockery\MockInterface;

it('writes an audit log when an invitation is created', function () {
    $owner = User::factory()->create();
    $organization = createTestOrganization([
        'name' => 'Invitation Audit Workspace',
        'slug' => 'invitation-audit-workspace',
    ]);

    createTestMembership($owner, $organization, 'owner');

    $this
        ->actingAs($owner)
        ->withSession(['active_organization_id' => $organization->id])
        ->post("/organizations/{$organization->id}/invitations", [
            'email' => 'audit.invitee@example.com',
            'role' => 'member',
        ])
        ->assertRedirect("/organizations/{$organization->id}/members");

    $this->assertDatabaseHas('audit_logs', [
        'organization_id' => $organization->id,
        'user_id' => $owner->id,
        'action' => 'invitations.created',
    ]);
});

it('writes an audit log when a member role changes', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $organization = createTestOrganization([
        'name' => 'Role Audit Workspace',
        'slug' => 'role-audit-workspace',
    ]);

    createTestMembership($owner, $organization, 'owner');
    createTestMembership($member, $organization, 'member');

    $this
        ->actingAs($owner)
        ->withSession(['active_organization_id' => $organization->id])
        ->patchJson("/organizations/{$organization->id}/members/{$member->id}", [
            'role' => 'viewer',
        ])
        ->assertOk();

    $auditLog = DB::table('audit_logs')
        ->where('organization_id', $organization->id)
        ->where('user_id', $owner->id)
        ->where('action', 'members.role_updated')
        ->first();

    expect($auditLog)->not->toBeNull();
    expect(json_decode($auditLog->metadata, true))->toMatchArray([
        'member_user_id' => $member->id,
        'old_role' => 'member',
        'new_role' => 'viewer',
    ]);
});

it('writes an audit log when checkout is created', function () {
    $owner = User::factory()->create();
    $organization = createTestOrganization([
        'name' => 'Checkout Audit Workspace',
        'slug' => 'checkout-audit-workspace',
        'stripe_id' => 'cus_checkout_audit',
    ]);

    createTestMembership($owner, $organization, 'owner');

    $this->mock(CreateSubscriptionCheckout::class, function (MockInterface $mock) use ($organization) {
        $mock->shouldReceive('handle')
            ->once()
            ->withArgs(fn (Organization $checkoutOrganization, string $plan): bool => (int) $checkoutOrganization->id === (int) $organization->id
                && $plan === 'pro')
            ->andReturn('https://checkout.stripe.com/c/audit_session');
    });

    $this
        ->actingAs($owner)
        ->withSession(['active_organization_id' => $organization->id])
        ->post("/organizations/{$organization->id}/billing/checkout", [
            'plan' => 'pro',
        ])
        ->assertRedirect('https://checkout.stripe.com/c/audit_session');

    $this->assertDatabaseHas('audit_logs', [
        'organization_id' => $organization->id,
        'user_id' => $owner->id,
        'action' => 'billing.checkout_created',
    ]);
});

it('writes an audit log when a Stripe webhook syncs a subscription', function () {
    $organization = createTestOrganization([
        'name' => 'Webhook Audit Workspace',
        'slug' => 'webhook-audit-workspace',
        'stripe_id' => 'cus_webhook_audit',
    ]);

    config(['cashier.webhook.secret' => 'whsec_test']);

    [$body, $server] = stripeWebhookContent(auditStripeSubscriptionUpdatedEvent(
        eventId: 'evt_subscription_audit',
        customerId: 'cus_webhook_audit',
        subscriptionId: 'sub_webhook_audit',
        status: 'active',
        priceId: 'price_pro_monthly',
    ));

    $this->call('POST', '/stripe/webhook', [], [], [], $server, $body)
        ->assertOk();

    $this->assertDatabaseHas('audit_logs', [
        'organization_id' => $organization->id,
        'user_id' => null,
        'action' => 'billing.subscription_synced',
    ]);
});

function auditStripeSubscriptionUpdatedEvent(
    string $eventId,
    string $customerId,
    string $subscriptionId,
    string $status,
    string $priceId,
): array {
    return [
        'id' => $eventId,
        'object' => 'event',
        'type' => 'customer.subscription.updated',
        'data' => [
            'object' => [
                'id' => $subscriptionId,
                'object' => 'subscription',
                'customer' => $customerId,
                'status' => $status,
                'items' => [
                    'data' => [
                        [
                            'id' => 'si_audit_subscription_item',
                            'price' => [
                                'id' => $priceId,
                            ],
                        ],
                    ],
                ],
                'current_period_end' => now()->addMonth()->timestamp,
                'cancel_at_period_end' => false,
            ],
        ],
    ];
}
