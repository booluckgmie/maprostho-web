<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(fn () => $this->seed(RolePermissionSeeder::class));

test('staff signing in through the member login are not signed in and are sent to the 2FA admin login', function (string $role) {
    $staff = User::factory()->create()->assignRole($role);

    // plain form post
    $this->post('/login', ['email' => $staff->email, 'password' => 'password'])->assertRedirect(url('/admin/login'));
    $this->assertGuest();
    $this->get('/admin')->assertRedirect('/admin/login');

    // the real login form posts through Inertia: it must get a full-page "location" response
    $this->withHeaders(['X-Inertia' => 'true'])
        ->post('/login', ['email' => $staff->email, 'password' => 'password'])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', url('/admin/login'));
    $this->assertGuest();
})->with(['super_admin', 'admin', 'membership_officer', 'treasurer', 'editor']);

test('members still sign in through the member login', function () {
    $member = User::factory()->create()->assignRole('member');

    $this->post('/login', ['email' => $member->email, 'password' => 'password'])->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($member);
});
