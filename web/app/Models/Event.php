<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    /** @use HasFactory<\Database\Factories\EventFactory> */
    use HasFactory;
    use \App\Models\Concerns\HasCoverImage;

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

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
