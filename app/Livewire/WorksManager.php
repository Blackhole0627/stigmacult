<?php

namespace App\Livewire;

use App\Livewire\Concerns\AuthorizesProfile;
use App\Models\Profile;
use App\Models\TaxonomyTerm;
use App\Models\Work;
use App\Models\WorkImage;
use App\Services\WorkMedia;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Galleries of one profile: portfolio plus available projects (flash) for
 * artists and piercers, portfolio plus the space for studios. Separate areas
 * with their own statuses; a finished project moves to the portfolio and
 * keeps a link to where it came from.
 */
#[Layout('layouts::app')]
class WorksManager extends Component
{
    use AuthorizesProfile, WithFileUploads;

    #[Locked]
    public int $profileId;

    #[Url(as: 'aba', except: 'portfolio')]
    public string $kind = 'portfolio';

    /** Null: form closed. 0: new piece. Otherwise the id being edited. */
    public ?int $editingId = null;

    public string $title = '';

    public string $description = '';

    public ?string $price = null;

    public string $status = '';

    /** @var list<string> */
    public array $termIds = [];

    /** @var array<int, mixed> new photos chosen in the form */
    public array $uploads = [];

    /** @var array<int, mixed> the file input; each pick is added to */
    public array $picked = [];

    /** @var list<int> ids of existing photos marked for removal */
    public array $removedImageIds = [];

    public ?string $flash = null;

    public function mount(string $locale, Profile $profile): void
    {
        $this->authorizeProfile($profile);
        if ($profile->status === 'draft') {
            $this->redirectRoute('onboarding');

            return;
        }
        $this->profileId = $profile->id;
        $this->kind = in_array($this->kind, Work::kindsFor($profile->type), true) ? $this->kind : 'portfolio';
    }

    public function switchKind(string $kind): void
    {
        $this->kind = in_array($kind, Work::kindsFor($this->profile()->type), true) ? $kind : 'portfolio';
        $this->closeForm();
    }

    public function create(): void
    {
        $this->resetForm();
        $this->editingId = 0;
        $this->status = $this->kind === 'project' ? 'available' : 'published';
    }

    public function edit(int $id): void
    {
        $work = $this->work($id);
        $this->resetForm();
        $this->editingId = $work->id;
        $this->title = $work->title;
        $this->description = (string) $work->description;
        $this->price = $work->price !== null ? rtrim(rtrim((string) $work->price, '0'), '.') : null;
        $this->status = $work->status;
        $this->termIds = $work->terms()->pluck('taxonomy_terms.id')->all();
    }

    public function closeForm(): void
    {
        $this->resetForm();
        $this->editingId = null;
    }

