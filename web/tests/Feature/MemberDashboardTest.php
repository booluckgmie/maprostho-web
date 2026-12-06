<?php

use App\Models\Conference;
use App\Models\MemberProfile;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;

test('the dashboard shows the member their own membership, masked identifiers, registrations and payments', function () {
    $user = User::factory()->create(['status' => 'active']);
    MemberProfile::factory()->create(['user_id' => $user->id, 'nric' => '900101-14-5678', 'mobile' => '012-3456789']);
    Membership::factory()->create(['user_id' => $user->id, 'status' => 'active', 'period_end' => now()->addDays(30)]);
    Registration::factory()->create(['user_id' => $user->id, 'conference_id' => Conference::factory()->create()->id, 'amount_cents' => 35050]);
    Payment::factory()->create(['user_id' => $user->id, 'amount_cents' => 35050]);

    // someone else's data must never appear
    $other = User::factory()->create();
    Registration::factory()->create(['user_id' => $other->id, 'conference_id' => Conference::factory()->create()->id]);

    $this->actingAs($user)->get('/dashboard')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Dashboard')
        ->where('member.nric_masked', fn ($v) => str_ends_with($v, '5678') && ! str_contains($v, '9001'))
        ->where('member.mobile_masked', fn ($v) => ! str_contains($v, '3456'))
        ->where('membership.status', 'active')
        ->has('registrations', 1)
        ->where('registrations.0.amount', '350.50')
        ->has('payments', 1)
        ->where('isStaff', false));
});

test('a member with no profile still gets a working dashboard', function () {
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()
        ->assertInertia(fn ($page) => $page->where('membership', null)->has('registrations', 0));
});
