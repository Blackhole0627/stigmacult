<?php

namespace App\Livewire;

use App\Livewire\Concerns\EditsProfileData;
use App\Models\LegalPage;
use App\Models\Profile;
use App\Models\TaxonomyDimension;
use App\Models\TaxonomyTerm;
use App\Models\User;
use App\Services\ProfileMedia;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Signup in 4 short steps. Only the minimum is required to publish;
 * everything else goes to "complete your profile" in the panel.
 *
 * 1. Account and profile type   2. Base city + service cities
 * 3. Main styles (or piercings / studio services; both for a tattoo artist who also pierces)
 * 4. Photo, short bio, contact
 *
 * Progress is saved after every step, so the user can stop and come back.
 */
#[Layout('layouts::app')]
class Onboarding extends Component
{
    use EditsProfileData, WithFileUploads;

    public const STEPS = 4;

    public int $step = 1;

    public ?int $profileId = null;

    // Step 1: a profile type, or Profile::COMBINED for a tattoo artist who is also a body piercer
    public string $type = '';

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $acceptTerms = false;

    // Step 4
    public $avatar = null;

    public string $headline = '';

    public string $bio = '';

    public string $instagram = '';

    public string $whatsapp = '';

    public string $phone = '';

    public string $public_email = '';

    public string $website = '';

    public string $address = '';

    public function mount(): void
    {
        $draft = Auth::user()?->profiles()->where('status', 'draft')->latest()->first();

        if ($draft && ! request()->boolean('novo')) {
            $this->resume($draft);

            return;
        }

        // Coming from a card on the professionals page (?tipo=studio).
        $type = (string) request()->query('tipo');
        if (in_array($type, self::typeOptions(), true)) {
            $this->type = $type;
        }
    }

    private function resume(Profile $profile): void
    {
        $this->profileId = $profile->id;
        $this->type = $profile->isCombined() ? Profile::COMBINED : $profile->type;
        $this->name = $profile->name;
        $this->step = max(2, min(self::STEPS, $profile->onboarding_step));
        $this->loadLocations($profile);
        $this->loadSelections($profile);
        foreach (['headline', 'bio', 'instagram', 'whatsapp', 'phone', 'public_email', 'website', 'address'] as $field) {
            $this->{$field} = (string) $profile->{$field};
        }
    }

    /**
     * The cards of step 1.
     *
     * @return list<string>
     */
    public static function typeOptions(): array
    {
        return ['tattoo_artist', 'body_piercer', Profile::COMBINED, 'studio'];
    }

    /**
     * Profile types behind the chosen card, main type first.
     *
     * @return list<string>
     */
    public function profileTypes(): array
    {
        return match (true) {
            $this->type === Profile::COMBINED => Profile::PROFESSIONAL_TYPES,
            in_array($this->type, Profile::TYPES, true) => [$this->type],
            default => [],
        };
    }

    public function profile(): ?Profile
    {
        return $this->profileId ? Auth::user()->profiles()->findOrFail($this->profileId) : null;
    }

    /* ---------------- Step 1: account and profile type ---------------- */

