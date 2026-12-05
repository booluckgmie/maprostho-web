<?php

use App\Filament\Resources\MemberProfiles\Pages\ViewMemberProfile;
use App\Models\AuditLog;
use App\Models\MemberProfile;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(fn () => $this->seed(RolePermissionSeeder::class));

function staff(string $role): User
{
    return User::factory()->create()->assignRole($role);
}

test('members and guests cannot enter the admin panel', function () {
    $this->get('/admin')->assertRedirect('/admin/login');

    $member = User::factory()->create()->assignRole('member');
    $this->actingAs($member)->get('/admin')->assertForbidden();
});

test('pending or suspended staff cannot enter the admin panel', function () {
    $this->actingAs(User::factory()->pending()->create()->assignRole('admin'))->get('/admin')->assertForbidden();
    $this->actingAs(User::factory()->suspended()->create()->assignRole('admin'))->get('/admin')->assertForbidden();
});

test('editor cannot see member records', function () {
    $editor = staff('editor');

    expect($editor->can('viewAny', MemberProfile::class))->toBeFalse()
        ->and($editor->can('viewAny', Post::class))->toBeTrue();
});

test('nric is masked without reveal-pii and reveal is audited with it', function () {
    $profile = MemberProfile::factory()->create(['nric' => '900101-14-5678']);

    // treasurer: may view members, may not reveal
    $this->actingAs(staff('treasurer'));
    Livewire::test(ViewMemberProfile::class, ['record' => $profile->getRouteKey()])
        ->assertSee('5678')
        ->assertDontSee('900101-14-5678');
    expect(AuditLog::where('action', 'pii.revealed')->count())->toBe(0);

    // membership officer: can reveal, and it is written to the audit log
    $this->actingAs(staff('membership_officer'));
    Livewire::test(ViewMemberProfile::class, ['record' => $profile->getRouteKey()])
        ->assertSee('900101-14-5678');
    expect(AuditLog::where('action', 'pii.revealed')->count())->toBeGreaterThan(0);
});
