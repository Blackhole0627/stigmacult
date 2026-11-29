{{-- Layout used by full-page Livewire components. Pages without SEO data (signup, panel) are never indexed. --}}
<x-layout :seo="$seo ?? null" :title="$title ?? 'STIGMACULT'">
    {{ $slot }}
</x-layout>
