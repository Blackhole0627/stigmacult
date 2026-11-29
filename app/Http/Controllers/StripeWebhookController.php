<?php

namespace App\Http\Controllers;

use App\Services\Billing;
use App\Services\StripeGateway;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Receives Stripe events. Only signed events are trusted.
 */
class StripeWebhookController
{
    public function __invoke(Request $request, StripeGateway $stripe, Billing $billing): Response
    {
        try {
            $event = $stripe->verifyWebhook($request->getContent(), $request->header('Stripe-Signature'));
        } catch (RuntimeException $exception) {
            Log::warning('Rejected Stripe webhook: '.$exception->getMessage());

            return response('Invalid signature', 400);
        }

        $object = $event['data']['object'] ?? [];

        match ($event['type']) {
            'checkout.session.completed', 'checkout.session.async_payment_succeeded' => $billing->fulfill($object),
            'charge.refunded' => $billing->refund($object),
            'checkout.session.async_payment_failed' => Log::info('Stripe async payment failed.', ['session' => $object['id'] ?? null]),
            default => null,
        };

        return response('ok');
    }
}
