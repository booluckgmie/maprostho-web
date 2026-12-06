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

test('a membership officer cannot escalate to super_admin or modify staff accounts', function () {
    $officer = staff('membership_officer');
    $member = User::factory()->create()->assignRole('member');

    // cannot touch staff accounts at all (including their own)
    expect($officer->can('update', $officer))->toBeFalse()
        ->and($officer->can('forceDelete', staff('admin')))->toBeFalse()
        ->and($officer->can('update', $member))->toBeTrue();

    // cannot grant a role through the edit form, even by submitting the field anyway
    $this->actingAs($officer);
    Livewire::test(\App\Filament\Resources\Users\Pages\EditUser::class, ['record' => $member->getKey()])
        ->set('data.roles', [\Spatie\Permission\Models\Role::findByName('super_admin')->id])
        ->call('save');

    expect($member->fresh()->hasRole('super_admin'))->toBeFalse();
});

test('revealing on the edit form is audited too', function () {
    $profile = MemberProfile::factory()->create(['nric' => '900101-14-5678']);

    $this->actingAs(staff('membership_officer'));
    Livewire::test(\App\Filament\Resources\MemberProfiles\Pages\EditMemberProfile::class, ['record' => $profile->getRouteKey()])
        ->assertFormSet(['nric' => '900101-14-5678']);

    expect(AuditLog::where('action', 'pii.revealed')->count())->toBeGreaterThan(0);
});

test('nric is masked without reveal-pii and reveal is audited with it', function () {
    $profile = MemberProfile::factory()->create(['nric' => '900101-14-5678']);

    // treasurer: may view members, may not reveal
    $this->actingAs(staff('treasurer'));
    Livewire::test(ViewMemberProfile::class, ['record' => $profile->getRouteKey()])
        ->assertSee('900101-14-****')
        ->assertDontSee('5678')
        ->assertDontSee('900101-14-5678');
    expect(AuditLog::where('action', 'pii.revealed')->count())->toBe(0);

    // membership officer: can reveal, and it is written to the audit log
    $this->actingAs(staff('membership_officer'));
    Livewire::test(ViewMemberProfile::class, ['record' => $profile->getRouteKey()])
        ->assertSee('900101-14-5678');
    expect(AuditLog::where('action', 'pii.revealed')->count())->toBeGreaterThan(0);
});
