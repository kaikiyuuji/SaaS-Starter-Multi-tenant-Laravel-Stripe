<?php

namespace App\Http\Controllers\Billing;

use App\Actions\Billing\ProcessStripeWebhook;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

class StripeWebhookController extends Controller
{
    public function store(Request $request, ProcessStripeWebhook $processStripeWebhook): Response
    {
        $secret = config('cashier.webhook.secret');

        abort_unless(is_string($secret) && $secret !== '', 400);

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                $secret,
                (int) config('cashier.webhook.tolerance', 300),
            );
        } catch (UnexpectedValueException|SignatureVerificationException) {
            abort(400);
        }

        $processStripeWebhook->handle($event->toArray());

        return response('Webhook handled');
    }
}
