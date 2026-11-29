<?php

namespace App\Notifications;

use App\Models\Subscription;
use App\Support\Locales;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent once when a listing period ends without a new one after it.
 */
class SubscriptionExpired extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Subscription $subscription) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $profile = $this->subscription->profile;

        return (new MailMessage)
            ->subject(__(':name is no longer in the directory', ['name' => $profile->name]))
            ->greeting(__('Hi :name,', ['name' => $notifiable->name]))
            ->line(__('The listing period of :name ended, so the profile is not public anymore.', ['name' => $profile->name]))
            ->line(__('Nothing was deleted. Renew and the profile is back in the search right away.'))
            ->action(__('Renew now'), route('profiles.billing', ['locale' => Locales::url(), 'profile' => $profile->id]));
    }
}
