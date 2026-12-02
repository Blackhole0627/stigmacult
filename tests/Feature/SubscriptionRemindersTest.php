<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Profile;
use App\Notifications\SubscriptionExpired;
use App\Notifications\SubscriptionExpiring;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Renewal is manual, so owners are reminded before and when the period ends.
 */
class SubscriptionRemindersTest extends TestCase
{
    use RefreshDatabase;

    private Profile $profile;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        $country = Location::factory()->country('PT')->create();
        $city = Location::factory()->cityIn(Location::factory()->region($country)->create())->create();
        $this->profile = Profile::factory()->in($city)->create(['status' => 'published']);
    }

    private function periodEndingIn(int $hours): void
    {
        $this->profile->subscriptions()->create([
            'source' => 'manual', 'kind' => 'free', 'status' => 'active',
            'starts_at' => now()->subMonth(), 'ends_at' => now()->addHours($hours), 'reason' => 'Teste',
        ]);
    }

    public function test_a_reminder_goes_out_a_week_before_and_only_once(): void
    {
        $this->periodEndingIn(6 * 24 + 5);

        $this->artisan('stigmacult:subscription-reminders')->assertSuccessful();
        $this->artisan('stigmacult:subscription-reminders')->assertSuccessful();

        Notification::assertSentToTimes($this->profile->user, SubscriptionExpiring::class, 1);
    }

    public function test_the_last_day_gets_its_own_reminder(): void
    {
        $this->periodEndingIn(20);
        $subscription = $this->profile->subscriptions()->sole();
        $subscription->update(['meta' => ['reminders' => ['days_7']]]);

        $this->artisan('stigmacult:subscription-reminders')->assertSuccessful();

        Notification::assertSentTo($this->profile->user, SubscriptionExpiring::class, fn ($notification) => $notification->days === 1);
    }

    public function test_the_profile_stays_public_during_the_tolerance_days_without_the_last_email(): void
    {
        $this->periodEndingIn(-5);
        Location::query()->update(['effective_open' => true, 'is_active' => true]);

        $this->artisan('stigmacult:subscription-reminders')->assertSuccessful();

        Notification::assertNothingSent();
        $this->assertTrue($this->profile->isPubliclyVisible());
        $this->assertFalse($this->profile->hasActiveSubscription());

        $this->travel(7)->days();
        $this->assertFalse($this->profile->isPubliclyVisible());
    }

    public function test_the_end_of_the_tolerance_sends_one_last_email(): void
    {
        $this->periodEndingIn(-(7 * 24 + 5));

        $this->artisan('stigmacult:subscription-reminders')->assertSuccessful();
        $this->artisan('stigmacult:subscription-reminders')->assertSuccessful();

        Notification::assertSentToTimes($this->profile->user, SubscriptionExpired::class, 1);
        Notification::assertNotSentTo($this->profile->user, SubscriptionExpiring::class);
    }

    public function test_no_reminder_when_the_next_period_is_already_paid(): void
    {
        $this->periodEndingIn(48);
        $this->profile->subscriptions()->create([
            'source' => 'stripe', 'kind' => 'paid', 'status' => 'active',
            'starts_at' => now()->addHours(48), 'ends_at' => now()->addYear(), 'stripe_id' => 'cs_test_1',
        ]);

        $this->artisan('stigmacult:subscription-reminders')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_the_reminder_email_is_written_in_the_owner_language(): void
    {
        $this->profile->user->forceFill(['locale' => 'pt_PT'])->save();
        $this->periodEndingIn(30);
        $subscription = $this->profile->subscriptions()->sole();

        $this->assertSame('pt_PT', $this->profile->user->preferredLocale());
        app()->setLocale($this->profile->user->preferredLocale());
        $mail = (new SubscriptionExpiring($subscription, 2))->toMail($this->profile->user);

        $this->assertStringContainsString("O período de {$this->profile->name} termina daqui a 2 dias", $mail->subject);
        $this->assertStringContainsString('/pt-pt/painel/perfil/'.$this->profile->id.'/assinatura', $mail->actionUrl);
    }
}
