<?php

namespace App\Http\Controllers;

use App\Models\Conference;
use App\Models\Event;
use App\Models\Post;
use App\Services\NewsFeed;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Public, unauthenticated site. Static copy lives in config/pages.php; news/events come from the DB. */
class PublicPageController extends Controller
{
    public function home()
    {
        return Inertia::render('Public/Home', [
            // Posts plus events that ended more than a week ago (see NewsFeed).
            'news' => NewsFeed::items()->take(3)->values(),
            'events' => Event::published()->upcoming()->limit(3)->get(['title', 'slug', 'starts_on', 'venue']),
            // Featured banner: the soonest conference that is actually open for registration.
            'conference' => Conference::where('status', 'open')->orderBy('starts_on')->get()
                ->first(fn (Conference $c) => $c->isOpen())
                ?->only(['name', 'slug', 'year', 'starts_on', 'ends_on', 'venue']),
        ]);
    }

    public function page(string $slug)
    {
        $page = config("pages.$slug");
        abort_unless($page, 404);

        return Inertia::render('Public/Page', ['title' => $page['title'], 'sections' => $page['sections']]);
    }

    public function news(Request $request)
    {
        return Inertia::render('Public/News', [
            'posts' => NewsFeed::paginate(10, max(1, (int) $request->query('page', 1))),
        ]);
    }

    public function newsShow(Post $post)
    {
        abort_unless($post->status === 'published', 404);

        return Inertia::render('Public/Article', ['title' => $post->title, 'body' => $post->body, 'date' => $post->published_at, 'cover' => $post->coverUrl()]);
    }

    public function events()
    {
        return Inertia::render('Public/Events', [
            // All published events: upcoming first, then past ones, newest first (see Event::scopeUpcomingFirst).
            'events' => Event::published()->upcomingFirst()->paginate(50, ['title', 'slug', 'starts_on', 'ends_on', 'venue', 'cover_image'])
                ->through(fn (Event $e) => $e->only(['title', 'slug', 'starts_on', 'ends_on', 'venue']) + ['cover' => $e->coverUrl()]),
        ]);
    }

    public function eventShow(Event $event)
    {
        abort_unless($event->status === 'published', 404);

        return Inertia::render('Public/Article', [
            'title' => $event->title, 'body' => (string) $event->body, 'date' => $event->starts_on, 'cover' => $event->coverUrl(),
            'event' => ['starts_on' => $event->starts_on?->toDateString(), 'ends_on' => $event->ends_on?->toDateString(), 'venue' => $event->venue, 'link' => $event->external_link],
        ]);
    }

    public function conferences()
    {
        return Inertia::render('Public/Conferences', [
            'conferences' => Conference::orderByDesc('year')->get(['name', 'slug', 'year', 'status']),
        ]);
    }
}
