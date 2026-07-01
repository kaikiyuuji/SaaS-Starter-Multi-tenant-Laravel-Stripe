<?php

namespace App\Actions\Billing;

use App\Models\Organization;
use Illuminate\Validation\ValidationException;

class CreateSubscriptionCheckout
{
    public function handle(Organization $organization, string $plan): string
    {
        $price = config("billing.plans.{$plan}.price");

        if (! is_string($price) || $price === '') {
            throw ValidationException::withMessages([
                'plan' => 'This plan cannot be purchased through checkout.',
            ]);
        }

        $checkout = $organization
            ->newSubscription('default', $price)
            ->checkout([
                'success_url' => url("/organizations/{$organization->id}/billing?checkout=success"),
                'cancel_url' => url("/organizations/{$organization->id}/billing?checkout=cancelled"),
                'metadata' => [
                    'organization_id' => (string) $organization->id,
                    'plan' => $plan,
                ],
            ]);

        return $checkout->asStripeCheckoutSession()->url;
    }
}
