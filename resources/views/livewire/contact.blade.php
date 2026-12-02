<div class="container-page max-w-2xl py-10 sm:py-14">
    <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-xs text-iron">
        <a href="{{ route('home') }}" class="hover:text-white">{{ __('Home') }}</a>
        <span>/</span>
        <span>{{ __('Contact') }}</span>
    </nav>
    <h1 class="display mt-4 text-2xl leading-tight font-semibold sm:text-4xl">{{ __('Contact') }}</h1>
    <p class="mt-3 text-sm text-steel/80">{{ __('Send your message and the STIGMACULT team will answer by email.') }}</p>

    @if ($sent)
        <div class="card mt-8 flex flex-col items-center px-6 py-12 text-center" role="status">
            <x-symbol class="h-10 w-auto text-teal" />
            <p class="mt-5 text-lg text-white">{{ __('Message sent. Thank you!') }}</p>
            <p class="mt-2 max-w-md text-sm text-iron">{{ __('We will answer at the email you gave us as soon as possible.') }}</p>
            <button type="button" wire:click="$set('sent', false)" class="btn-ghost mt-6">{{ __('Send another message') }}</button>
        </div>
    @else
        <form wire:submit="send" class="card mt-8 space-y-5 p-5 sm:p-7" novalidate>
            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label" for="contact-name">{{ __('Full name') }} *</label>
                    <input id="contact-name" type="text" wire:model="name" class="input" autocomplete="name" maxlength="120" required>
                    @error('name') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label" for="contact-email">{{ __('Email') }} *</label>
                    <input id="contact-email" type="email" wire:model="email" class="input" autocomplete="email" maxlength="190" required>
                    @error('email') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label" for="contact-country">{{ __('Country') }} *</label>
                    <select id="contact-country" wire:model="country" class="input" autocomplete="country" required>
                        <option value="">{{ __('Choose') }}</option>
                        @foreach ($countries as $code => $countryName)
                            <option value="{{ $code }}">{{ $countryName }}</option>
                        @endforeach
                    </select>
                    @error('country') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label" for="contact-type">{{ __('I am') }} *</label>
                    <select id="contact-type" wire:model="userType" class="input" required>
                        <option value="">{{ __('Choose') }}</option>
                        @foreach ($userTypes as $key)
                            <option value="{{ $key }}">{{ __('contact_user_type.'.$key) }}</option>
                        @endforeach
                    </select>
                    @error('userType') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label" for="contact-subject">{{ __('Subject') }} *</label>
                    <select id="contact-subject" wire:model.live="subject" class="input" required>
                        <option value="">{{ __('Choose') }}</option>
                        @foreach ($subjects as $key)
                            <option value="{{ $key }}">{{ __('contact_subject.'.$key) }}</option>
                        @endforeach
                    </select>
                    @error('subject') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="label" for="contact-message">{{ __('Message') }} *</label>
                    <textarea id="contact-message" wire:model="message" rows="6" class="input" maxlength="5000" required></textarea>
                    @error('message') <p class="error">{{ $message }}</p> @enderror
                </div>

                @if ($subject === 'report')
                    <div class="sm:col-span-2">
                        <p class="text-sm text-iron">{{ __('Tell us the address (link) of the content, why you think it is illegal, and your name and email.') }}</p>
                        <label class="mt-3 flex items-start gap-3 text-sm">
                            <input type="checkbox" wire:model="goodFaith" class="mt-0.5 size-5 shrink-0 accent-teal">
                            <span>{{ __('I declare in good faith that the information in this report is accurate and complete.') }}</span>
                        </label>
                        @error('goodFaith') <p class="error">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div class="sm:col-span-2">
                    <label class="label" for="contact-attachment">{{ __('Attachment') }} <span class="font-normal text-iron">({{ __('optional') }})</span></label>
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="btn-ghost cursor-pointer !py-2 focus-within:ring-2 focus-within:ring-teal/50">
                            {{ __('Choose file') }}
                            <input id="contact-attachment" type="file" wire:model="attachment" accept="{{ $acceptedFiles }}" class="sr-only">
                        </label>
                        @if ($attachment && ! $errors->has('attachment'))
                            <span class="min-w-0 truncate text-sm text-white">{{ $attachment->getClientOriginalName() }}</span>
                            <button type="button" wire:click="$set('attachment', null)" class="text-iron hover:text-white" aria-label="{{ __('Remove') }}">✕</button>
                        @else
                            <span class="text-sm text-iron">{{ __('No file chosen') }}</span>
                        @endif
                    </div>
                    <p class="mt-1.5 text-xs text-iron">{{ __('Image, PDF or document up to :size MB.', ['size' => intdiv(config('stigmacult.contact.attachment_max_kb'), 1024)]) }}</p>
                    <p wire:loading wire:target="attachment" class="mt-1.5 text-xs text-teal">{{ __('Uploading...') }}</p>
                    @error('attachment') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Honeypot --}}
            <div class="hidden" aria-hidden="true">
                <label for="contact-website">Website</label>
                <input id="contact-website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="flex justify-end pt-1">
                <button type="submit" class="btn-primary w-full sm:w-auto" wire:loading.attr="disabled" wire:target="send,attachment">
                    <span wire:loading.remove wire:target="send">{{ __('Send message') }}</span>
                    <span wire:loading wire:target="send">{{ __('Sending...') }}</span>
                </button>
            </div>
        </form>
    @endif
</div>
