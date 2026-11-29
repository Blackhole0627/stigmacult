<?php

namespace App\Notifications;

use App\Models\Subscription;
use App\Support\Locales;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;

/**
 * Sent after a Stripe payment turns into a subscription period.
 */
class PaymentReceived extends Notification implements ShouldQueue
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
        $subscription = $this->subscription->loadMissing('profile');
        $amount = $subscription->amount_cents !== null
            ? Number::currency($subscription->amount_cents / 100, $subscription->currency ?? 'EUR', str_replace('_', '-', app()->getLocale()))
            : null;

        return (new MailMessage)
            ->subject(__('Payment received · :name', ['name' => $subscription->profile->name]))
            ->greeting(__('Hi :name,', ['name' => $notifiable->name]))
            ->line($amount ? __('We received your payment of :amount.', ['amount' => $amount]) : __('We received your payment.'))
            ->line(__('The profile :name is listed until :date.', [
                'name' => $subscription->profile->name,
                'date' => $subscription->ends_at->format('d/m/Y'),
            ]))
            ->action(__('Open my panel'), route('profiles.billing', ['locale' => Locales::url(), 'profile' => $subscription->profile_id]))
            ->line(__('Renewal is never automatic. We will remind you before the period ends.'));
    }
}
