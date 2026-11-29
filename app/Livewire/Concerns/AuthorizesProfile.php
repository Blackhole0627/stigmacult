<?php

namespace App\Livewire\Concerns;

use App\Models\Profile;
use Illuminate\Support\Facades\Auth;

/**
 * Panel pages about one profile: only its owner (or an admin) can use them.
 * The id is locked, and the owner check runs again on every action.
 */
trait AuthorizesProfile
{
    public function profile(): Profile
    {
        $profile = Profile::findOrFail($this->profileId);
        abort_unless($profile->user_id === Auth::id() || Auth::user()?->is_admin, 403);

        return $profile;
    }

    protected function authorizeProfile(Profile $profile): void
    {
        abort_unless($profile->user_id === Auth::id() || Auth::user()?->is_admin, 403);
    }
}
