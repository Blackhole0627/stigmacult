<x-auth-card :title="__('Forgot your password?')">
    <p class="text-sm text-steel/90">{{ __('Enter your email and we will send you a link to choose a new password.') }}</p>
    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5">
        @csrf
        <div>
            <label for="email" class="label">{{ __('Email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="input" required autofocus autocomplete="email">
            @error('email') <p class="error">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="btn-primary w-full">{{ __('Send link') }}</button>
        <p class="text-center text-sm"><a href="{{ route('login') }}" class="link">{{ __('Back to login') }}</a></p>
    </form>
</x-auth-card>
