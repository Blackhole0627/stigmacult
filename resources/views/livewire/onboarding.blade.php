<div class="container-page max-w-2xl py-10 sm:py-14">
    {{-- Progress --}}
    <div class="mb-8">
        <p class="text-xs uppercase tracking-[0.3em] text-teal">{{ __('Step :n of :total', ['n' => $step, 'total' => 4]) }}</p>
        <div class="mt-3 grid grid-cols-4 gap-2">
            @for ($i = 1; $i <= 4; $i++)
                <div @class(['h-1 rounded-full', 'bg-teal' => $i <= $step, 'bg-line' => $i > $step])></div>
            @endfor
        </div>
    </div>

    {{-- STEP 1: account and profile type --}}
    @if ($step === 1)
        <form wire:submit="saveAccount" class="space-y-6">
            <div>
                <h1 class="display text-xl">{{ __('Create your profile') }}</h1>
                <p class="mt-2 text-sm text-steel/80">{{ __('It takes about two minutes. You can complete the details later.') }}</p>
            </div>

            <fieldset>
                <legend class="label">{{ __('I am') }}</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach (\App\Livewire\Onboarding::typeOptions() as $t)
                        <label class="cursor-pointer">
                            <input type="radio" wire:model.live="type" value="{{ $t }}" class="peer sr-only">
                            <span class="card flex h-full flex-col gap-1 p-4 transition peer-checked:border-teal peer-checked:bg-teal-soft peer-focus-visible:ring-2 peer-focus-visible:ring-teal/50 hover:border-iron">
                                <span class="font-semibold text-white">{{ __('profile_type.'.$t) }}</span>
                                <span class="text-xs text-iron">{{ __('profile_type_hint.'.$t) }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('type') <p class="error">{{ $message }}</p> @enderror
            </fieldset>

            <div>
                <label for="name" class="label">{{ $type === 'studio' ? __('Studio name') : __('Artistic or professional name') }}</label>
                <input id="name" type="text" wire:model="name" class="input" maxlength="120" autocomplete="nickname">
                @error('name') <p class="error">{{ $message }}</p> @enderror
            </div>

            @guest
                <div>
                    <label for="email" class="label">{{ __('Email') }}</label>
                    <input id="email" type="email" wire:model="email" class="input" autocomplete="email" inputmode="email">
                    @error('email') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="label">{{ __('Password') }}</label>
                        <input id="password" type="password" wire:model="password" class="input" autocomplete="new-password">
                        @error('password') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="label">{{ __('Confirm password') }}</label>
                        <input id="password_confirmation" type="password" wire:model="password_confirmation" class="input" autocomplete="new-password">
                    </div>
                </div>
                @php
                    $legalLink = function (string $key, string $label): string {
                        $page = \App\Models\LegalPage::publishedByKey($key);

                        return $page ? '<a href="'.e($page->url()).'" target="_blank" class="link">'.e($label).'</a>' : e($label);
                    };
                @endphp
                <div>
                    <label class="flex items-start gap-3 text-sm">
                        <input type="checkbox" wire:model="acceptTerms" class="mt-0.5 size-5 shrink-0 accent-teal">
                        <span>{!! __('I declare that I have read and accept the :membership, the :terms and the :authorship of STIGMACULT.', [
                            'membership' => $legalLink('membership', __('Professional Membership Agreement')),
                            'terms' => $legalLink('terms', __('Terms and Conditions of Use')),
                            'authorship' => $legalLink('authorship', __('Authorship and Responsibility Statement')),
                        ]) !!}</span>
                    </label>
                    @error('acceptTerms') <p class="error">{{ $message }}</p> @enderror
                    <p class="mt-2 pl-8 text-xs text-iron">{!! __('Learn how we handle your data in the :privacy.', ['privacy' => $legalLink('privacy', __('Privacy Policy'))]) !!}</p>
                </div>
            @endguest

            <div class="flex flex-col-reverse items-center gap-4 pt-2 sm:flex-row sm:justify-between">
                @guest
                    <a href="{{ route('login') }}" class="text-sm link">{{ __('I already have an account') }}</a>
                @else <span></span> @endguest
                <button type="submit" class="btn-primary w-full sm:w-auto" wire:loading.attr="disabled">{{ __('Continue') }}</button>
            </div>
        </form>
    @endif

    {{-- STEP 2: base city and service cities --}}
    @if ($step === 2)
        <form wire:submit="saveCities" class="space-y-7">
            <div>
                <h1 class="display text-xl">{{ __('Where do you work?') }}</h1>
                <p class="mt-2 text-sm text-steel/80">{{ __('Your base city is where clients find you first.') }}</p>
            </div>

            <div>
                <label class="label">{{ __('Base city') }}</label>
                @if ($baseLocationId)
                    <div class="chip chip-on w-full justify-between py-3 text-base">
                        <span>{{ $locationLabels[$baseLocationId] ?? '' }}</span>
                        <button type="button" wire:click="$set('baseLocationId', null)" class="text-xs text-iron hover:text-white">{{ __('Change') }}</button>
                    </div>
                @else
                    <x-city-search action="setBaseLocation" />
                @endif
                @error('baseLocationId') <p class="error">{{ $message }}</p> @enderror
            </div>

            @if ($this->maxServiceCities() > 0)
                <div>
                    <label class="label">{{ __('Other cities where you work') }} <span class="text-iron">({{ __('optional, up to :n', ['n' => $this->maxServiceCities()]) }})</span></label>
                    <div class="mb-3 flex flex-wrap gap-2">
                        @foreach ($serviceLocationIds as $id)
                            <span class="chip chip-on">
                                {{ $locationLabels[$id] ?? '' }}
                                <button type="button" wire:click="removeServiceLocation('{{ $id }}')" class="-mr-1 ml-1 text-iron hover:text-white" aria-label="{{ __('Remove') }}">✕</button>
                            </span>
                        @endforeach
                    </div>
                    @if (count($serviceLocationIds) < $this->maxServiceCities())
                        <x-city-search action="addServiceLocation" :placeholder="__('Add a city')" />
                    @endif
                    @error('serviceLocationIds') <p class="error">{{ $message }}</p> @enderror
                </div>
            @endif

            <div class="flex items-center justify-end pt-2">
                <button type="submit" class="btn-primary w-full sm:w-auto" wire:loading.attr="disabled">{{ __('Continue') }}</button>
            </div>
        </form>
    @endif

    {{-- STEP 3: main styles / piercings / studio services --}}
    @if ($step === 3 && $mains->isNotEmpty())
        <form wire:submit="saveMain" class="space-y-6">
            <div>
                <h1 class="display text-xl">{{ __('signup_step3_title.'.$type) }}</h1>
                <p class="mt-2 text-sm text-steel/80">{{ __('signup_step3_hint.'.$type) }}</p>
            </div>

            @foreach ($mains as $main)
                <div wire:key="main-{{ $main['key'] }}" class="space-y-3">
                    @if ($main['title'])
                        <h2 class="display pt-2 text-sm text-teal">{{ $main['title'] }}</h2>
                    @endif
                    <x-term-tree :nodes="$main['tree']" model="selections.{{ $main['key'] }}" :unit="match ($main['dimension']->key) { 'styles' => __(':n substyles'), 'procedures' => __(':n piercing types'), default => null }" />
                    @error('selections.'.$main['key']) <p class="error">{{ $message }}</p> @enderror
                </div>
            @endforeach

            <div class="flex items-center justify-between pt-2">
                <button type="button" wire:click="back" class="text-sm text-iron hover:text-white">← {{ __('Back') }}</button>
                <button type="submit" class="btn-primary" wire:loading.attr="disabled">{{ __('Continue') }}</button>
            </div>
        </form>
    @endif

    {{-- STEP 4: photo, short bio, contact --}}
    @if ($step === 4)
        <form wire:submit="finish" class="space-y-6">
            <div>
                <h1 class="display text-xl">{{ __('Last step') }}</h1>
                <p class="mt-2 text-sm text-steel/80">{{ __('A good photo and a way to contact you. That is all clients need to start.') }}</p>
            </div>

            <div class="flex items-center gap-5">
                <div class="size-24 shrink-0 overflow-hidden rounded-2xl border border-line bg-abyss">
                    @if ($avatar && method_exists($avatar, 'isPreviewable') && $avatar->isPreviewable())
                        <img src="{{ $avatar->temporaryUrl() }}" class="size-full object-cover" alt="">
                    @else
                        <div class="flex size-full items-center justify-center text-iron">
                            <svg class="size-8" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M4 16l4-4 3 3 5-5 4 4M4 6h16v12H4z"/></svg>
                        </div>
                    @endif
                </div>
                <div class="min-w-0">
                    <label class="btn-ghost cursor-pointer !py-2">
                        {{ $type === 'studio' ? __('Studio logo or photo') : __('Profile photo') }}
                        <input type="file" wire:model="avatar" accept="image/jpeg,image/png,image/webp" class="sr-only">
                    </label>
                    <div wire:loading wire:target="avatar" class="mt-2 text-xs text-iron">{{ __('Uploading...') }}</div>
                    @error('avatar') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="headline" class="label">{{ __('Short sentence about your work') }} <span class="text-iron">({{ __('optional') }})</span></label>
                <input id="headline" type="text" wire:model="headline" class="input" maxlength="160">
                @error('headline') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="bio" class="label">{{ __('About you') }} <span class="text-iron">({{ __('optional') }})</span></label>
                <textarea id="bio" wire:model="bio" rows="4" class="input" maxlength="1500"></textarea>
                @error('bio') <p class="error">{{ $message }}</p> @enderror
            </div>

            @if ($type === 'studio')
                <div>
                    <label for="address" class="label">{{ __('Studio address') }}</label>
                    <input id="address" type="text" wire:model="address" class="input" autocomplete="street-address">
                    @error('address') <p class="error">{{ $message }}</p> @enderror
                </div>
            @endif

            <fieldset class="space-y-4">
                <legend class="label">{{ __('How clients contact you') }} <span class="text-iron">({{ __('at least one') }})</span></legend>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <input type="text" wire:model="instagram" class="input" placeholder="Instagram (@)" autocomplete="off">
                        @error('instagram') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <input type="tel" wire:model="whatsapp" class="input" placeholder="WhatsApp" inputmode="tel">
                        @error('whatsapp') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <input type="email" wire:model="public_email" class="input" placeholder="{{ __('Public email') }}" inputmode="email">
                        @error('public_email') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <input type="url" wire:model="website" class="input" placeholder="{{ __('Website') }} (https://...)" inputmode="url">
                        @error('website') <p class="error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </fieldset>

            <div class="flex items-center justify-between pt-2">
                <button type="button" wire:click="back" class="text-sm text-iron hover:text-white">← {{ __('Back') }}</button>
                <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="finish,avatar">{{ __('Publish profile') }}</button>
            </div>
        </form>
    @endif
</div>
