<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Thin client for the few Stripe API calls the platform needs
 * (Checkout Sessions and webhook signatures), over plain HTTP.
 */
class StripeGateway
{
    private const API = 'https://api.stripe.com/v1';

    /** Seconds a webhook signature stays valid. */
    private const TOLERANCE = 300;

    public function isConfigured(): bool
    {
        return filled(config('services.stripe.secret'));
    }

    /**
     * Opens a Stripe Checkout page that pays one period of a plan.
     *
     * @return array{id: string, url: string}
     */
    public function createCheckout(Profile $profile, Plan $plan, User $user, string $successUrl, string $cancelUrl): array
    {
        $metadata = [
            'profile_id' => (string) $profile->id,
            'plan_id' => (string) $plan->id,
            'user_id' => (string) $user->id,
            'months' => (string) $plan->months,
        ];

        $session = $this->request()->post(self::API.'/checkout/sessions', [
            'mode' => 'payment',
            'customer_email' => $user->email,
            'client_reference_id' => (string) $profile->id,
            'locale' => $this->stripeLocale(app()->getLocale()),
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($plan->currency),
                    'unit_amount' => $plan->price_cents,
                    'product_data' => [
                        'name' => 'STIGMACULT · '.$plan->label().' · '.$profile->name,
                        'description' => trans_choice('{1} Profile listed for 1 month|[2,*] Profile listed for :count months', $plan->months, ['count' => $plan->months]),
                    ],
                ],
            ]],
            'metadata' => $metadata,
            'payment_intent_data' => ['metadata' => $metadata],
        ])->throw()->json();

        return ['id' => $session['id'], 'url' => $session['url']];
    }

    /** @return array<string, mixed> */
    public function retrieveSession(string $sessionId): array
    {
        return $this->request()->get(self::API.'/checkout/sessions/'.urlencode($sessionId))->throw()->json();
    }

    /**
     * Checks the Stripe-Signature header and returns the decoded event.
     *
     * @return array<string, mixed>
     *
     * @throws RuntimeException when the signature is missing, wrong or too old
     */
    public function verifyWebhook(string $payload, ?string $header): array
    {
        $secret = (string) config('services.stripe.webhook_secret');
        if ($secret === '' || ! $header) {
            throw new RuntimeException('Missing webhook secret or signature.');
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($key === 't') {
                $timestamp = (int) $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        if (! $timestamp || abs(time() - $timestamp) > self::TOLERANCE) {
            throw new RuntimeException('Webhook timestamp outside the tolerance.');
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
        $valid = collect($signatures)->contains(fn (string $signature) => hash_equals($expected, $signature));
        if (! $valid) {
            throw new RuntimeException('Invalid webhook signature.');
        }

        $event = json_decode($payload, true);
        if (! is_array($event) || ! isset($event['type'])) {
            throw new RuntimeException('Invalid webhook payload.');
        }

        return $event;
    }

    private function request(): PendingRequest
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Stripe is not configured.');
        }

        return Http::withToken((string) config('services.stripe.secret'))
            ->asForm()
            ->acceptJson()
            ->timeout(20)
            ->retry(2, 500, throw: false);
    }

    private function stripeLocale(string $locale): string
    {
        return match ($locale) {
            'pt_BR' => 'pt-BR',
            'pt_PT' => 'pt',
            'en', 'es', 'it', 'fr' => $locale,
            default => 'auto',
        };
    }
}