    public function updatedPicked(): void
    {
        $this->validate(['picked.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('stigmacult.works.max_upload_kb')]]);
        $this->uploads = [...$this->uploads, ...$this->picked];
        $this->picked = [];
    }

    public function removeUpload(int $index): void
    {
        unset($this->uploads[$index]);
        $this->uploads = array_values($this->uploads);
    }

    public function toggleImageRemoval(int $imageId): void
    {
        $this->removedImageIds = in_array($imageId, $this->removedImageIds, true)
            ? array_values(array_diff($this->removedImageIds, [$imageId]))
            : [...$this->removedImageIds, $imageId];
    }

    public function save(): void
    {
        $this->resetErrorBag();
        $profile = $this->profile();
        $config = config('stigmacult.works');
        $work = $this->editingId ? $this->work($this->editingId) : null;
        $kind = $work?->kind ?? $this->kind;

        $this->validate([
            'title' => ['required', 'string', 'min:2', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => [Rule::prohibitedIf($kind !== 'project'), 'nullable', 'numeric', 'min:0', 'max:99999'],
            'status' => ['required', Rule::in(Work::STATUSES[$kind])],
            'uploads.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.$config['max_upload_kb']],
            'termIds' => ['array'],
        ]);

        $existing = $work ? $work->images()->whereNotIn('id', $this->removedImageIds)->count() : 0;
        $total = $existing + count($this->uploads);
        if ($total === 0) {
            throw ValidationException::withMessages(['uploads' => __('Add at least one photo.')]);
        }
        if ($total > $config['max_images']) {
            throw ValidationException::withMessages(['uploads' => __('Up to :n photos per piece.', ['n' => $config['max_images']])]);
        }
        if ($photoLimit = $this->photoLimit($profile, $kind)) {
            if ($this->galleryPhotoCount($profile, $kind, $work) + $total > $photoLimit) {
                throw ValidationException::withMessages(['uploads' => __('This gallery holds up to :n photos. Remove some to add new ones.', ['n' => $photoLimit])]);
            }
        } elseif (! $work && $profile->works()->where('kind', $kind)->count() >= $config['max_projects']) {
            throw ValidationException::withMessages(['title' => __('You reached the limit of :n items here. Remove an old one to add a new one.', ['n' => $config['max_projects']])]);
        }

        $allowedTerms = $this->tagOptions($profile)->pluck('id')->all();

        DB::transaction(function () use ($profile, $work, $kind, $allowedTerms) {
            $data = [
                'title' => trim($this->title),
                'description' => trim($this->description) ?: null,
                'status' => $this->status,
                'price' => $kind === 'project' && $this->price !== null && $this->price !== '' ? $this->price : null,
                'currency' => $kind === 'project' ? $profile->currency() : null,
            ];

            if ($work) {
                $work->update($data);
                $work->images()->whereIn('id', $this->removedImageIds)->get()->each->delete();
            } else {
                $work = $profile->works()->create($data + ['kind' => $kind, 'published_at' => now()]);
            }

            foreach ($this->uploads as $upload) {
                WorkMedia::add($work, $upload);
            }
            $work->terms()->sync(array_values(array_intersect($this->termIds, $allowedTerms)));
        });

        $this->flash = __('Saved');
        $this->closeForm();
    }

    public function setStatus(int $id, string $status): void
    {
        $work = $this->work($id);
        abort_unless(in_array($status, Work::STATUSES[$work->kind], true) && $status !== 'completed', 422);
        $work->update(['status' => $status]);
    }

    public function move(int $id, int $direction): void
    {
        $work = $this->work($id);
        $neighbour = $this->profile()->works()->where('kind', $work->kind)
            ->where('sort_order', $direction < 0 ? '<' : '>', $work->sort_order)
            ->reorder('sort_order', $direction < 0 ? 'desc' : 'asc')
            ->first();

        if ($neighbour) {
            DB::transaction(function () use ($work, $neighbour) {
                [$a, $b] = [$work->sort_order, $neighbour->sort_order];
                $work->update(['sort_order' => $b]);
                $neighbour->update(['sort_order' => $a]);
            });
        }
    }

    public function delete(int $id): void
    {
        $this->work($id)->delete();
        if ($this->editingId === $id) {
            $this->closeForm();
        }
        $this->flash = __('Removed');
    }

    /** Project done: it becomes a portfolio piece, and the project keeps its history. */
    public function convert(int $id): void
    {
        $work = $this->work($id);
        abort_unless($work->isProject() && $work->status !== 'completed', 422);

        $profile = $this->profile();
        $limit = $this->photoLimit($profile, 'portfolio');
        if ($this->galleryPhotoCount($profile, 'portfolio') + $work->images->count() > $limit) {
            throw ValidationException::withMessages(['convert' => __('This gallery holds up to :n photos. Remove some to add new ones.', ['n' => $limit])]);
        }

        $work->convertToPortfolio();
        $this->flash = __('Moved to your portfolio.');
    }

    /** Photos allowed in a gallery, or null when it is limited by number of items (projects). */
    private function photoLimit(Profile $profile, string $kind): ?int
    {
        $config = config('stigmacult.works');

        return match ($kind) {
            'portfolio' => $config[$profile->type === 'studio' ? 'studio_max_portfolio_images' : 'max_portfolio_images'],
            'space' => $config['max_space_photos'],
            default => null,
        };
    }

    /** Photos already in a gallery, leaving out the piece being edited. */
    private function galleryPhotoCount(Profile $profile, string $kind, ?Work $except = null): int
    {
        return WorkImage::query()
            ->whereHas('work', fn ($query) => $query->where('profile_id', $profile->id)->where('kind', $kind)
                ->when($except, fn ($query) => $query->whereKeyNot($except->id)))
            ->count();
    }

    private function work(int $id): Work
    {
        return $this->profile()->works()->with('images')->findOrFail($id);
    }

    private function resetForm(): void
    {
        $this->reset('title', 'description', 'price', 'status', 'termIds', 'uploads', 'picked', 'removedImageIds', 'flash');
        $this->resetErrorBag();
    }

    /**
     * Tags offered on a piece: the profile's own main styles (or piercings / services).
     *
     * @return Collection<int, TaxonomyTerm>
     */
    private function tagOptions(Profile $profile): Collection
    {
        $main = config("stigmacult.signup_dimension.{$profile->type}");

        return $profile->terms()
            ->whereHas('dimension', fn ($query) => $query->where('key', $main))
            ->publiclyVisible()
            ->orderBy('sort_order')
            ->get();
    }

    public function render()
    {
        $profile = $this->profile();
        $works = $profile->works()->where('kind', $this->kind)->with(['images', 'convertedTo', 'source'])->get();
        $editing = $this->editingId ? $works->firstWhere('id', $this->editingId) ?? $this->work($this->editingId) : null;

        return view('livewire.works-manager', [
            'profile' => $profile,
            'works' => $works,
            'editing' => $editing,
            'tags' => $this->tagOptions($profile),
            'counts' => $profile->works()->reorder()->selectRaw('kind, count(*) as total')->groupBy('kind')->pluck('total', 'kind'),
            'kinds' => Work::kindsFor($profile->type),
            'photoLimit' => $this->photoLimit($profile, $this->kind),
            'photoCount' => $this->galleryPhotoCount($profile, $this->kind),
            'limits' => config('stigmacult.works'),
        ])->title($profile->isStudio() ? __('Portfolio and space') : __('Portfolio and projects'));
    }
}
