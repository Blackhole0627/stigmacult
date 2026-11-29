<x-auth-card :title="__('Confirm your email')">
    <p class="text-sm text-steel/90">{{ __('We sent a confirmation link to your email. Open it to continue.') }}</p>
    @if (session('status') === 'verification-link-sent')
        <p class="mt-4 text-sm text-teal">{{ __('A new link was sent.') }}</p>
    @endif
    <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
        @csrf
        <button type="submit" class="btn-primary w-full">{{ __('Send again') }}</button>
    </form>
</x-auth-card>
