<?php

namespace App\Notifications;

use App\Models\Association;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells whoever sent the request that the link was confirmed.
 */
class AssociationAccepted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Association $association) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $from = $this->association->requestedBy;
        $other = $this->association->recipient();

        return (new MailMessage)
            ->subject(__(':name confirmed the link', ['name' => $other->name]))
            ->greeting(__('Hi :name,', ['name' => $notifiable->name]))
            ->line(__(':name confirmed the link with :profile. It now shows on both profiles.', ['name' => $other->name, 'profile' => $from->name]))
            ->action(__('View profile'), $from->publicUrl(app()->getLocale()));
    }
}
