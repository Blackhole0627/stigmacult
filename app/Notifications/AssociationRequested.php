<?php

namespace App\Notifications;

use App\Models\Association;
use App\Support\Locales;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the other side that a studio link waits for their confirmation.
 */
class AssociationRequested extends Notification implements ShouldQueue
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
        $to = $this->association->recipient();

        return (new MailMessage)
            ->subject(__(':name wants to link with your profile', ['name' => $from->name]))
            ->greeting(__('Hi :name,', ['name' => $notifiable->name]))
            ->line($from->isStudio()
                ? __(':studio says that :name works at the studio.', ['studio' => $from->name, 'name' => $to->name])
                : __(':name says they work at :studio.', ['name' => $from->name, 'studio' => $to->name]))
            ->line(__('Once you confirm, the link shows on both profiles.'))
            ->action(__('Answer the request'), route('profiles.links', ['locale' => Locales::url(), 'profile' => $to->id]));
    }
}
