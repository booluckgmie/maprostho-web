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
        ->where('member.nric_masked', fn ($v) => $v === '900101-14-****' && ! str_contains($v, '5678'))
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

test('members never receive association-wide statistics', function () {
    $this->actingAs(User::factory()->create(['status' => 'active']))->get('/dashboard')->assertOk()
        ->assertInertia(fn ($page) => $page->where('stats', null));
});

test('staff see live aggregates from the database, limited to their permissions', function () {
    $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    $m1 = User::factory()->create(['status' => 'active']);
    User::factory()->create(['status' => 'pending']);
    MemberProfile::factory()->create(['user_id' => $m1->id, 'member_type' => 'ordinary']);
    $conf = Conference::factory()->create();
    Registration::factory()->create(['conference_id' => $conf->id, 'status' => 'paid', 'amount_cents' => 10000]);
    Payment::factory()->paid()->create(['amount_cents' => 25000, 'paid_at' => now()]);

    $officer = User::factory()->create(['status' => 'active']);
    $officer->assignRole('membership_officer'); // members.view only, no payments.view

    $this->actingAs($officer)->get('/dashboard')->assertOk()->assertInertia(fn ($page) => $page
        ->where('isStaff', true)
        // m1, the pending user and the Payment factory's user; the staff officer is excluded
        ->where('stats.members.total', 3)
        ->where('stats.members.pending', 1)
        ->has('stats.byCategory')
        ->missing('stats.payments'));

    $treasurer = User::factory()->create(['status' => 'active']);
    $treasurer->assignRole('treasurer');
    $this->actingAs($treasurer)->get('/dashboard')->assertInertia(fn ($page) => $page
        ->where('stats.payments.paid_year', '250.00')
        ->where('stats.registrations.paid', 1));
});

test('staff dashboard lists the 5 most recent members without identifiers', function () {
    $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    foreach (range(1, 7) as $i) {
        $u = User::factory()->create(['name' => "Member $i", 'status' => 'active']);
        MemberProfile::factory()->create(['user_id' => $u->id, 'joined_on' => now()->subDays(10 - $i)->toDateString(), 'nric' => "9001011411$i$i"]);
    }
    $officer = User::factory()->create(['status' => 'active']);
    $officer->assignRole('membership_officer');

    $this->actingAs($officer)->get('/dashboard')->assertInertia(fn ($page) => $page
        ->has('stats.recentMembers', 5)
        ->where('stats.recentMembers.0.name', 'Member 7')
        ->where('stats.recentMembers.4.name', 'Member 3')
        ->missing('stats.recentMembers.0.email')
        ->missing('stats.recentMembers.0.nric'));
});

test('the profile page shows the member their own masked details and links back to the main site data', function () {
    $user = User::factory()->create(['status' => 'active']);
    MemberProfile::factory()->create(['user_id' => $user->id, 'nric' => '900101-14-5678', 'mobile' => '012-3456789', 'member_type' => 'ordinary']);

    $this->actingAs($user)->get('/settings/profile')->assertOk()->assertInertia(fn ($page) => $page
        ->component('settings/Profile')
        ->where('member.member_type', 'ordinary')
        ->where('member.nric_masked', '900101-14-****')
        ->where('member.mobile_masked', fn ($v) => ! str_contains($v, '3456')));
});
