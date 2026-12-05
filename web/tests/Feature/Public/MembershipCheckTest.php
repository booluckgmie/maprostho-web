<?php

use App\Models\MemberProfile;
use App\Models\Membership;
use App\Models\Post;
use App\Models\User;

test('public pages render', function () {
    Post::factory()->create(['slug' => 'hello', 'status' => 'published', 'published_at' => now()->subDay()]);

    foreach (['/', '/about', '/contact', '/membership', '/map-care', '/icaard', '/privacy', '/president', '/executive-council', '/news', '/news/hello', '/events', '/conferences'] as $url) {
        $this->get($url)->assertOk();
    }
    $this->get('/news/nope')->assertNotFound();
});

test('draft posts are not public', function () {
    Post::factory()->draft()->create(['slug' => 'secret-draft']);

    $this->get('/news/secret-draft')->assertNotFound();
});

test('legacy .php urls 301 to new urls', function () {
    $this->get('/about.php')->assertStatus(301)->assertRedirect('/about');
    $this->get('/auth/login.php')->assertStatus(301)->assertRedirect('/login');
});

test('membership check keeps legacy JSON shape but masks NRIC and never partial-matches', function () {
    $user = User::factory()->create(['email' => 'ali@example.test', 'name' => 'Ali Test']);
    MemberProfile::factory()->create(['user_id' => $user->id, 'nric' => '900101-14-5678']);
    Membership::factory()->create(['user_id' => $user->id, 'period_end' => '2027-12-31']);

    $r = $this->postJson('/api/check_membership.php', ['ic' => '900101145678'])->assertOk();
    $r->assertJson(['found' => true, 'source' => 'MAP', 'name' => 'Ali Test', 'is_expired' => false])
        ->assertJsonStructure(['search_method', 'ic', 'email', 'status', 'renewaldate', 'expiry_date']);
    expect($r->json('ic'))->not->toContain('900101');

    $this->postJson('/api/check_membership.php', ['email' => 'ali@example.test'])->assertJson(['found' => true]);
    $this->postJson('/api/check_membership.php', ['email' => 'ali@'])->assertJson(['found' => false]);
    $this->postJson('/api/check_membership.php', ['name' => 'Ali'])->assertJson(['found' => false]);
});
