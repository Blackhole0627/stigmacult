<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One subscription period of a profile. Renewal is always manual
 * (spreadsheet rule IMP-010): a renewal is a new period, never a silent charge.
 */
class Subscription extends Model
{
    public const KINDS = ['paid', 'free', 'founder', 'partner'];

    protected $guarded = ['id'];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'meta' => 'array',
    ];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function scopeCurrent(Builder $query): void
    {
        $query->where('status', 'active')
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now());
    }

    /**
     * Periods that keep a profile public: the current ones plus the tolerance days after
     * the end (membership agreement, clause 4).
     */
    public function scopeKeepsProfileVisible(Builder $query): void
    {
        $query->where('status', 'active')
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now()->subDays(self::graceDays()));
    }

    public static function graceDays(): int
    {
        return max(0, (int) config('stigmacult.subscription_grace_days'));
    }

    /** When the profile actually leaves the directory if nothing is renewed. */
    public function visibleUntil(): Carbon
    {
        return $this->ends_at->copy()->addDays(self::graceDays());
    }
}
