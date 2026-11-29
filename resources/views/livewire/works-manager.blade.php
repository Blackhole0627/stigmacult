@php
    $isProject = $kind === 'project';
    $statusClasses = [
        'published' => 'border-teal/50 bg-teal-soft text-teal',
        'available' => 'border-teal/50 bg-teal-soft text-teal',
        'reserved' => 'border-amber-400/40 bg-amber-400/10 text-amber-300',
        'completed' => 'border-line bg-abyss text-iron',
        'hidden' => 'border-line bg-abyss text-iron',
    ];
@endphp
<div class="container-page max-w-4xl py-10 sm:py-14">
    <a href="{{ route('dashboard') }}" class="text-sm text-iron hover:text-white">← {{ __('My panel') }}</a>

    <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs tracking-[0.25em] text-teal uppercase">{{ $profile->name }}</p>
            <h1 class="display mt-1 text-xl">{{ $profile->isStudio() ? __('Portfolio and space') : __('Portfolio and projects') }}</h1>
        </div>
        <a href="{{ $profile->publicUrl() }}" target="_blank" class="btn-ghost !py-2">{{ __('Preview') }}</a>
    </div>

    {{-- Separate areas: portfolio + projects, or portfolio + the space for studios --}}
    <div class="mt-8 grid grid-cols-2 gap-1 rounded-xl border border-line bg-abyss p-1" role="tablist">
        @foreach (collect(['portfolio' => __('Portfolio'), 'project' => __('Available projects'), 'space' => __('The space')])->only($kinds) as $tab => $label)
            <button type="button" role="tab" wire:click="switchKind('{{ $tab }}')" :aria-selected="{{ $kind === $tab ? 'true' : 'false' }}"
                    @class(['rounded-lg px-2 py-2.5 text-xs font-semibold whitespace-nowrap transition sm:px-3 sm:text-sm', 'bg-panel text-white shadow' => $kind === $tab, 'text-iron hover:text-white' => $kind !== $tab])>
                {{ $label }} <span class="ml-1 text-xs font-normal text-iron">{{ $counts[$tab] ?? 0 }}</span>
            </button>
        @endforeach
    </div>
    <p class="mt-3 text-sm text-iron">
        {{ match ($kind) {
            'project' => __('Flash and ideas you want to tattoo. When one is done, move it to the portfolio with one click.'),
            'space' => __('Photos of your studio: reception, rooms, structure and atmosphere. They are shown apart from the portfolio.'),
            default => __('Your best finished work. The first pieces are the ones clients see first.'),
        } }}
        @if ($photoLimit)
            <span class="text-steel">{{ __(':used of :max photos used.', ['used' => $photoCount, 'max' => $photoLimit]) }}</span>
        @endif
    </p>

    @if ($flash)
        <div class="mt-5 rounded-lg border border-teal/40 bg-teal-soft px-4 py-3 text-sm text-white" wire:key="flash-{{ md5($flash.now()) }}">{{ $flash }}</div>
    @endif
    @error('convert') <div class="mt-5 rounded-lg border border-red-400/40 bg-red-400/10 px-4 py-3 text-sm text-red-300">{{ $message }}</div> @enderror

    {{-- Form --}}
    @if ($editingId !== null)
        <form wire:submit="save" class="card mt-6 space-y-5 p-5 sm:p-7" wire:key="form-{{ $editingId }}">
            <div class="flex items-center justify-between">
                <h2 class="display text-sm">{{ $editingId ? __('Edit') : match ($kind) { 'project' => __('New project'), 'space' => __('New photos of the space'), default => __('New piece') } }}</h2>
                <button type="button" wire:click="closeForm" class="text-sm text-iron hover:text-white">{{ __('Cancel') }}</button>
            </div>

            {{-- Photos --}}
            <div>
                <p class="label">{{ __('Photos') }} <span class="text-iron">({{ __('up to :n, the first one is the cover', ['n' => $limits['max_images']]) }})</span></p>
                <div class="grid grid-cols-3 gap-2 sm:grid-cols-6">
                    @if ($editing)
                        @foreach ($editing->images as $image)
                            @php($removed = in_array($image->id, $removedImageIds, true))
                            <div class="group relative aspect-square overflow-hidden rounded-lg border border-line bg-abyss" wire:key="img-{{ $image->id }}">
                                <img src="{{ $image->thumbUrl() }}" alt="" @class(['size-full object-cover transition', 'opacity-20 grayscale' => $removed])>
                                <button type="button" wire:click="toggleImageRemoval({{ $image->id }})"
                                        class="absolute top-1 right-1 rounded-md bg-ink/80 px-1.5 py-0.5 text-xs text-white hover:bg-red-500/80">
                                    {{ $removed ? __('Undo') : '✕' }}
                                </button>
                            </div>
                        @endforeach
                    @endif
                    @foreach ($uploads as $i => $upload)
                        <div class="relative aspect-square overflow-hidden rounded-lg border border-teal/40 bg-abyss" wire:key="up-{{ $i }}">
                            @if (method_exists($upload, 'isPreviewable') && $upload->isPreviewable())
                                <img src="{{ $upload->temporaryUrl() }}" alt="" class="size-full object-cover">
                            @endif
                            <button type="button" wire:click="removeUpload({{ $i }})" class="absolute top-1 right-1 rounded-md bg-ink/80 px-1.5 py-0.5 text-xs text-white hover:bg-red-500/80">✕</button>
                        </div>
                    @endforeach
                    <label class="flex aspect-square cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border border-dashed border-iron/60 text-xs text-iron transition hover:border-teal hover:text-white">
                        <svg wire:loading.remove wire:target="picked" class="size-6" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                        <span wire:loading wire:target="picked" class="size-5 animate-spin rounded-full border-2 border-iron border-t-teal"></span>
                        <span>{{ __('Add photos') }}</span>
                        <input type="file" wire:model="picked" multiple accept="image/jpeg,image/png,image/webp" class="sr-only">
                    </label>
                </div>
                @error('uploads') <p class="error">{{ $message }}</p> @enderror
                @error('uploads.*') <p class="error">{{ $message }}</p> @enderror
                @error('picked.*') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-[1fr_200px]">
                <div>
                    <label class="label" for="title">{{ __('Title') }}</label>
                    <input id="title" type="text" wire:model="title" class="input" maxlength="120" placeholder="{{ match ($kind) { 'project' => __('E.g. Botanical flash, forearm'), 'space' => __('E.g. Reception, tattoo room'), default => __('E.g. Fine line peonies') } }}">
                    @error('title') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="status">{{ __('Status') }}</label>
                    <select id="status" wire:model="status" class="input">
                        @foreach (\App\Models\Work::STATUSES[$editing?->kind ?? $kind] as $option)
                            @continue($option === 'completed' && $editing?->status !== 'completed')
                            <option value="{{ $option }}">{{ __('work_status.'.$option) }}</option>
                        @endforeach
                    </select>
                    @error('status') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>

            @if (($editing?->kind ?? $kind) === 'project')
                <div class="max-w-xs">
                    <label class="label" for="price">{{ __('Price') }} <span class="text-iron">({{ __('optional') }}, {{ $profile->currency() }})</span></label>
                    <input id="price" type="number" step="0.01" min="0" wire:model="price" class="input" inputmode="decimal">
                    @error('price') <p class="error">{{ $message }}</p> @enderror
                </div>
            @endif

            <div>
                <label class="label" for="description">{{ __('Description') }} <span class="text-iron">({{ __('optional') }})</span></label>
                <textarea id="description" wire:model="description" rows="3" class="input" maxlength="1000" placeholder="{{ $isProject ? __('Size, body area, colours, how to book...') : __('Size, body area, sessions...') }}"></textarea>
                @error('description') <p class="error">{{ $message }}</p> @enderror
            </div>

            @if ($tags->isNotEmpty())
                <div>
                    <p class="label">{{ __('Styles of this piece') }} <span class="text-iron">({{ __('optional') }})</span></p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($tags as $tag)
                            <x-term-chip :term="$tag" model="termIds" />
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex items-center justify-end gap-3 border-t border-line pt-5">
                <button type="button" wire:click="closeForm" class="btn-ghost">{{ __('Cancel') }}</button>
                <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="save,picked">
                    <span wire:loading.remove wire:target="save">{{ __('Save') }}</span>
                    <span wire:loading wire:target="save">{{ __('Saving...') }}</span>
                </button>
            </div>
        </form>
    @else
        <button type="button" wire:click="create" class="mt-6 flex w-full items-center justify-center gap-2 rounded-2xl border border-dashed border-iron/60 py-6 text-sm font-semibold text-steel transition hover:border-teal hover:text-white">
            <svg class="size-5 text-teal" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
            {{ match ($kind) { 'project' => __('Add an available project'), 'space' => __('Add photos of the space'), default => __('Add a portfolio piece') } }}
        </button>
    @endif

    {{-- List --}}
    <div class="mt-6 space-y-3">
        @forelse ($works as $work)
            <div @class(['card flex gap-4 p-3 sm:p-4', 'opacity-60' => in_array($work->status, ['hidden', 'completed'], true)]) wire:key="work-{{ $work->id }}">
                <div class="size-20 shrink-0 overflow-hidden rounded-lg bg-abyss sm:size-24">
                    @if ($work->images->first())
                        <img src="{{ $work->images->first()->thumbUrl() }}" alt="" class="size-full object-cover" loading="lazy">
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="truncate font-semibold text-white">{{ $work->title }}</p>
                        <span class="rounded-full border px-2 py-0.5 text-[11px] {{ $statusClasses[$work->status] ?? '' }}">{{ __('work_status.'.$work->status) }}</span>
                    </div>
                    <p class="mt-1 text-xs text-iron">
                        {{ trans_choice('{1} 1 photo|[2,*] :count photos', $work->images->count(), ['count' => $work->images->count()]) }}
                        @if ($work->priceLabel()) · {{ $work->priceLabel() }} @endif
                        @if ($work->source) · {{ __('Came from an available project') }} @endif
                        @if ($work->convertedTo) · {{ __('Moved to the portfolio on :date', ['date' => $work->completed_at?->format('d/m/Y')]) }} @endif
                    </p>
                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                        @if ($work->status !== 'completed')
                            <button type="button" wire:click="edit({{ $work->id }})" class="link">{{ __('Edit') }}</button>
                        @endif
                        @if ($work->kind === 'project' && $work->status !== 'completed')
                            <button type="button" wire:click="convert({{ $work->id }})" wire:confirm="{{ __('Mark as done and add it to your portfolio?') }}" class="link">{{ __('Done, move to portfolio') }}</button>
                            @if ($work->status === 'available')
                                <button type="button" wire:click="setStatus({{ $work->id }}, 'reserved')" class="text-iron hover:text-white">{{ __('Mark as reserved') }}</button>
                            @elseif ($work->status === 'reserved')
                                <button type="button" wire:click="setStatus({{ $work->id }}, 'available')" class="text-iron hover:text-white">{{ __('Mark as available') }}</button>
                            @endif
                        @endif
                        @if ($work->status === 'hidden')
                            <button type="button" wire:click="setStatus({{ $work->id }}, '{{ $work->kind === 'project' ? 'available' : 'published' }}')" class="text-iron hover:text-white">{{ __('Show') }}</button>
                        @elseif ($work->status !== 'completed')
                            <button type="button" wire:click="setStatus({{ $work->id }}, 'hidden')" class="text-iron hover:text-white">{{ __('Hide') }}</button>
                        @endif
                        <button type="button" wire:click="delete({{ $work->id }})" wire:confirm="{{ __('Remove this item and its photos? This cannot be undone.') }}" class="text-iron hover:text-red-400">{{ __('Remove') }}</button>
                    </div>
                </div>
                <div class="flex flex-col justify-center gap-1">
                    <button type="button" wire:click="move({{ $work->id }}, -1)" @disabled($loop->first) class="rounded-md border border-line p-1.5 text-iron hover:text-white disabled:opacity-30" aria-label="{{ __('Move up') }}">
                        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor"><path d="M5 12l5-5 5 5z"/></svg>
                    </button>
                    <button type="button" wire:click="move({{ $work->id }}, 1)" @disabled($loop->last) class="rounded-md border border-line p-1.5 text-iron hover:text-white disabled:opacity-30" aria-label="{{ __('Move down') }}">
                        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor"><path d="M5 8l5 5 5-5z"/></svg>
                    </button>
                </div>
            </div>
        @empty
            @if ($editingId === null)
                <div class="card flex flex-col items-center px-6 py-12 text-center">
                    <x-symbol class="h-9 w-auto text-iron/60" />
                    <p class="mt-4 text-white">{{ $isProject ? __('No available projects yet.') : __('Your portfolio is empty.') }}</p>
                    <p class="mt-1 text-sm text-iron">{{ $isProject ? __('Show flash and ideas clients can book.') : __('Profiles with photos of their work get many more contacts.') }}</p>
                </div>
            @endif
        @endforelse
    </div>
</div>
