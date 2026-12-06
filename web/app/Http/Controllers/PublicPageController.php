<?php

namespace App\Http\Controllers;

use App\Models\Conference;
use App\Models\Event;
use App\Models\Post;
use Inertia\Inertia;

/** Public, unauthenticated site. Static copy lives in config/pages.php; news/events come from the DB. */
class PublicPageController extends Controller
{
    public function home()
    {
        return Inertia::render('Public/Home', [
            'news' => Post::published()->latest('published_at')->limit(3)->get(['title', 'slug', 'published_at']),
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

    public function news()
    {
        return Inertia::render('Public/News', [
            'posts' => Post::published()->latest('published_at')->paginate(10, ['title', 'slug', 'published_at']),
        ]);
    }

    public function newsShow(Post $post)
    {
        abort_unless($post->status === 'published', 404);

        return Inertia::render('Public/Article', ['title' => $post->title, 'body' => $post->body, 'date' => $post->published_at]);
    }

    public function events()
    {
        return Inertia::render('Public/Events', [
            'events' => Event::published()->upcoming()->paginate(10, ['title', 'slug', 'starts_on', 'venue']),
        ]);
    }

    public function eventShow(Event $event)
    {
        abort_unless($event->status === 'published', 404);

        return Inertia::render('Public/Article', ['title' => $event->title, 'body' => (string) $event->body, 'date' => $event->starts_on]);
    }

    public function conferences()
    {
        return Inertia::render('Public/Conferences', [
            'conferences' => Conference::orderByDesc('year')->get(['name', 'slug', 'year', 'status']),
        ]);
    }
}
