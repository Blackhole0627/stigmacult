<div class="container-page max-w-3xl py-10 sm:py-14">
    <a href="{{ route('dashboard') }}" class="text-sm text-iron hover:text-white">← {{ __('My panel') }}</a>

    <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs uppercase tracking-[0.25em] text-teal">{{ $profile->typeLabel() }}</p>
            <h1 class="mt-1 text-2xl font-bold">{{ $profile->name }}</h1>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('profiles.works', $profile) }}" class="btn-ghost !py-2">{{ __('Portfolio and projects') }}</a>
            <a href="{{ $profile->publicUrl() }}" target="_blank" class="btn-ghost !py-2">{{ __('Preview') }}</a>
        </div>
    </div>

    <div class="mt-6 card p-4">
        <div class="flex items-center justify-between text-sm">
            <span>{{ __('Profile completeness') }}</span>
            <span class="font-semibold text-white">{{ $profile->completeness }}%</span>
        </div>
        <div class="mt-2 h-2 overflow-hidden rounded-full bg-line">
            <div class="h-full bg-teal transition-all" style="width: {{ $profile->completeness }}%"></div>
        </div>
    </div>

    {{-- Basics --}}
    <form wire:submit="saveBasics" class="card mt-8 space-y-5 p-5 sm:p-7">
        <h2 class="display text-sm">{{ __('Presentation') }}</h2>

        <div class="grid gap-5 sm:grid-cols-[auto_1fr]">
            <div class="flex flex-col items-start gap-2">
                <label class="group relative block size-24 cursor-pointer overflow-hidden rounded-2xl border border-line bg-abyss">
                    @if ($avatar && $avatar->isPreviewable())
                        <img src="{{ $avatar->temporaryUrl() }}" class="size-full object-cover" alt="">
                    @elseif ($profile->avatarUrl())
                        <img src="{{ $profile->avatarUrl() }}" class="size-full object-cover" alt="">
                    @else
                        <x-placeholder :name="$profile->name" size="text-2xl" />
                    @endif
                    <span class="absolute inset-0 flex items-center justify-center bg-ink/60 opacity-0 transition group-hover:opacity-100">
                        <svg class="size-6 text-white" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>
                    </span>
                    <input type="file" wire:model="avatar" accept="image/jpeg,image/png,image/webp" class="sr-only">
                </label>
                <span class="text-sm text-teal" wire:loading.remove wire:target="avatar">{{ __('Change photo') }}</span>
                <span class="text-sm text-iron" wire:loading wire:target="avatar">{{ __('Uploading...') }}</span>
                @error('avatar') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div class="space-y-4">
                <div>
                    <label class="label" for="name">{{ __('Public name') }}</label>
                    <input id="name" type="text" wire:model="name" class="input" maxlength="120">
                    @error('name') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="headline">{{ __('Short sentence about your work') }}</label>
                    <input id="headline" type="text" wire:model="headline" class="input" maxlength="160">
                    @error('headline') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>
        <div>
            <label class="label" for="bio">{{ __('About you') }}</label>
            <textarea id="bio" wire:model="bio" rows="5" class="input" maxlength="1500"></textarea>
            @error('bio') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <p class="label">{{ __('Cover image') }} <span class="text-iron">({{ __('optional') }}, 1600 × 600)</span></p>
            <label class="group relative block aspect-[16/6] cursor-pointer overflow-hidden rounded-xl border border-dashed border-iron/60 bg-abyss transition hover:border-teal">
                @if ($cover && $cover->isPreviewable())
                    <img src="{{ $cover->temporaryUrl() }}" class="size-full object-cover" alt="">
                @elseif ($profile->coverUrl())
                    <img src="{{ $profile->coverUrl() }}" class="size-full object-cover" alt="">
                @endif
                <span class="absolute inset-0 flex items-center justify-center gap-2 bg-ink/40 text-sm text-white opacity-100 transition group-hover:bg-ink/60 {{ ($cover || $profile->coverUrl()) ? 'opacity-0 group-hover:opacity-100' : '' }}">
                    <span wire:loading.remove wire:target="cover">{{ ($cover || $profile->coverUrl()) ? __('Change cover') : __('Choose a cover image') }}</span>
                    <span wire:loading wire:target="cover">{{ __('Uploading...') }}</span>
                </span>
                <input type="file" wire:model="cover" accept="image/jpeg,image/png,image/webp" class="sr-only">
            </label>
            @error('cover') <p class="error">{{ $message }}</p> @enderror
        </div>
        <x-save-row section="basics" :saved="$saved" target="saveBasics,avatar,cover" />
    </form>

    {{-- Cities --}}
    <form wire:submit="saveCities" class="card mt-6 space-y-5 p-5 sm:p-7">
        <h2 class="display text-sm">{{ __('Cities') }}</h2>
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
        <x-save-row section="cities" :saved="$saved" target="saveCities" />
    </form>

    {{-- Master base details: one block per dimension --}}
    <form wire:submit="saveDetails" class="card mt-6 space-y-8 p-5 sm:p-7">
        <div>
            <h2 class="display text-sm">{{ __('Details') }}</h2>
            <p class="mt-1 text-sm text-iron">{{ __('These options are what clients use in the search filters.') }}</p>
        </div>
        @if ($other = $profile->otherProfessionalType())
            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-abyss p-4 transition hover:border-iron has-[:checked]:border-teal has-[:checked]:bg-teal-soft">
                <input type="checkbox" wire:model.live="alsoOtherType" class="mt-0.5 size-5 accent-teal">
                <span>
                    <span class="block font-semibold text-white">{{ __('also_work_as.'.$other) }}</span>
                    <span class="block text-sm text-iron">{{ __('Your profile also shows in that search, with the same subscription.') }}</span>
                </span>
            </label>
        @endif
        @foreach ($sections as $section)
            @php($dimension = $section['dimension'])
            <div wire:key="section-{{ $section['key'] }}">
                <h3 class="font-semibold text-white">
                    @if ($section['role'])
                        <span class="mb-1 block text-[11px] font-normal tracking-[0.2em] text-teal uppercase">{{ $section['role'] }}</span>
                    @endif
                    {{ $dimension->label() }}
                    @if ($dimension->max_selections)
                        <span class="text-sm font-normal text-iron">({{ __('up to :n', ['n' => $dimension->max_selections]) }})</span>
                    @endif
                </h3>
                <div class="mt-3">
                    <x-term-tree :nodes="$section['tree']" model="selections.{{ $section['key'] }}" :unit="match ($dimension->key) { 'styles' => __(':n substyles'), 'procedures' => __(':n piercing types'), default => null }" />
                </div>
                @error('selections.'.$section['key']) <p class="error">{{ $message }}</p> @enderror
            </div>
        @endforeach
        <x-save-row section="details" :saved="$saved" target="saveDetails" />
    </form>

    {{-- Contact --}}
    <form wire:submit="saveContact" class="card mt-6 space-y-5 p-5 sm:p-7">
        <h2 class="display text-sm">{{ __('Contact') }}</h2>
        {{-- Full address of the place of work: required street for studios, optional for everyone else --}}
        <fieldset class="space-y-4 rounded-xl border border-line p-4">
            <legend class="px-1 text-sm font-semibold text-white">{{ $profile->type === 'studio' ? __('Studio address') : __('Address where you work') }}
                @unless ($profile->type === 'studio') <span class="font-normal text-iron">({{ __('optional') }})</span> @endunless
            </legend>
            <div class="grid gap-4 sm:grid-cols-[1fr_120px]">
                <div>
                    <label class="label" for="address">{{ __('Street or avenue') }}</label>
                    <input id="address" type="text" wire:model="address" class="input" autocomplete="address-line1">
                    @error('address') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="address_number">{{ __('Number') }}</label>
                    <input id="address_number" type="text" wire:model="address_number" class="input">
                    @error('address_number') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="label" for="address_complement">{{ __('Complement') }}</label>
                    <input id="address_complement" type="text" wire:model="address_complement" class="input" autocomplete="address-line2">
                </div>
                <div>
                    <label class="label" for="address_neighbourhood">{{ __('Neighbourhood or parish') }}</label>
                    <input id="address_neighbourhood" type="text" wire:model="address_neighbourhood" class="input">
                </div>
                <div>
                    <label class="label" for="postal_code">{{ __('Postal code') }}</label>
                    <input id="postal_code" type="text" wire:model="postal_code" class="input" autocomplete="postal-code">
                    @error('postal_code') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>
            @if ($profile->baseLocation)
                <p class="text-sm text-iron">{{ __('City, state and country') }}: <span class="text-steel">{{ $profile->baseLocation->fullLabel() }}</span> · {{ __('from your base city') }}</p>
            @endif
            <label class="flex items-start gap-3 text-sm">
                <input type="checkbox" wire:model="address_public" class="mt-0.5 size-4 accent-teal">
                <span class="text-white">{{ __('Show the full address on my public profile') }}
                    <span class="block text-iron">{{ __('When off, only the city appears.') }}</span>
                </span>
            </label>
        </fieldset>
        <div class="grid gap-4 sm:grid-cols-2">
            @foreach (['instagram' => 'Instagram (@)', 'whatsapp' => 'WhatsApp', 'phone' => __('Phone'), 'public_email' => __('Public email'), 'website' => __('Website').' (https://...)'] as $field => $label)
                <div>
                    <label class="label" for="{{ $field }}">{{ $label }}</label>
                    <input id="{{ $field }}" type="text" wire:model="{{ $field }}" class="input">
                    @error($field) <p class="error">{{ $message }}</p> @enderror
                </div>
            @endforeach
        </div>
        <x-save-row section="contact" :saved="$saved" target="saveContact" />
    </form>
</div>
