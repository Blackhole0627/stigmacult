<div class="container-page py-10 sm:py-14">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="display text-xl">{{ __('My panel') }}</h1>
            <p class="mt-2 text-sm text-iron">{{ auth()->user()->email }}</p>
        </div>
        <a href="{{ route('onboarding', ['novo' => 1]) }}" class="btn-ghost">+ {{ __('New profile') }}</a>
    </div>

    @if (session('status'))
        <div class="mt-6 rounded-lg border border-teal/40 bg-teal-soft px-4 py-3 text-sm text-white">{{ session('status') }}</div>
    @endif

    @if (! auth()->user()->hasVerifiedEmail())
        <div class="mt-6 rounded-lg border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">
            {{ __('Please confirm your email. We sent you a link.') }}
            <form method="POST" action="{{ route('verification.send') }}" class="inline">@csrf
                <button class="link ml-1">{{ __('Send again') }}</button>
            </form>
        </div>
    @endif

    <div class="mt-8 space-y-4">
        @forelse ($profiles as $profile)
            @php
                $subscribed = $profile->subscriptions->contains(fn ($s) => $s->status === 'active' && $s->starts_at->isPast() && $s->ends_at->isFuture());
                $marketOpen = $profile->baseLocation?->effective_open;
                $public = $profile->status === 'published' && $subscribed && $marketOpen;
            @endphp
            <div class="card p-5 sm:p-6">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                    <div class="size-16 shrink-0 overflow-hidden rounded-xl bg-abyss">
                        @if ($profile->avatarUrl())
                            <img src="{{ $profile->avatarUrl() }}" alt="" class="size-full object-cover">
                        @else
                            <div class="flex size-full items-center justify-center font-display text-xl text-iron">{{ mb_strtoupper(mb_substr($profile->name, 0, 1)) }}</div>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="truncate text-lg font-semibold">{{ $profile->name }}</h2>
                            <span class="chip !py-0.5 text-xs">{{ $profile->typeLabel() }}</span>
                            @if ($public)
                                <span class="chip chip-on !py-0.5 text-xs">{{ __('Public') }}</span>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-iron">
                            @if ($profile->status === 'draft')
                                {{ __('Signup not finished.') }}
                            @elseif ($profile->status === 'suspended')
                                {{ __('Suspended by the administration.') }}
                            @elseif (! $subscribed)
                                {{ __('Published. It becomes visible when the subscription is active.') }}
                            @elseif (! $marketOpen)
                                {{ __('Your city market is not open yet.') }}
                            @else
                                {{ $profile->baseLocation?->fullLabel() }}
                            @endif
                        </p>
                        @if ($profile->status !== 'draft')
                            <div class="mt-3 flex items-center gap-3">
                                <div class="h-1.5 w-40 overflow-hidden rounded-full bg-line">
                                    <div class="h-full bg-teal" style="width: {{ $profile->completeness }}%"></div>
                                </div>
                                <span class="text-xs text-iron">{{ __(':n% complete', ['n' => $profile->completeness]) }}</span>
                            </div>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-2 sm:justify-end">
                        @if ($profile->status === 'draft')
                            <a href="{{ route('onboarding') }}" class="btn-primary">{{ __('Continue signup') }}</a>
                        @else
                            <a href="{{ route('profiles.edit', $profile) }}" class="btn-primary">{{ $profile->completeness < 100 ? __('Complete profile') : __('Edit profile') }}</a>
                            <a href="{{ $profile->publicUrl() }}" class="btn-ghost" target="_blank">{{ $public ? __('View') : __('Preview') }}</a>
                        @endif
                    </div>
                </div>

                @if ($profile->status !== 'draft')
                    @php($pendingLinks = $profile->isStudio()
                        ? $profile->professionalLinks()->pending()->where('requested_by_id', '!=', $profile->id)->count()
                        : $profile->studioLinks()->pending()->where('requested_by_id', '!=', $profile->id)->count())
                    @php($paidUntil = $profile->subscriptions->where('status', 'active')->filter(fn ($s) => $s->ends_at->isFuture())->max('ends_at'))
                    <div class="mt-5 grid gap-2 border-t border-line pt-5 sm:grid-cols-3">
                        <a href="{{ route('profiles.works', $profile) }}" class="flex items-center justify-between rounded-xl border border-line bg-abyss px-4 py-3 text-sm transition hover:border-teal">
                            <span class="text-white">{{ $profile->isStudio() ? __('Portfolio and space') : __('Portfolio and projects') }}</span>
                            <span class="text-xs text-iron">{{ trans_choice('{0} empty|{1} 1 piece|[2,*] :count pieces', $profile->portfolio_count, ['count' => $profile->portfolio_count]) }}@unless ($profile->isStudio()) · {{ trans_choice('{0} no projects|{1} 1 project|[2,*] :count projects', $profile->projects_count, ['count' => $profile->projects_count]) }}@endunless</span>
                        </a>
                        <a href="{{ route('profiles.links', $profile) }}" class="flex items-center justify-between rounded-xl border border-line bg-abyss px-4 py-3 text-sm transition hover:border-teal">
                            <span class="text-white">{{ $profile->isStudio() ? __('Studio artists') : __('Studios where I work') }}</span>
                            @if ($pendingLinks)
                                <span class="rounded-full bg-teal px-2 py-0.5 text-[11px] font-semibold text-ink">{{ trans_choice('{1} 1 request|[2,*] :count requests', $pendingLinks, ['count' => $pendingLinks]) }}</span>
                            @else
                                <span class="text-teal">→</span>
                            @endif
                        </a>
                        <a href="{{ route('profiles.billing', $profile) }}" @class([
                            'flex items-center justify-between rounded-xl border px-4 py-3 text-sm transition hover:border-teal',
                            'border-line bg-abyss' => $subscribed,
                            'border-teal/50 bg-teal-soft' => ! $subscribed,
                        ])>
                            <span class="text-white">{{ __('Subscription') }}</span>
                            @if ($subscribed && $paidUntil)
                                <span @class(['text-xs', 'text-amber-300' => $paidUntil->lte(now()->addDays(7)), 'text-iron' => $paidUntil->gt(now()->addDays(7))])>{{ __('until :date', ['date' => $paidUntil->format('d/m/Y')]) }}</span>
                            @else
                                <span class="rounded-full bg-teal px-2 py-0.5 text-[11px] font-semibold text-ink">{{ __('Activate') }}</span>
                            @endif
                        </a>
                    </div>
                @endif
            </div>
        @empty
            <div class="card p-8 text-center">
                <p>{{ __('You have no profile yet.') }}</p>
                <a href="{{ route('onboarding') }}" class="btn-primary mt-5">{{ __('Create your profile') }}</a>
            </div>
        @endforelse
    </div>
</div>
