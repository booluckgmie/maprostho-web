<?php

use App\Models\Event;

it('matches image files to events by title and year, dry run first', function () {
    $dir = sys_get_temp_dir().'/post_img_'.uniqid();
    mkdir($dir);
    foreach (['CPD Program 2013_flyer.jpg', '2014-MAP-CPD_Page_1-1024x724.jpg', 'Unrelated Poster_x.png'] as $f) {
        file_put_contents("$dir/$f", 'x');
    }
    $a = Event::factory()->create(['title' => 'CPD Program 2013', 'cover_image' => null, 'status' => 'published']);
    $b = Event::factory()->create(['title' => 'CPD Program 2012', 'cover_image' => null, 'status' => 'published']);
    $c = Event::factory()->create(['title' => 'Already', 'cover_image' => 'covers/a.jpg', 'status' => 'published']);

    $this->artisan('content:match-images', ['--dir' => $dir])->assertSuccessful();
    expect($a->fresh()->cover_image)->toBeNull();

    $this->artisan('content:match-images', ['--dir' => $dir, '--commit' => true])->assertSuccessful();
    expect($a->fresh()->cover_image)->toBe('legacy/post_img/CPD Program 2013_flyer.jpg')
        ->and($b->fresh()->cover_image)->toBeNull()
        ->and($c->fresh()->cover_image)->toBe('covers/a.jpg');
});
