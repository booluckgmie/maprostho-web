<?php

namespace App\Services;

use App\Models\Post;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/** What the public "News" shows: published posts only, newest first. Events live on /events, past ones included. */
class NewsFeed
{
    /** @return Collection<int, array{title: string, slug: string, href: string, kind: string, published_at: ?string}> */
    public static function items(): Collection
    {
        return Post::published()->orderByDesc('published_at')->get(['title', 'slug', 'published_at'])->map(fn (Post $p) => [
            'title' => $p->title,
            'slug' => $p->slug,
            'href' => "/news/{$p->slug}",
            'kind' => 'news',
            'published_at' => $p->published_at?->toIso8601String(),
        ])->values();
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
