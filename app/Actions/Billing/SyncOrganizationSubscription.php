<?php

namespace App\Actions\Billing;

use App\Models\Organization;
use App\Services\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SyncOrganizationSubscription
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(array $stripeSubscription): void
    {
        $customerId = $stripeSubscription['customer'] ?? null;

        if (! is_string($customerId)) {
            return;
        }

        $organization = Organization::query()
            ->where('stripe_id', $customerId)
            ->first();

        if ($organization === null) {
            return;
        }

        $stripeSubscriptionId = $stripeSubscription['id'] ?? null;

        if (! is_string($stripeSubscriptionId)) {
            return;
        }

        $firstItem = $stripeSubscription['items']['data'][0] ?? [];
        $priceId = $firstItem['price']['id'] ?? null;
        $quantity = $firstItem['quantity'] ?? 1;
        $status = (string) ($stripeSubscription['status'] ?? 'incomplete');

        DB::table('subscriptions')->updateOrInsert(
            ['stripe_id' => $stripeSubscriptionId],
            [
                'organization_id' => $organization->id,
                'billable_type' => Organization::class,
                'billable_id' => $organization->id,
                'type' => (string) ($stripeSubscription['metadata']['type'] ?? 'default'),
                'stripe_status' => $status,
                'stripe_price' => is_string($priceId) ? $priceId : null,
                'quantity' => is_numeric($quantity) ? (int) $quantity : 1,
                'trial_ends_at' => $this->timestamp($stripeSubscription['trial_end'] ?? null),
                'ends_at' => $this->endsAt($stripeSubscription),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );

        $subscription = DB::table('subscriptions')
            ->where('stripe_id', $stripeSubscriptionId)
            ->first();

        $stripeItemId = $firstItem['id'] ?? null;

        if ($subscription !== null && is_string($stripeItemId) && is_string($priceId)) {
            DB::table('subscription_items')->updateOrInsert(
                ['stripe_id' => $stripeItemId],
                [
                    'subscription_id' => $subscription->id,
                    'stripe_product' => $firstItem['price']['product'] ?? null,
                    'stripe_price' => $priceId,
                    'quantity' => is_numeric($quantity) ? (int) $quantity : null,
                    'updated_at' => now(),
                    'created_at' => now(),
                ],
            );
        }

        $this->audit->log('billing.subscription_synced', $organization, null, null, [
            'stripe_subscription_id' => $stripeSubscriptionId,
            'stripe_status' => $status,
            'stripe_price' => is_string($priceId) ? $priceId : null,
        ]);
    }

    private function endsAt(array $stripeSubscription): ?Carbon
    {
        if (($stripeSubscription['status'] ?? null) === 'canceled') {
            return $this->timestamp($stripeSubscription['ended_at'] ?? null)
                ?? $this->timestamp($stripeSubscription['current_period_end'] ?? null)
                ?? now();
        }

        if (($stripeSubscription['cancel_at_period_end'] ?? false) === true) {
            return $this->timestamp($stripeSubscription['current_period_end'] ?? null);
        }

        return null;
    }

    private function timestamp(mixed $timestamp): ?Carbon
    {
        if (! is_numeric($timestamp)) {
            return null;
        }

        return Carbon::createFromTimestamp((int) $timestamp);
    }
}
