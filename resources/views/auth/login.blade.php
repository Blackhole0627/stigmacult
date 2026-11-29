<x-auth-card :title="__('Log in')">
    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <div>
            <label for="email" class="label">{{ __('Email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="input" required autofocus autocomplete="email" inputmode="email">
            @error('email') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <div class="flex items-center justify-between">
                <label for="password" class="label">{{ __('Password') }}</label>
                <a href="{{ route('password.request') }}" class="mb-1.5 text-xs link">{{ __('Forgot your password?') }}</a>
            </div>
            <input id="password" type="password" name="password" class="input" required autocomplete="current-password">
            @error('password') <p class="error">{{ $message }}</p> @enderror
        </div>
        <label class="flex items-center gap-3 text-sm">
            <input type="checkbox" name="remember" class="size-5 accent-teal"> {{ __('Keep me logged in') }}
        </label>
        <button type="submit" class="btn-primary w-full">{{ __('Log in') }}</button>
        <p class="text-center text-sm text-iron">{{ __('No account yet?') }} <a href="{{ route('onboarding') }}" class="link">{{ __('Create your profile') }}</a></p>
    </form>
</x-auth-card>
