<?php

namespace Tests\Feature;

use App\Livewire\BillingManager;
use App\Models\Location;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\User;
use App\Notifications\PaymentReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Stripe Checkout payments buy listing periods. Renewal is a new payment
 * that starts when the running period ends.
 */
class BillingTest extends TestCase
{
    use RefreshDatabase;

    private const WEBHOOK_SECRET = 'whsec_test';

    private Profile $profile;

    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        URL::defaults(['locale' => 'pt-pt']);
        config(['services.stripe.secret' => 'sk_test_123', 'services.stripe.webhook_secret' => self::WEBHOOK_SECRET]);

        $country = Location::factory()->country('PT')->create();
        $city = Location::factory()->cityIn(Location::factory()->region($country)->create())->create();
        $this->profile = Profile::factory()->in($city)->create(['name' => 'Ana Ferraz', 'status' => 'published']);
        $this->plan = Plan::factory()->create();
    }

    /** @return array<string, mixed> */
    private function paidSession(string $id = 'cs_test_1', ?Plan $plan = null): array
    {
        $plan ??= $this->plan;

        return [
            'id' => $id,
            'object' => 'checkout.session',
            'payment_status' => 'paid',
            'amount_total' => $plan->price_cents,
            'currency' => 'eur',
            'payment_intent' => 'pi_'.$id,
            'customer_details' => ['email' => 'ana@example.com'],
            'metadata' => ['profile_id' => (string) $this->profile->id, 'plan_id' => (string) $plan->id, 'months' => (string) $plan->months],
        ];
    }

    /** @param  array<string, mixed>  $object */
    private function postWebhook(string $type, array $object, ?string $secret = null): TestResponse
    {
        $payload = json_encode(['id' => 'evt_1', 'type' => $type, 'data' => ['object' => $object]]);
        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, $secret ?? self::WEBHOOK_SECRET);

        return $this->call('POST', '/stripe/webhook', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
            'CONTENT_TYPE' => 'application/json',
        ], $payload);
    }

    public function test_a_paid_checkout_makes_the_profile_public_once(): void
    {
        Notification::fake();
        $this->assertFalse($this->profile->isPubliclyVisible());

        $this->postWebhook('checkout.session.completed', $this->paidSession())->assertOk();
        $this->postWebhook('checkout.session.completed', $this->paidSession())->assertOk();

        $subscription = $this->profile->subscriptions()->sole();
        $this->assertSame('stripe', $subscription->source);
        $this->assertSame(19000, $subscription->amount_cents);
        $this->assertSame('EUR', $subscription->currency);
        $this->assertTrue($subscription->ends_at->between(now()->addMonths(12)->subMinute(), now()->addMonths(12)->addMinute()));
        $this->assertTrue($this->profile->isPubliclyVisible());
        Notification::assertSentToTimes($this->profile->user, PaymentReceived::class, 1);
    }

    public function test_paying_early_starts_the_new_period_when_the_current_one_ends(): void
    {
        Notification::fake();
        $endsAt = now()->addDays(10)->startOfSecond();
        $this->profile->subscriptions()->create([
            'source' => 'manual', 'kind' => 'free', 'status' => 'active',
            'starts_at' => now()->subMonth(), 'ends_at' => $endsAt, 'reason' => 'Teste',
        ]);

        $this->postWebhook('checkout.session.completed', $this->paidSession())->assertOk();

        $renewal = $this->profile->subscriptions()->where('source', 'stripe')->sole();
        $this->assertTrue($renewal->starts_at->equalTo($endsAt));
        $this->assertTrue($renewal->ends_at->equalTo($endsAt->copy()->addMonthsNoOverflow(12)));
    }

    public function test_unpaid_sessions_and_bad_signatures_create_nothing(): void
    {
        $this->postWebhook('checkout.session.completed', ['payment_status' => 'unpaid'] + $this->paidSession())->assertOk();
        $this->postWebhook('checkout.session.completed', $this->paidSession('cs_test_2'), secret: 'whsec_wrong')->assertStatus(400);
        $this->post('/stripe/webhook', ['type' => 'checkout.session.completed'])->assertStatus(400);

        $this->assertSame(0, $this->profile->subscriptions()->count());
    }

    public function test_delayed_payment_methods_are_activated_when_they_succeed(): void
    {
        Notification::fake();

        $this->postWebhook('checkout.session.completed', ['payment_status' => 'unpaid'] + $this->paidSession())->assertOk();
        $this->assertSame(0, $this->profile->subscriptions()->count());

        $this->postWebhook('checkout.session.async_payment_succeeded', $this->paidSession())->assertOk();
        $this->assertSame(1, $this->profile->subscriptions()->count());
    }

    public function test_a_full_refund_takes_the_period_away(): void
    {
        Notification::fake();
        $this->postWebhook('checkout.session.completed', $this->paidSession())->assertOk();

        $this->postWebhook('charge.refunded', ['payment_intent' => 'pi_cs_test_1', 'amount' => 19000, 'amount_refunded' => 5000])->assertOk();
        $this->assertTrue($this->profile->isPubliclyVisible());

        $this->postWebhook('charge.refunded', ['payment_intent' => 'pi_cs_test_1', 'amount' => 19000, 'amount_refunded' => 19000])->assertOk();
        $this->assertSame('refunded', $this->profile->subscriptions()->sole()->status);
        $this->assertFalse($this->profile->isPubliclyVisible());
    }

    public function test_the_owner_is_sent_to_stripe_checkout(): void
    {
        Http::fake(['api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_test_9', 'url' => 'https://checkout.stripe.com/c/pay/cs_test_9'])]);

        Livewire::actingAs($this->profile->user)
            ->test(BillingManager::class, ['locale' => 'pt-pt', 'profile' => $this->profile])
            ->assertSee('Anual')
            ->call('checkout', $this->plan->id)
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_9');

        Http::assertSent(fn ($request) => $request['mode'] === 'payment'
            && $request['line_items'][0]['price_data']['unit_amount'] == 19000
            && $request['line_items'][0]['price_data']['currency'] === 'eur'
            && $request['metadata']['profile_id'] == $this->profile->id
            && str_contains($request['success_url'], '{CHECKOUT_SESSION_ID}'));
    }

    public function test_plans_of_another_country_cannot_be_bought(): void
    {
        $brazil = Plan::factory()->brazil()->create();

        Livewire::actingAs($this->profile->user)
            ->test(BillingManager::class, ['locale' => 'pt-pt', 'profile' => $this->profile])
            ->assertDontSee('490')
            ->call('checkout', $brazil->id)
            ->assertNotFound();
    }

    public function test_the_return_page_confirms_the_payment_without_waiting_for_the_webhook(): void
    {
        Notification::fake();
        Http::fake(['api.stripe.com/v1/checkout/sessions/cs_test_1' => Http::response($this->paidSession())]);

        $this->actingAs($this->profile->user)
            ->get(route('profiles.billing', $this->profile).'?session_id=cs_test_1')
            ->assertOk()
            ->assertSee('Pagamento confirmado');

        $this->assertTrue($this->profile->isPubliclyVisible());
    }

    public function test_only_the_owner_opens_the_subscription_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('profiles.billing', $this->profile))
            ->assertForbidden();
    }

    public function test_without_stripe_keys_the_page_says_payments_are_off(): void
    {
        config(['services.stripe.secret' => null]);

        Livewire::actingAs($this->profile->user)
            ->test(BillingManager::class, ['locale' => 'pt-pt', 'profile' => $this->profile])
            ->assertSee('ainda não estão ativos')
            ->call('checkout', $this->plan->id)
            ->assertHasErrors('billing');
    }
}
