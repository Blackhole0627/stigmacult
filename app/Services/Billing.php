<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Profile;
use App\Models\Subscription;
use App\Notifications\PaymentReceived;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Turns Stripe payments into subscription periods. A payment made while a
 * period is still running starts the day the current one ends, so paying
 * early never loses days.
 */
class Billing
{
    /**
     * Creates the period paid by a Checkout Session. Safe to call twice
     * (webhook and return page): the session id is stored and checked.
     *
     * @param  array<string, mixed>  $session
     */
    public function fulfill(array $session): ?Subscription
    {
        if (($session['payment_status'] ?? null) !== 'paid') {
            return null;
        }

        $metadata = $session['metadata'] ?? [];
        $profile = Profile::find((int) ($metadata['profile_id'] ?? 0));
        $months = (int) ($metadata['months'] ?? 0);
        if (! $profile || $months < 1) {
            Log::warning('Stripe session without a valid profile or period.', ['session' => $session['id'] ?? null]);

            return null;
        }

        $subscription = DB::transaction(function () use ($session, $profile, $metadata, $months) {
            Profile::query()->whereKey($profile->id)->lockForUpdate()->first();

            if ($existing = Subscription::query()->where('stripe_id', $session['id'])->first()) {
                return $existing;
            }

            $startsAt = $this->nextPeriodStart($profile);

            return $profile->subscriptions()->create([
                'plan_id' => Plan::query()->whereKey((int) ($metadata['plan_id'] ?? 0))->value('id'),
                'source' => 'stripe',
                'kind' => 'paid',
                'status' => 'active',
                'amount_cents' => $session['amount_total'] ?? null,
                'currency' => isset($session['currency']) ? strtoupper($session['currency']) : null,
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->addMonthsNoOverflow($months),
                'reason' => 'Pagamento online',
                'stripe_id' => $session['id'],
                'meta' => array_filter([
                    'payment_intent' => is_string($session['payment_intent'] ?? null) ? $session['payment_intent'] : null,
                    'email' => $session['customer_details']['email'] ?? $session['customer_email'] ?? null,
                ]),
            ]);
        });

        if ($subscription->wasRecentlyCreated) {
            $profile->user?->notify(new PaymentReceived($subscription));
        }

        return $subscription;
    }

    /**
     * Marks the period refunded when the whole charge is given back.
     *
     * @param  array<string, mixed>  $charge
     */
    public function refund(array $charge): ?Subscription
    {
        $paymentIntent = $charge['payment_intent'] ?? null;
        if (! is_string($paymentIntent) || ($charge['amount_refunded'] ?? 0) < ($charge['amount'] ?? PHP_INT_MAX)) {
            return null;
        }

        $subscription = Subscription::query()->where('source', 'stripe')->where('meta->payment_intent', $paymentIntent)->first();
        $subscription?->update(['status' => 'refunded']);

        return $subscription;
    }

    /** Now, or the end of the last running or queued period. */
    public function nextPeriodStart(Profile $profile): CarbonInterface
    {
        $lastEnd = $profile->subscriptions()
            ->where('status', 'active')
            ->where('ends_at', '>', now())
            ->max('ends_at');

        return $lastEnd ? now()->parse($lastEnd) : now();
    }
}
