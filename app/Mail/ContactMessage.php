<?php

namespace App\Mail;

use App\Support\Countries;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * A message from the contact form, sent to the STIGMACULT inbox. Written in pt-BR for the team,
 * with the chosen subject in the email title and the sender as Reply-To.
 */
class ContactMessage extends Mailable
{
    private const TEAM_LOCALE = 'pt_BR';

    /**
     * @param  array{name: string, email: string, country: string, userType: string, subject: string, message: string, locale: string}  $data
     * @param  array{path: string, name: string, mime: ?string}|null  $attachment
     */
    public function __construct(public array $data, public ?array $attachment = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->data['email'], $this->data['name'])],
            subject: '[Contato] '.$this->subjectLabel().' · '.$this->data['name'],
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.contact',
            with: [
                'subjectLabel' => $this->subjectLabel(),
                'userTypeLabel' => __('contact_user_type.'.$this->data['userType'], [], self::TEAM_LOCALE),
                'countryName' => Countries::name($this->data['country'], self::TEAM_LOCALE),
                'siteLanguage' => config('stigmacult.locales.'.$this->data['locale'].'.name', $this->data['locale']),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if (! $this->attachment) {
            return [];
        }

        $file = Attachment::fromPath($this->attachment['path'])->as($this->attachment['name']);

        return [$this->attachment['mime'] ? $file->withMime($this->attachment['mime']) : $file];
    }

    private function subjectLabel(): string
    {
        return __('contact_subject.'.$this->data['subject'], [], self::TEAM_LOCALE);
    }
}
