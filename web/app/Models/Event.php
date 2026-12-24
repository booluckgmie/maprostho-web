<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    /** @use HasFactory<\Database\Factories\EventFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    public function author(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeUpcoming($query)
    {
        return $query->whereDate('starts_on', '>=', now()->toDateString())->orderBy('starts_on');
    }

    /** An event stays on the Events page until this many days after it ends, then it is listed under News instead. */
    public const NEWS_AFTER_DAYS = 7;

    private static function newsCutoff(): string
    {
        return now()->subDays(self::NEWS_AFTER_DAYS)->toDateString();
    }

    /** Events page: not yet ended + 7 days. An event without a start date never ages out. */
    public function scopeCurrent($query)
    {
        $cutoff = self::newsCutoff();

        return $query->where(fn ($q) => $q->whereNull('starts_on')
            ->orWhereDate('ends_on', '>=', $cutoff)
            ->orWhere(fn ($q) => $q->whereNull('ends_on')->whereDate('starts_on', '>=', $cutoff)))
            ->orderBy('starts_on');
    }

    /**
     * Events page: every published event. Upcoming and running events first (soonest first), then past events
     * (most recent first). An event without a start date counts as upcoming.
     */
    public function scopeUpcomingFirst($query)
    {
        $today = now()->toDateString();
        $upcoming = 'starts_on IS NULL OR COALESCE(ends_on, starts_on) >= ?';

        return $query
            ->orderByRaw("CASE WHEN $upcoming THEN 0 ELSE 1 END", [$today])
            ->orderByRaw("CASE WHEN $upcoming THEN starts_on END ASC", [$today])
            ->orderByDesc('starts_on');
    }

    /** News page: ended more than 7 days ago (end date, or start date for one-day events). */
    public function scopeArchived($query)
    {
        $cutoff = self::newsCutoff();

        return $query->whereNotNull('starts_on')->where(fn ($q) => $q->whereDate('ends_on', '<', $cutoff)
            ->orWhere(fn ($q) => $q->whereNull('ends_on')->whereDate('starts_on', '<', $cutoff)));
    }

    /** The day the event finished: its end date, or its start date when it has none. */
    public function endedOn(): ?\Illuminate\Support\Carbon
    {
        return $this->ends_on ?? $this->starts_on;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
