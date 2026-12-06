<?php

use App\Http\Middleware\DevAutoLoginAdmin;
use App\Models\User;

test('the bypass is off by default', function () {
    expect(DevAutoLoginAdmin::enabled())->toBeFalse();
    $this->get('/admin')->assertRedirect(); // sent to login
    $this->assertGuest();
});

test('the flag alone does nothing outside the local environment', function () {
    config(['app.admin_dev_bypass' => true]);
    expect(app()->environment('local'))->toBeFalse(); // tests run as "testing"
    expect(DevAutoLoginAdmin::enabled())->toBeFalse();

    User::factory()->create(['email' => DevAutoLoginAdmin::DEMO_EMAIL]);
    $this->get('/admin')->assertRedirect();
    $this->assertGuest();
});

test('in local with the flag on, the demo super admin is signed in and nobody is created', function () {
    app()->detectEnvironment(fn () => 'local');
    config(['app.admin_dev_bypass' => true]);
    $demo = User::factory()->create(['email' => DevAutoLoginAdmin::DEMO_EMAIL]);
    $before = User::count();

    $this->get('/admin');

    $this->assertAuthenticatedAs($demo);
    expect(User::count())->toBe($before);
});

test('with the flag on but no demo account, nothing is created or logged in', function () {
    app()->detectEnvironment(fn () => 'local');
    config(['app.admin_dev_bypass' => true]);

    $this->get('/admin');

    $this->assertGuest();
    expect(User::count())->toBe(0);
});
