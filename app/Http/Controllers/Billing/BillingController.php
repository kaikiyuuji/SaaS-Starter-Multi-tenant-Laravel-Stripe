<?php

namespace App\Http\Controllers\Billing;

use App\Actions\Billing\CreateSubscriptionCheckout;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class BillingController extends Controller
{
    public function checkout(
        Request $request,
        Organization $organization,
        CreateSubscriptionCheckout $createSubscriptionCheckout,
        AuditLogger $audit,
    ): RedirectResponse {
        Gate::authorize('billing:manage', $organization);

        $purchasablePlans = collect(config('billing.plans', []))
            ->filter(fn (array $plan): bool => filled($plan['price'] ?? null))
            ->keys()
            ->all();

        $validated = $request->validate([
            'plan' => ['required', 'string', Rule::in($purchasablePlans)],
        ]);

        $checkoutUrl = $createSubscriptionCheckout->handle($organization, $validated['plan']);

        $audit->log('billing.checkout_created', $organization, $request->user(), null, [
            'plan' => $validated['plan'],
        ], $request);

        return redirect()->away($checkoutUrl);
    }
}
