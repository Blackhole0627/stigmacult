<?php

namespace App\Livewire;

use App\Livewire\Concerns\EditsProfileData;
use App\Models\Profile;
use App\Models\TaxonomyTerm;
use App\Services\ProfileMedia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * "Complete your profile": everything that is optional at signup,
 * in sections that each save on their own.
 */
#[Layout('layouts::app')]
class ProfileEditor extends Component
{
    use EditsProfileData, WithFileUploads;

    #[Locked]
    public int $profileId;

    public string $name = '';

    public string $headline = '';

    public string $bio = '';

    public string $instagram = '';

    public string $whatsapp = '';

    public string $phone = '';

    public string $public_email = '';

    public string $website = '';

    public string $address = '';

    public string $postal_code = '';

    public string $address_number = '';

    public string $address_complement = '';

    public string $address_neighbourhood = '';

    public bool $address_public = false;

    public $avatar = null;

    public $cover = null;

    public ?string $saved = null;

    public function mount(string $locale, Profile $profile): void
    {
        abort_unless($profile->user_id === Auth::id() || Auth::user()->is_admin, 403);

        if ($profile->status === 'draft') {
            $this->redirectRoute('onboarding');

            return;
        }

        $this->profileId = $profile->id;
        foreach (['name', 'headline', 'bio', 'instagram', 'whatsapp', 'phone', 'public_email', 'website', 'address', 'postal_code', 'address_number', 'address_complement', 'address_neighbourhood'] as $field) {
            $this->{$field} = (string) $profile->{$field};
        }
        $this->address_public = (bool) $profile->address_public;
        $this->loadLocations($profile);
        $this->loadSelections($profile);
    }

    public function profile(): Profile
    {
        $profile = Profile::findOrFail($this->profileId);
        abort_unless($profile->user_id === Auth::id() || Auth::user()->is_admin, 403);

        return $profile;
    }

    public function saveBasics(): void
    {
        $this->resetErrorBag();

        $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'headline' => ['nullable', 'string', 'max:160'],
            'bio' => ['nullable', 'string', 'max:1500'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:12288'],
        ]);

        $profile = $this->profile();
        $profile->update(['name' => $this->name, 'headline' => $this->headline ?: null, 'bio' => $this->bio ?: null]);
        if ($this->avatar) {
            ProfileMedia::storeAvatar($profile, $this->avatar);
        }
        if ($this->cover) {
            ProfileMedia::storeCover($profile, $this->cover);
        }
        $this->reset('avatar', 'cover');
        $this->done($profile, 'basics');
    }

    public function saveCities(): void
    {
        $this->resetErrorBag();

        $profile = $this->profile();
        $this->saveLocations($profile);
        $this->done($profile, 'cities');
    }

    public function saveDetails(): void
    {
        $this->resetErrorBag();

        $profile = $this->profile();
        $dimensions = $this->formDimensions($profile->type);
        $main = config("stigmacult.signup_dimension.{$profile->type}");

        $chosen = [];
        foreach ($dimensions as $dimension) {
            $chosen[$dimension->id] = [$dimension, $this->validateSelection($dimension, required: $dimension->key === $main)];
        }

        DB::transaction(function () use ($profile, $chosen) {
            foreach ($chosen as [$dimension, $ids]) {
                $profile->syncDimension($dimension, $ids);
            }
        });
        $this->done($profile, 'details');
    }

    public function saveContact(): void
    {
        $this->resetErrorBag();

        $profile = $this->profile();
        $this->instagram = ltrim(trim($this->instagram), '@');

        $this->validate([
            'instagram' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9._]+$/'],
            'whatsapp' => ['nullable', 'string', 'max:32', 'regex:/^[+\d\s().-]{8,}$/'],
            'phone' => ['nullable', 'string', 'max:32'],
            'public_email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'address' => [Rule::requiredIf($profile->type === 'studio'), 'nullable', 'string', 'max:255'],
            'address_number' => ['nullable', 'string', 'max:20'],
            'address_complement' => ['nullable', 'string', 'max:120'],
            'address_neighbourhood' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:16'],
            'address_public' => ['boolean'],
        ]);

        if (! array_filter([$this->instagram, $this->whatsapp, $this->phone, $this->public_email, $this->website])) {
            throw ValidationException::withMessages(['instagram' => __('Add at least one way for clients to reach you.')]);
        }

        $profile->update([
            'instagram' => $this->instagram ?: null,
            'whatsapp' => $this->whatsapp ?: null,
            'phone' => $this->phone ?: null,
            'public_email' => $this->public_email ?: null,
            'website' => $this->website ?: null,
            'address' => trim($this->address) ?: null,
            'address_number' => trim($this->address_number) ?: null,
            'address_complement' => trim($this->address_complement) ?: null,
            'address_neighbourhood' => trim($this->address_neighbourhood) ?: null,
            'postal_code' => trim($this->postal_code) ?: null,
            'address_public' => $this->address_public && filled(trim($this->address)),
        ]);
        $this->done($profile, 'contact');
    }

    private function done(Profile $profile, string $section): void
    {
        $profile->refreshCompleteness();
        $this->saved = $section;
    }

    public function render()
    {
        $profile = $this->profile();
        $sections = $this->formDimensions($profile->type)->map(fn ($d) => [
            'dimension' => $d,
            'tree' => TaxonomyTerm::selectableTree($d),
        ]);

        return view('livewire.profile-editor', [
            'profile' => $profile,
            'sections' => $sections,
        ])->title(__('Edit profile'));
    }
}
