<?php

namespace App\Livewire;

use App\Livewire\Concerns\AuthorizesProfile;
use App\Models\Association;
use App\Models\Profile;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;

/**
 * Links between professionals and studios. Professionals look for studios,
 * studios look for professionals; the other side always confirms.
 */
#[Layout('layouts::app')]
class AssociationsManager extends Component
{
    use AuthorizesProfile;

    #[Locked]
    public int $profileId;

    public ?string $flash = null;

    public function mount(string $locale, Profile $profile): void
    {
        $this->authorizeProfile($profile);
        if ($profile->status === 'draft') {
            $this->redirectRoute('onboarding');

            return;
        }
        $this->profileId = $profile->id;
    }

    /**
     * Published profiles of the other side, by name.
     *
     * @return list<array{id: int, label: string, hint: string}>
     */
    #[Renderless]
    public function searchCounterparts(string $query): array
    {
        $profile = $this->profile();
        $query = trim($query);
        if (mb_strlen($query) < 2) {
            return [];
        }

        return Profile::query()
            ->where('status', 'published')
            ->when($profile->isStudio(),
                fn ($q) => $q->whereIn('type', ['tattoo_artist', 'body_piercer']),
                fn ($q) => $q->where('type', 'studio'))
            ->where('name', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $query).'%')
            ->whereKeyNot($profile->id)
            ->with('baseLocation.parent.parent')
            ->orderBy('name')
            ->limit(10)
            ->get()
            ->map(fn (Profile $p) => [
                'id' => (string) $p->id,
                'label' => $p->name,
                'hint' => trim($p->typeLabel().' · '.$p->baseLocation?->label(), ' ·'),
            ])
            ->all();
    }

    public function sendRequest(string $id): void
    {
        $this->resetErrorBag();
        $other = Profile::query()->where('status', 'published')->findOrFail((int) $id);

        Association::request($this->profile(), $other);
        $this->flash = __('Request sent to :name. The link shows on both profiles once they confirm.', ['name' => $other->name]);
    }

    public function accept(int $id): void
    {
        $association = $this->incoming($id);
        $association->accept();
        $this->flash = __('You are now linked to :name.', ['name' => $association->counterpart($this->profile())->name]);
    }

    public function decline(int $id): void
    {
        $this->incoming($id)->decline();
        $this->flash = __('Request declined.');
    }

    public function cancel(int $id): void
    {
        $association = $this->mine($id);
        if ($association->requested_by_id !== $this->profileId) {
            throw ValidationException::withMessages(['association' => __('Only who sent the request can cancel it.')]);
        }
        $association->cancel();
        $this->flash = __('Request cancelled.');
    }

    public function end(int $id): void
    {
        $this->mine($id)->end();
        $this->flash = __('Link ended. It no longer shows on the profiles.');
    }

    /** A link of this profile, whichever side it is on. */
    private function mine(int $id): Association
    {
        return $this->profile()->associations()->findOrFail($id);
    }

    /** A pending request this profile has to answer. */
    private function incoming(int $id): Association
    {
        $association = $this->mine($id);
        abort_if($association->requested_by_id === $this->profileId, 403);

        return $association;
    }

    public function render()
    {
        $profile = $this->profile();
        $links = $profile->associations()
            ->with(['professional.baseLocation', 'studio.baseLocation'])
            ->latest('updated_at')
            ->get();

        return view('livewire.associations-manager', [
            'profile' => $profile,
            'incoming' => $links->where('status', 'pending')->where('requested_by_id', '!=', $profile->id),
            'outgoing' => $links->where('status', 'pending')->where('requested_by_id', $profile->id),
            'active' => $links->where('status', 'active'),
            'history' => $links->whereIn('status', ['declined', 'cancelled', 'ended'])->take(10),
        ])->title($profile->isStudio() ? __('Studio artists') : __('Studios'));
    }
}
