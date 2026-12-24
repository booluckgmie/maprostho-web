<?php

use App\Models\Event;
use App\Models\Post;
use Illuminate\Support\Carbon;

// "Today" is frozen at 2026-12-20. An event stays on /events until 7 days after it ends, then it is listed on /news.
beforeEach(fn () => $this->travelTo(Carbon::parse('2026-12-20 10:00:00')));

function makeEvent(string $slug, ?string $start, ?string $end = null, string $status = 'published'): Event
{
    return Event::factory()->create(['slug' => $slug, 'title' => "Title {$slug}", 'starts_on' => $start, 'ends_on' => $end, 'status' => $status]);
}

function slugsOn(string $url, string $prop): array
{
    $props = test()->get($url)->assertOk()->viewData('page')['props'];

    return collect($props[$prop]['data'])->pluck('slug')->sort()->values()->all();
}

test('the events page lists every event, upcoming first, then past ones newest first', function () {
    makeEvent('old', '2026-01-10');
    makeEvent('recent', '2026-12-13');
    makeEvent('later', '2027-02-01');
    makeEvent('soon', '2026-12-30');
    makeEvent('running', '2026-12-19', '2026-12-21');
    makeEvent('draft-one', '2027-01-01', null, 'draft');

    $slugs = collect(test()->get('/events')->viewData('page')['props']['events']['data'])->pluck('slug')->all();

    expect($slugs)->toBe(['running', 'soon', 'later', 'recent', 'old']);
});

test('news lists posts only; ended events stay on the events page', function () {
    makeEvent('ended-long-ago', '2026-01-01');
    makeEvent('upcoming', '2026-12-30');
    Post::factory()->create(['slug' => 'a-post', 'title' => 'A post', 'status' => 'published', 'published_at' => '2026-12-01 09:00:00']);

    expect(slugsOn('/news', 'posts'))->toBe(['a-post']);
    expect(slugsOn('/events', 'events'))->toBe(['ended-long-ago', 'upcoming']);
});

test('draft events are never shown, and cover images resolve to a public url', function () {
    Event::factory()->create(['slug' => 'secret', 'status' => 'draft', 'starts_on' => '2027-01-01']);
    Event::factory()->create(['slug' => 'with-image', 'status' => 'published', 'starts_on' => '2027-01-02', 'cover_image' => 'legacy/post_img/My Event_poster.jpg']);
    Event::factory()->create(['slug' => 'uploaded', 'status' => 'published', 'starts_on' => '2027-01-03', 'cover_image' => 'covers/a.jpg']);

    $rows = collect(test()->get('/events')->viewData('page')['props']['events']['data'])->keyBy('slug');

    expect($rows->keys()->all())->toBe(['with-image', 'uploaded']);
    expect($rows['with-image']['cover'])->toBe('/img/post_img/My%20Event_poster.jpg');
    expect($rows['uploaded']['cover'])->toBe('/storage/covers/a.jpg');
    test()->get('/events/with-image')->assertOk()->assertInertia(fn ($p) => $p->where('cover', '/img/post_img/My%20Event_poster.jpg')->where('event.starts_on', '2027-01-02'));
    test()->get('/events/secret')->assertNotFound();
});

test('the home page shows the latest news posts newest first', function () {
    Post::factory()->create(['slug' => 'p1', 'status' => 'published', 'published_at' => '2026-12-05 09:00:00']);
    Post::factory()->create(['slug' => 'p2', 'status' => 'published', 'published_at' => '2026-12-10 09:00:00']);
    Post::factory()->create(['slug' => 'p0', 'status' => 'published', 'published_at' => '2026-10-01 09:00:00']);

    expect(collect(test()->get('/')->viewData('page')['props']['news'])->pluck('slug')->all())->toBe(['p2', 'p1', 'p0']);
});

it('seeds the 16th AGM events once and lists them on the events page', function () {
    $this->seed(\Database\Seeders\AgmEventsSeeder::class);
    $this->seed(\Database\Seeders\AgmEventsSeeder::class);

    expect(Event::count())->toBe(6)
        ->and(collect(test()->get('/events')->viewData('page')['props']['events']['data']))->toHaveCount(6);
});
