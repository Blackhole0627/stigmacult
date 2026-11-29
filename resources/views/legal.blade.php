<x-layout :seo="$seo">
    <article class="container-page max-w-3xl py-12 sm:py-16">
        <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-xs text-iron">
            <a href="{{ route('home') }}" class="hover:text-white">{{ __('Home') }}</a>
            <span>/</span>
            <span>{{ $page->label(attribute: 'title') }}</span>
        </nav>
        <h1 class="display mt-4 text-2xl leading-tight font-semibold sm:text-4xl">{{ $page->label(attribute: 'title') }}</h1>
        <p class="mt-3 text-sm text-iron">{{ __('Last updated on :date', ['date' => $page->updated_at->translatedFormat('d/m/Y')]) }}</p>

        <div class="legal-text mt-10">{!! $body !!}</div>

        @php($others = \App\Models\LegalPage::published()->where('id', '!=', $page->id))
        @if ($others->isNotEmpty())
            <div class="mt-14 flex flex-wrap gap-2 border-t border-line pt-8">
                @foreach ($others as $other)
                    <a href="{{ $other->url() }}" class="chip hover:border-teal hover:text-white">{{ $other->label(attribute: 'title') }}</a>
                @endforeach
            </div>
        @endif
    </article>
</x-layout>
