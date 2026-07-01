<?php

namespace App\Actions\Billing;

use Illuminate\Support\Facades\DB;

class ProcessStripeWebhook
{
    public function __construct(private SyncOrganizationSubscription $syncSubscription) {}

    public function handle(array $event): void
    {
        $eventId = $event['id'] ?? null;
        $eventType = $event['type'] ?? null;

        if (! is_string($eventId) || ! is_string($eventType)) {
            return;
        }

        if (DB::table('stripe_webhook_events')->where('stripe_event_id', $eventId)->exists()) {
            return;
        }

        DB::transaction(function () use ($event, $eventId, $eventType): void {
            DB::table('stripe_webhook_events')->insert([
                'stripe_event_id' => $eventId,
                'type' => $eventType,
                'payload' => json_encode($event, JSON_THROW_ON_ERROR),
                'processed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (in_array($eventType, [
                'customer.subscription.created',
                'customer.subscription.updated',
                'customer.subscription.deleted',
            ], true)) {
                $subscription = $event['data']['object'] ?? null;

                if (is_array($subscription)) {
                    $this->syncSubscription->handle($subscription);
                }
            }
        });
    }
}
