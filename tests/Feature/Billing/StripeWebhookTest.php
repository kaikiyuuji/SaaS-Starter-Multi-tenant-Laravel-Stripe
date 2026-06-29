<?php

use Illuminate\Support\Facades\DB;

beforeEach(function () {
    config(['cashier.webhook.secret' => 'whsec_test']);
});

it('updates an organization subscription from a signed Stripe webhook', function () {
    $organization = createTestOrganization([
        'name' => 'Webhook Workspace',
        'slug' => 'webhook-workspace',
        'stripe_id' => 'cus_webhook_123',
    ]);

    [$body, $server] = stripeWebhookContent(stripeSubscriptionUpdatedEvent(
        eventId: 'evt_subscription_updated',
        customerId: 'cus_webhook_123',
        subscriptionId: 'sub_webhook_123',
        status: 'active',
        priceId: 'price_pro_monthly',
    ));

    $response = $this->call('POST', '/stripe/webhook', [], [], [], $server, $body);

    $response->assertOk();

    $this->assertDatabaseHas('stripe_webhook_events', [
        'stripe_event_id' => 'evt_subscription_updated',
        'type' => 'customer.subscription.updated',
    ]);

    $this->assertDatabaseHas('subscriptions', [
        'billable_type' => App\Models\Organization::class,
        'billable_id' => $organization->id,
        'stripe_id' => 'sub_webhook_123',
        'stripe_status' => 'active',
        'stripe_price' => 'price_pro_monthly',
    ]);
});

it('processes duplicate Stripe webhook events idempotently', function () {
    $organization = createTestOrganization([
        'name' => 'Idempotent Webhook Workspace',
        'slug' => 'idempotent-webhook-workspace',
        'stripe_id' => 'cus_idempotent_123',
    ]);

    $payload = stripeSubscriptionUpdatedEvent(
        eventId: 'evt_duplicate_subscription_updated',
        customerId: 'cus_idempotent_123',
        subscriptionId: 'sub_idempotent_123',
        status: 'active',
        priceId: 'price_business_monthly',
    );

    [$firstBody, $firstServer] = stripeWebhookContent($payload);
    [$secondBody, $secondServer] = stripeWebhookContent($payload);

    $this->call('POST', '/stripe/webhook', [], [], [], $firstServer, $firstBody)
        ->assertOk();
    $this->call('POST', '/stripe/webhook', [], [], [], $secondServer, $secondBody)
        ->assertOk();

    expect(DB::table('stripe_webhook_events')
        ->where('stripe_event_id', 'evt_duplicate_subscription_updated')
        ->count())->toBe(1);

    expect(DB::table('subscriptions')
        ->where('billable_type', App\Models\Organization::class)
        ->where('billable_id', $organization->id)
        ->where('stripe_id', 'sub_idempotent_123')
        ->count())->toBe(1);
});

function stripeSubscriptionUpdatedEvent(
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