    public function saveAccount(): void
    {
        $this->resetErrorBag();

        $rules = [
            'type' => ['required', Rule::in(self::typeOptions())],
            'name' => ['required', 'string', 'min:2', 'max:120'],
        ];

        if (! Auth::check()) {
            $key = 'signup:'.request()->ip();
            if (RateLimiter::tooManyAttempts($key, 5)) {
                throw ValidationException::withMessages(['email' => __('Too many attempts. Try again in a few minutes.')]);
            }
            RateLimiter::hit($key, 600);

            $rules += [
                'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')],
                'password' => ['required', 'string', Password::defaults(), 'confirmed'],
                'acceptTerms' => ['accepted'],
            ];
        }

        $this->validate($rules);

        DB::transaction(function () {
            $user = Auth::user();
            if (! $user) {
                $user = User::create([
                    'name' => $this->name,
                    'email' => strtolower(trim($this->email)),
                    'password' => $this->password,
                    'locale' => app()->getLocale(),
                    'legal_accepted_at' => now(),
                    'legal_versions' => LegalPage::signupVersions(),
                ]);
                event(new Registered($user));
                Auth::login($user);
                session()->regenerate();
            }

            $profile = $this->profile();
            if ($profile) {
                $profile->update(['name' => $this->name]);
            } else {
                [$type, $secondaryType] = $this->profileTypes() + [null, null];
                $profile = $user->profiles()->create([
                    'type' => $type,
                    'secondary_type' => $secondaryType,
                    'name' => $this->name,
                    'onboarding_step' => 2,
                ]);
                $this->profileId = $profile->id;
            }
        });

        $this->reset('password', 'password_confirmation');
        $this->step = 2;
    }

    /* ---------------- Step 2: cities ---------------- */

    public function saveCities(): void
    {
        $this->resetErrorBag();

        $profile = $this->profile();
        $this->saveLocations($profile);
        $profile->update(['onboarding_step' => max($profile->onboarding_step, 3)]);
        $this->initSelectionKeys($this->mainDimensions()
            ->map(fn (TaxonomyDimension $dimension) => $this->selectionKey($dimension, $profile->type))->all());
        $this->step = 3;
    }

    /* ---------------- Step 3: main styles ---------------- */

    /**
     * The main dimension of each chosen type: styles, piercings or studio services.
     *
     * @return Collection<int, TaxonomyDimension>
     */
    public function mainDimensions(): Collection
    {
        return collect($this->profileTypes())
            ->map(fn (string $type) => TaxonomyDimension::for($type, config("stigmacult.signup_dimension.{$type}")))
            ->filter()
            ->values();
    }

    public function saveMain(): void
    {
        $this->resetErrorBag();

        $profile = $this->profile();
        $chosen = $this->mainDimensions()->map(fn (TaxonomyDimension $dimension) => [$dimension, $this->validateSelection($dimension, $profile->type, required: true)]);

        foreach ($chosen as [$dimension, $ids]) {
            $profile->syncDimension($dimension, $ids);
        }
        $profile->update(['onboarding_step' => max($profile->onboarding_step, 4)]);
        $this->step = 4;
    }

    /* ---------------- Step 4: photo, bio, contact, publish ---------------- */

    public function finish()
    {
        $this->resetErrorBag();

        $this->instagram = ltrim(trim($this->instagram), '@');

        $this->validate([
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'headline' => ['nullable', 'string', 'max:160'],
            'bio' => ['nullable', 'string', 'max:1500'],
            'instagram' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9._]+$/'],
            'whatsapp' => ['nullable', 'string', 'max:32', 'regex:/^[+\d\s().-]{8,}$/'],
            'phone' => ['nullable', 'string', 'max:32'],
            'public_email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'address' => [Rule::requiredIf($this->type === 'studio'), 'nullable', 'string', 'max:255'],
        ]);

        if (! array_filter([$this->instagram, $this->whatsapp, $this->phone, $this->public_email, $this->website])) {
            throw ValidationException::withMessages(['instagram' => __('Add at least one way for clients to reach you.')]);
        }

        $profile = $this->profile();
        $profile->update([
            'headline' => $this->headline ?: null,
            'bio' => $this->bio ?: null,
            'instagram' => $this->instagram ?: null,
            'whatsapp' => $this->whatsapp ?: null,
            'phone' => $this->phone ?: null,
            'public_email' => $this->public_email ?: null,
            'website' => $this->website ?: null,
            'address' => $this->type === 'studio' ? $this->address : null,
            'status' => 'published',
            'published_at' => $profile->published_at ?? now(),
            'onboarding_step' => self::STEPS + 1,
        ]);

        if ($this->avatar) {
            ProfileMedia::storeAvatar($profile, $this->avatar);
        }
        $profile->refreshCompleteness();

        session()->flash('status', __('Profile created. Complete the details whenever you want.'));

        return $this->redirectRoute('dashboard', navigate: false);
    }

    public function back(): void
    {
        if ($this->step > 2) {
            $this->step--;
        }
    }

    public function render()
    {
        $mainType = $this->profileTypes()[0] ?? '';
        $combined = count($this->profileTypes()) > 1;

        return view('livewire.onboarding', [
            'mains' => $this->step !== 3 ? collect() : $this->mainDimensions()->map(fn (TaxonomyDimension $dimension) => [
                'dimension' => $dimension,
                'key' => $this->selectionKey($dimension, $mainType),
                'title' => $combined ? $dimension->label() : null,
                'tree' => TaxonomyTerm::selectableTree($dimension),
            ]),
        ])->title(__('Create your profile'));
    }
}
