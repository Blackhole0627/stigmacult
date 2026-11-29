<x-auth-card :title="__('Choose a new password')">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div>
            <label for="email" class="label">{{ __('Email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" class="input" required autocomplete="email">
            @error('email') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="label">{{ __('New password') }}</label>
            <input id="password" type="password" name="password" class="input" required autocomplete="new-password">
            @error('password') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation" class="label">{{ __('Confirm password') }}</label>
            <input id="password_confirmation" type="password" name="password_confirmation" class="input" required autocomplete="new-password">
        </div>
        <button type="submit" class="btn-primary w-full">{{ __('Save password') }}</button>
    </form>
</x-auth-card>
