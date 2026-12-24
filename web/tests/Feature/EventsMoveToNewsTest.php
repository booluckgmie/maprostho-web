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

test('an event stays in the news feed once it has been over for more than 7 days', function () {
    makeEvent('upcoming', '2026-12-30');
    makeEvent('ended-7-days-ago', '2026-12-13');           // one-day event, ended exactly 7 days ago: still listed
    makeEvent('ended-8-days-ago', '2026-12-12');           // 8 days ago: now news
    makeEvent('multi-day-recent', '2026-12-10', '2026-12-14'); // ends 6 days ago: still listed
    makeEvent('multi-day-old', '2026-12-01', '2026-12-03');    // ended long ago: news
    makeEvent('no-start-date', null);                      // never ages out

    expect(slugsOn('/news', 'posts'))->toBe(['ended-8-days-ago', 'multi-day-old']);
});

test('draft events never appear on news, and news items link to the right page', function () {
    makeEvent('old-draft', '2026-11-01', null, 'draft');
    makeEvent('old-published', '2026-11-01');
    Post::factory()->create(['slug' => 'a-post', 'title' => 'A post', 'status' => 'published', 'published_at' => '2026-12-01 09:00:00']);

    $items = collect(test()->get('/news')->viewData('page')['props']['posts']['data'])->keyBy('slug');

    expect($items->keys()->sort()->values()->all())->toBe(['a-post', 'old-published']);
    expect($items['old-published']['href'])->toBe('/events/old-published');
    expect($items['old-published']['kind'])->toBe('event');
    expect($items['a-post']['href'])->toBe('/news/a-post');
    expect($items['a-post']['kind'])->toBe('news');
});

test('news is newest first and the home page shows the latest three', function () {
    makeEvent('older-event', '2026-11-01');                                   // 1 Nov
    Post::factory()->create(['slug' => 'newer-post', 'status' => 'published', 'published_at' => '2026-12-05 09:00:00']);
    makeEvent('newest-event', '2026-12-10');                                   // 10 Dec
    Post::factory()->create(['slug' => 'oldest-post', 'status' => 'published', 'published_at' => '2026-10-01 09:00:00']);

    $order = fn (array $rows) => collect($rows)->pluck('slug')->all();

    expect($order(test()->get('/news')->viewData('page')['props']['posts']['data']))
        ->toBe(['newest-event', 'newer-post', 'older-event', 'oldest-post']);
    expect($order(test()->get('/')->viewData('page')['props']['news']))
        ->toBe(['newest-event', 'newer-post', 'older-event']);
});

test('an old event page is still reachable after it moved to news', function () {
    makeEvent('moved', '2026-11-01');

    $this->get('/events/moved')->assertOk();
});

it('seeds the 16th AGM events once and lists them under news', function () {
    $this->seed(\Database\Seeders\AgmEventsSeeder::class);
    $this->seed(\Database\Seeders\AgmEventsSeeder::class);

    expect(\App\Models\Event::count())->toBe(6)
        ->and(\App\Services\NewsFeed::items()->count())->toBeGreaterThanOrEqual(6);
});
