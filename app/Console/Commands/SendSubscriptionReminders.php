<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Notifications\SubscriptionExpired;
use App\Notifications\SubscriptionExpiring;
use Illuminate\Console\Command;

/**
 * Renewal is manual, so owners get an email 7 days and 1 day before the
 * listing period ends, and one more when it ended. Each mail goes once.
 */
class SendSubscriptionReminders extends Command
{
    protected $signature = 'stigmacult:subscription-reminders';

    protected $description = 'Email owners whose listing period is about to end or just ended';

    /** Days before the end when a reminder goes out. */
    private const REMINDER_DAYS = [7, 1];

    public function handle(): int
    {
        $sent = 0;

        $ending = Subscription::query()
            ->where('status', 'active')
            ->where('ends_at', '>', now()->subDays(Subscription::graceDays() + 3))
            ->where('ends_at', '<=', now()->addDays(max(self::REMINDER_DAYS)))
            ->with('profile.user')
            ->get();

        foreach ($ending as $subscription) {
            $profile = $subscription->profile;
            if (! $profile?->user || $profile->status !== 'published' || $this->hasLaterPeriod($subscription)) {
                continue;
            }

            $reminders = $subscription->meta['reminders'] ?? [];

            if ($subscription->ends_at->isPast()) {
                // During the tolerance days the profile is still public: the last email goes out when it leaves.
                if ($subscription->visibleUntil()->isPast() && ! in_array('expired', $reminders, true)) {
                    $profile->user->notify(new SubscriptionExpired($subscription));
                    $this->remember($subscription, 'expired');
                    $sent++;
                }

                continue;
            }

            $daysLeft = (int) max(1, ceil(now()->diffInHours($subscription->ends_at) / 24));
            $due = collect(self::REMINDER_DAYS)->filter(fn (int $days) => $daysLeft <= $days)->min();

            if ($due !== null && ! in_array('days_'.$due, $reminders, true)) {
                $profile->user->notify(new SubscriptionExpiring($subscription, $daysLeft));
                $this->remember($subscription, 'days_'.$due);
                $sent++;
            }
        }

        $this->info("Reminders sent: {$sent}");

        return self::SUCCESS;
    }

    /** A paid or granted period that continues after this one. */
    private function hasLaterPeriod(Subscription $subscription): bool
    {
        return Subscription::query()
            ->where('profile_id', $subscription->profile_id)
            ->whereKeyNot($subscription->id)
            ->where('status', 'active')
            ->where('ends_at', '>', $subscription->ends_at)
            ->where('starts_at', '<=', $subscription->ends_at->copy()->addDay())
            ->exists();
    }

    private function remember(Subscription $subscription, string $reminder): void
    {
        $meta = $subscription->meta ?? [];
        $meta['reminders'] = array_values(array_unique([...($meta['reminders'] ?? []), $reminder]));
        $subscription->forceFill(['meta' => $meta])->saveQuietly();
    }
}
