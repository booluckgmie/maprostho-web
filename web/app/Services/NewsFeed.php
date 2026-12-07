<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Post;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * What the public "News" shows: published posts, plus events that finished more than Event::NEWS_AFTER_DAYS days ago.
 * Computed when the page is read (nothing is copied or deleted), so an event moves over on its own as time passes.
 * Each item links to its own page: posts to /news/{slug}, former events to /events/{slug}.
 */
class NewsFeed
{
    /** @return Collection<int, array{title: string, slug: string, href: string, kind: string, published_at: ?string}> newest first */
    public static function items(): Collection
    {
        $posts = Post::published()->get(['title', 'slug', 'published_at'])->map(fn (Post $p) => [
            'title' => $p->title,
            'slug' => $p->slug,
            'href' => "/news/{$p->slug}",
            'kind' => 'news',
            'published_at' => $p->published_at?->toIso8601String(),
        ]);

        $events = Event::published()->archived()->get(['title', 'slug', 'starts_on', 'ends_on'])->map(fn (Event $e) => [
            'title' => $e->title,
            'slug' => $e->slug,
            'href' => "/events/{$e->slug}",
            'kind' => 'event',
            'published_at' => $e->endedOn()?->toIso8601String(),
        ]);

        return $posts->concat($events)
            ->sortByDesc(fn (array $i) => $i['published_at'] ?? '')
            ->values();
    }

    public static function paginate(int $perPage, int $page): LengthAwarePaginator
    {
        $items = self::items();

        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => url('/news')],
        );
    }
}
