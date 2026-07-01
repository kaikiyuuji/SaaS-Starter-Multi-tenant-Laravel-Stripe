<?php

namespace App\Services;

use App\Models\Organization;
use Illuminate\Support\Facades\DB;

class PlanFeatureService
{
    public static function allowed(Organization $organization, string $feature): bool
    {
        $eligiblePrices = collect(config('billing.plans', []))
            ->filter(fn (array $plan): bool => in_array($feature, $plan['features'] ?? [], true))
            ->pluck('price')
            ->filter()
            ->values()
            ->all();

        if ($eligiblePrices === []) {
            return false;
        }

        return DB::table('subscriptions')
            ->where(function ($query) use ($organization): void {
                $query
                    ->where(function ($query) use ($organization): void {
                        $query
                            ->where('billable_type', Organization::class)
                            ->where('billable_id', $organization->id);
                    })
                    ->orWhere('organization_id', $organization->id);
            })
            ->whereIn('stripe_status', ['active', 'trialing'])
            ->whereIn('stripe_price', $eligiblePrices)
            ->where(function ($query): void {
                $query
                    ->whereNull('ends_at')
                    ->orWhere('ends_at', '>', now());
            })
            ->exists();
    }
}
