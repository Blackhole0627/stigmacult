<?php

namespace App\Notifications;

use App\Models\Subscription;
use App\Support\Locales;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Reminder a few days before the listing period ends (renewal is manual).
 */
class SubscriptionExpiring extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Subscription $subscription, public int $days) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $profile = $this->subscription->profile;

        return (new MailMessage)
            ->subject(trans_choice('{1} :name leaves the directory tomorrow|[2,*] :name leaves the directory in :count days', $this->days, [
                'name' => $profile->name,
                'count' => $this->days,
            ]))
            ->greeting(__('Hi :name,', ['name' => $notifiable->name]))
            ->line(__('The listing period of :name ends on :date.', [
                'name' => $profile->name,
                'date' => $this->subscription->ends_at->format('d/m/Y'),
            ]))
            ->line(__('After that the profile stops showing in the search and its page goes offline. Your portfolio and data stay saved.'))
            ->action(__('Renew now'), route('profiles.billing', ['locale' => Locales::url(), 'profile' => $profile->id]))
            ->line(__('Paying early does not lose days. The new period starts when the current one ends.'));
    }
}
