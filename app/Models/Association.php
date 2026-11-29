<?php

namespace App\Models;

use App\Notifications\AssociationAccepted;
use App\Notifications\AssociationRequested;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * Link between a professional (tattoo artist or body piercer) and a studio.
 * One side asks, the other confirms. Only active links are shown publicly.
 */
class Association extends Model
{
    use HasFactory;

    public const STATUSES = ['pending', 'active', 'declined', 'cancelled', 'ended'];

    protected $guarded = ['id'];

    protected $casts = [
        'responded_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function professional(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'professional_id');
    }

    public function studio(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'studio_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'requested_by_id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', 'active');
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', 'pending');
    }

    /** Pending or active: the pair is already linked or waiting. */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', ['pending', 'active']);
    }

    /**
     * One profile asks another to link. A studio can only link to professionals and
     * a professional only to studios.
     */
    public static function request(Profile $from, Profile $to): self
    {
        if ($from->isStudio() === $to->isStudio()) {
            throw ValidationException::withMessages(['association' => __('A studio can only link to professionals, and a professional only to studios.')]);
        }

        [$professional, $studio] = $from->isStudio() ? [$to, $from] : [$from, $to];

        $exists = static::query()->open()
            ->where('professional_id', $professional->id)
            ->where('studio_id', $studio->id)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['association' => __('There is already a link or a pending request with this profile.')]);
        }

        $association = static::query()->create([
            'professional_id' => $professional->id,
            'studio_id' => $studio->id,
            'requested_by_id' => $from->id,
            'status' => 'pending',
        ]);

        $association->recipient()->user?->notify(new AssociationRequested($association));

        return $association;
    }

    /** The profile that has to answer the request. */
    public function recipient(): Profile
    {
        return $this->requested_by_id === $this->studio_id ? $this->professional : $this->studio;
    }

    /** The other side of the link, seen from $profile. */
    public function counterpart(Profile $profile): Profile
    {
        return $profile->id === $this->studio_id ? $this->professional : $this->studio;
    }

    public function accept(): void
    {
        $this->guardStatus('pending');
        $this->update(['status' => 'active', 'responded_at' => now()]);

        $this->requestedBy->user?->notify(new AssociationAccepted($this));
    }

    public function decline(): void
    {
        $this->guardStatus('pending');
        $this->update(['status' => 'declined', 'responded_at' => now()]);
    }

    public function cancel(): void
    {
        $this->guardStatus('pending');
        $this->update(['status' => 'cancelled', 'responded_at' => now()]);
    }

    /** Either side can end an active link at any time. */
    public function end(): void
    {
        $this->guardStatus('active');
        $this->update(['status' => 'ended', 'ended_at' => now()]);
    }

    private function guardStatus(string $expected): void
    {
        if ($this->status !== $expected) {
            throw ValidationException::withMessages(['association' => __('This request was already answered.')]);
        }
    }
}
