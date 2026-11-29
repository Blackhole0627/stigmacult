<?php

namespace App\Livewire;

use App\Livewire\Concerns\AuthorizesProfile;
use App\Models\Plan;
use App\Models\Profile;
use App\Services\Billing;
use App\Services\StripeGateway;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * Listing period of one profile: current status, plans of its country,
 * payment through Stripe Checkout and the history of periods.
 */
#[Layout('layouts::app')]
class BillingManager extends Component
{
    use AuthorizesProfile;

    #[Locked]
    public int $profileId;

    public ?string $flash = null;

    public function mount(string $locale, Profile $profile, StripeGateway $stripe, Billing $billing): void
    {
        $this->authorizeProfile($profile);
        if ($profile->status === 'draft') {
            $this->redirectRoute('onboarding');

            return;
        }
        $this->profileId = $profile->id;

        if (request()->filled('session_id') && $stripe->isConfigured()) {
            $this->confirmReturn($profile, (string) request('session_id'), $stripe, $billing);
        } elseif (request()->boolean('cancelado')) {
            $this->flash = __('Payment cancelled. Nothing was charged.');
        }
    }

    public function checkout(int $planId, StripeGateway $stripe): void
    {
        $this->resetErrorBag();
        $profile = $this->profile()->loadMissing('baseLocation');
        $plan = Plan::query()->forCountry($profile->baseLocation?->country_code)->findOrFail($planId);

        if (! $stripe->isConfigured()) {
            $this->addError('billing', __('Online payments are not switched on yet.'));

            return;
        }

        try {
            $session = $stripe->createCheckout(
                $profile,
                $plan,
                Auth::user(),
                successUrl: route('profiles.billing', $profile).'?session_id={CHECKOUT_SESSION_ID}',
                cancelUrl: route('profiles.billing', ['profile' => $profile, 'cancelado' => 1]),
            );
        } catch (Throwable $exception) {
            Log::error('Stripe checkout failed: '.$exception->getMessage(), ['profile' => $profile->id]);
            $this->addError('billing', __('We could not open the payment page. Please try again in a minute.'));

            return;
        }

        $this->redirect($session['url']);
    }

    /** Back from Stripe: confirm right away instead of waiting for the webhook. */
    private function confirmReturn(Profile $profile, string $sessionId, StripeGateway $stripe, Billing $billing): void
    {
        try {
            $session = $stripe->retrieveSession($sessionId);
        } catch (Throwable $exception) {
            Log::warning('Stripe session lookup failed: '.$exception->getMessage());
            $this->flash = __('Payment received. It can take a minute to show here.');

            return;
        }

        if ((int) ($session['metadata']['profile_id'] ?? 0) !== $profile->id) {
            return;
        }

        $this->flash = $billing->fulfill($session)
            ? __('Payment confirmed. Thank you!')
            : __('Your payment is being processed. We will email you once it is confirmed.');
    }

    public function render()
    {
        $profile = $this->profile()->load('baseLocation');
        $subscriptions = $profile->subscriptions()->with('plan')->orderByDesc('starts_at')->get();
        $current = $subscriptions->first(fn ($s) => $s->status === 'active' && $s->starts_at->isPast() && $s->ends_at->isFuture());
        $paidUntil = $subscriptions->where('status', 'active')->filter(fn ($s) => $s->ends_at->isFuture())->max('ends_at');

        return view('livewire.billing-manager', [
            'profile' => $profile,
            'plans' => Plan::query()->forCountry($profile->baseLocation?->country_code)->get(),
            'current' => $current,
            'paidUntil' => $paidUntil,
            'subscriptions' => $subscriptions,
            'stripeReady' => app(StripeGateway::class)->isConfigured(),
            'marketOpen' => (bool) $profile->baseLocation?->effective_open,
        ])->title(__('Subscription'));
    }
}
