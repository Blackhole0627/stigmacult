<?php

namespace App\Livewire;

use App\Mail\ContactMessage;
use App\Models\Setting;
use App\Support\Countries;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;

/**
 * Contact form. The chosen subject goes into the email title so the team can sort messages.
 */
#[Layout('layouts::app')]
class Contact extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $email = '';

    public string $country = '';

    public string $userType = '';

    public string $subject = '';

    public string $message = '';

    /** @var TemporaryUploadedFile|null */
    public $attachment = null;

    /** Honeypot: hidden from people, bots fill it. */
    public string $website = '';

    /** Reports of illegal content must carry a good-faith statement (Terms, clause 7). */
    public bool $goodFaith = false;

    public bool $sent = false;

    public function mount(): void
    {
        $this->email = (string) auth()->user()?->email;
        $this->name = (string) auth()->user()?->name;
        $this->country = (string) array_search(app()->getLocale(), config('stigmacult.country_locale'), true);

        // Links like /pt-pt/contato?assunto=report open with the subject chosen.
        $subject = (string) request()->query('assunto', '');
        if (in_array($subject, config('stigmacult.contact.subjects'), true)) {
            $this->subject = $subject;
        }
    }

    public function send(): void
    {
        $config = config('stigmacult.contact');

        $data = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'country' => ['required', Rule::in(array_keys(Countries::options()))],
            'userType' => ['required', Rule::in($config['user_types'])],
            'subject' => ['required', Rule::in($config['subjects'])],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'goodFaith' => ['accepted_if:subject,report'],
            'attachment' => ['nullable', 'file', 'mimes:'.implode(',', $config['attachment_mimes']), 'max:'.$config['attachment_max_kb']],
        ], attributes: [
            'name' => __('Full name'),
            'email' => __('Email'),
            'country' => __('Country'),
            'userType' => __('I am'),
            'subject' => __('Subject'),
            'message' => __('Message'),
            'attachment' => __('Attachment'),
        ], messages: [
            'goodFaith.accepted_if' => __('Confirm the good-faith statement to send a report.'),
        ]);

        if ($this->website !== '') {
            $this->sent = true;

            return;
        }

        $limiterKey = 'contact:'.request()->ip();
        if (RateLimiter::tooManyAttempts($limiterKey, $config['max_per_hour'])) {
            $this->addError('message', __('Too many messages. Please try again later.'));

            return;
        }

        $attachment = $this->attachment ? [
            'path' => $this->attachment->getRealPath(),
            'name' => $this->attachment->getClientOriginalName(),
            'mime' => $this->attachment->getMimeType(),
        ] : null;

        try {
            Mail::to(Setting::get('contact_email') ?: $config['default_to'])
                ->send(new ContactMessage([...$data, 'locale' => app()->getLocale()], $attachment));
        } catch (Throwable $e) {
            Log::error('Contact form email failed', ['error' => $e->getMessage()]);
            $this->addError('message', __('The message could not be sent. Please try again in a few minutes.'));

            return;
        }

        RateLimiter::hit($limiterKey, 3600);
        $this->reset('name', 'email', 'userType', 'subject', 'message', 'attachment', 'goodFaith');
        $this->sent = true;
    }

    public function render(): View
    {
        return view('livewire.contact', [
            'countries' => Countries::options(),
            'userTypes' => config('stigmacult.contact.user_types'),
            'subjects' => config('stigmacult.contact.subjects'),
            'acceptedFiles' => '.'.implode(',.', config('stigmacult.contact.attachment_mimes')),
        ])->layoutData([
            'seo' => Seo::make(
                title: __('Contact'),
                description: __('Questions, suggestions, partnerships or reports: send a message to the STIGMACULT team.'),
            )->alternatesFor(fn (string $url) => url('/'.$url.'/contato')),
        ]);
    }
}
