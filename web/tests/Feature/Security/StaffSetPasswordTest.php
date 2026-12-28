<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

beforeEach(fn () => collect(User::STAFF_ROLES)->each(fn ($r) => Role::findOrCreate($r, 'web')));

it('creates a super admin with a hidden password prompt', function () {
    $this->artisan('staff:set-password', ['email' => 'boss@example.test'])
        ->expectsQuestion('New password (typing is hidden)', 'a-long-safe-pass-1')
        ->expectsQuestion('Type it again', 'a-long-safe-pass-1')
        ->assertSuccessful();

    $u = User::where('email', 'boss@example.test')->firstOrFail();
    expect($u->hasRole('super_admin'))->toBeTrue()
        ->and($u->isActive())->toBeTrue()
        ->and(Hash::check('a-long-safe-pass-1', $u->password))->toBeTrue()
        ->and($u->canAccessPanel(Filament\Facades\Filament::getPanel('admin')))->toBeTrue();
});

it('resets a locked staff account and can clear 2fa', function () {
    $u = User::factory()->create(['email' => 'ed@example.test', 'status' => 'suspended', 'locked_until' => now()->addHour(), 'failed_login_count' => 5, 'app_authentication_secret' => 'x']);
    $u->assignRole('editor');

    $this->artisan('staff:set-password', ['email' => 'ed@example.test', '--clear-2fa' => true])
        ->expectsQuestion('New password (typing is hidden)', 'another-long-pass-2')
        ->expectsQuestion('Type it again', 'another-long-pass-2')
        ->assertSuccessful();

    $u->refresh();
    expect($u->isActive())->toBeTrue()->and($u->isLocked())->toBeFalse()->and($u->failed_login_count)->toBe(0)
        ->and($u->app_authentication_secret)->toBeNull()->and($u->hasRole('editor'))->toBeTrue();
});

it('refuses a mismatch, a short password, and turning a member into staff by accident', function () {
    User::factory()->create(['email' => 'member@example.test'])->assignRole(Role::findOrCreate('member', 'web'));

    $this->artisan('staff:set-password', ['email' => 'new@example.test'])
        ->expectsQuestion('New password (typing is hidden)', 'short')->assertFailed();
    $this->artisan('staff:set-password', ['email' => 'new@example.test'])
        ->expectsQuestion('New password (typing is hidden)', 'a-long-safe-pass-1')
        ->expectsQuestion('Type it again', 'different-long-pass-9')->assertFailed();
    $this->artisan('staff:set-password', ['email' => 'member@example.test'])->assertFailed();

    expect(User::where('email', 'new@example.test')->exists())->toBeFalse();
});

it('reads the password from a single-use file for cron and deletes it', function () {
    $f = tempnam(sys_get_temp_dir(), 'pw');
    file_put_contents($f, "a-long-safe-pass-1\n");

    $this->artisan('staff:set-password', ['email' => 'cron@example.test', '--password-file' => $f])->assertSuccessful();

    expect(file_exists($f))->toBeFalse()
        ->and(Hash::check('a-long-safe-pass-1', User::where('email', 'cron@example.test')->firstOrFail()->password))->toBeTrue();
});

it('deletes the file and changes nothing when the password is too short', function () {
    $f = tempnam(sys_get_temp_dir(), 'pw');
    file_put_contents($f, 'short');

    $this->artisan('staff:set-password', ['email' => 'cron2@example.test', '--password-file' => $f])->assertFailed();

    expect(file_exists($f))->toBeFalse()->and(User::where('email', 'cron2@example.test')->exists())->toBeFalse();
});
