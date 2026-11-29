<div class="container-page max-w-3xl py-10 sm:py-14">
    <a href="{{ route('dashboard') }}" class="text-sm text-iron hover:text-white">← {{ __('My panel') }}</a>

    <div class="mt-4">
        <p class="text-xs tracking-[0.25em] text-teal uppercase">{{ $profile->name }}</p>
        <h1 class="display mt-1 text-xl">{{ __('Subscription') }}</h1>
        <p class="mt-2 text-sm text-iron">{{ __('The profile shows in the directory while it has an active period. Renewal is never automatic, you choose when to pay.') }}</p>
    </div>

    @if ($flash)
        <div class="mt-6 rounded-lg border border-teal/40 bg-teal-soft px-4 py-3 text-sm text-white">{{ $flash }}</div>
    @endif
    @error('billing') <div class="mt-6 rounded-lg border border-red-400/40 bg-red-400/10 px-4 py-3 text-sm text-red-300">{{ $message }}</div> @enderror

    {{-- Status --}}
    <div @class(['card mt-6 flex items-center gap-4 p-5 sm:p-6', 'border-teal/50' => $current])>
        <div @class(['flex size-12 shrink-0 items-center justify-center rounded-full', 'bg-teal text-ink' => $current, 'bg-line text-iron' => ! $current])>
            @if ($current)
                <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12.5l4.5 4.5L19 7.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            @else
                <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2" stroke-linecap="round"/></svg>
            @endif
        </div>
        <div class="min-w-0 flex-1">
            @if ($current)
                <p class="font-semibold text-white">{{ __('Active until :date', ['date' => $paidUntil->format('d/m/Y')]) }}</p>
                <p class="mt-1 text-sm text-iron">
                    {{ trans_choice('{0} Ends today.|{1} 1 day left.|[2,*] :count days left.', (int) now()->diffInDays($paidUntil), ['count' => (int) now()->diffInDays($paidUntil)]) }}
                    @if (! $marketOpen) {{ __('Your city market is not open yet.') }} @endif
                </p>
            @elseif ($paidUntil)
                <p class="font-semibold text-white">{{ __('Next period starts on :date', ['date' => $subscriptions->where('status', 'active')->filter(fn ($s) => $s->starts_at->isFuture())->min('starts_at')->format('d/m/Y')]) }}</p>
            @else
                <p class="font-semibold text-white">{{ __('No active period') }}</p>
                <p class="mt-1 text-sm text-iron">{{ __('Pick a plan below to put the profile in the directory.') }}</p>
            @endif
        </div>
    </div>

    {{-- Plans --}}
    <section class="mt-8">
        <h2 class="display text-sm">{{ $current ? __('Renew or add time') : __('Plans') }}</h2>
        @if ($current)
            <p class="mt-1 text-xs text-iron">{{ __('Paying early does not lose days. The new period starts when the current one ends.') }}</p>
        @endif

        @if ($plans->isEmpty())
            <p class="card mt-3 px-5 py-6 text-sm text-iron">{{ __('There are no plans for your country yet. Talk to us and we can switch your profile on by hand.') }}</p>
        @else
            <div @class(['mt-3 grid gap-3', 'sm:grid-cols-2' => $plans->count() > 1, 'lg:grid-cols-3' => $plans->count() > 2])>
                @foreach ($plans as $plan)
                    <div class="card flex flex-col p-5" wire:key="plan-{{ $plan->id }}">
                        <p class="text-xs tracking-[0.2em] text-teal uppercase">{{ $plan->label() }}</p>
                        <p class="mt-3 font-display text-2xl text-white">{{ $plan->priceLabel() }}</p>
                        <p class="mt-1 text-sm text-iron">
                            {{ trans_choice('{1} for 1 month|[2,*] for :count months', $plan->months, ['count' => $plan->months]) }}
                            @if ($plan->monthlyLabel()) · {{ __(':price per month', ['price' => $plan->monthlyLabel()]) }} @endif
                        </p>
                        @if ($plan->label(attribute: 'description'))
                            <p class="mt-3 text-sm text-steel">{{ $plan->label(attribute: 'description') }}</p>
                        @endif
                        <div class="mt-auto pt-5">
                            <button type="button" wire:click="checkout({{ $plan->id }})" wire:loading.attr="disabled" @disabled(! $stripeReady) class="btn-primary w-full disabled:opacity-50">
                                <span wire:loading.remove wire:target="checkout({{ $plan->id }})">{{ $current ? __('Add time') : __('Pay and publish') }}</span>
                                <span wire:loading wire:target="checkout({{ $plan->id }})">{{ __('Opening…') }}</span>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="mt-3 flex items-center gap-2 text-xs text-iron">
                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                {{ $stripeReady ? __('Secure payment by Stripe. We never see your card details.') : __('Online payments are not switched on yet.') }}
            </p>
        @endif
    </section>

    {{-- History --}}
    @if ($subscriptions->isNotEmpty())
        <section class="mt-10">
            <h2 class="display text-sm">{{ __('History') }}</h2>
            <div class="card mt-3 divide-y divide-line">
                @foreach ($subscriptions as $period)
                    <div class="flex items-center gap-4 px-5 py-3 text-sm" wire:key="sub-{{ $period->id }}">
                        <div class="min-w-0 flex-1 sm:flex sm:items-center sm:gap-4">
                            <span class="block text-white sm:min-w-44">{{ $period->starts_at->format('d/m/Y') }} → {{ $period->ends_at->format('d/m/Y') }}</span>
                            <span class="block text-xs text-iron sm:text-sm">
                                {{ $period->source === 'stripe' ? __('Online payment') : __('Granted by the team') }}
                                @if ($period->amount_cents !== null)
                                    · {{ \Illuminate\Support\Number::currency($period->amount_cents / 100, $period->currency ?? 'EUR', str_replace('_', '-', app()->getLocale())) }}
                                @endif
                            </span>
                        </div>
                        <span @class([
                            'chip shrink-0 !py-0.5 text-xs',
                            'chip-on' => $period->status === 'active' && $period->ends_at->isFuture(),
                        ])>
                            @if ($period->status !== 'active')
                                {{ __('subscription_status.'.$period->status) }}
                            @elseif ($period->starts_at->isFuture())
                                {{ __('Scheduled') }}
                            @elseif ($period->ends_at->isFuture())
                                {{ __('Active') }}
                            @else
                                {{ __('Ended') }}
                            @endif
                        </span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
