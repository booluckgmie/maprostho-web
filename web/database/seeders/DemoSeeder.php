<?php

namespace Database\Seeders;

use App\Models\Conference;
use App\Models\Event;
use App\Models\FeeCategory;
use App\Models\MemberProfile;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\Post;
use App\Models\Qualification;
use App\Models\Registration;
use App\Models\RegistrationAttendee;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * SYNTHETIC demo data for LOCAL development only (guarded in DatabaseSeeder).
 * Every name, NRIC, phone and address here is fake. All demo accounts use the password "password".
 */
final class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Staff: one account per role. Admin-panel users are forced to set up 2FA at first login.
        foreach (['super_admin', 'admin', 'membership_officer', 'treasurer', 'editor'] as $role) {
            User::factory()->create(['name' => ucwords(str_replace('_', ' ', $role)), 'email' => "{$role}@demo.test"])
                ->assignRole($role);
        }

        // Members
        $members = User::factory()->count(25)->create();
        foreach ($members as $i => $user) {
            $user->assignRole('member');
            $profile = MemberProfile::factory()->create(['user_id' => $user->id, 'full_name' => $user->name]);
            Qualification::factory()->count(rand(1, 2))->create(['member_profile_id' => $profile->id]);
            $membership = Membership::factory()->create(['user_id' => $user->id]);
            $payment = Payment::factory()->paid()->create([
                'user_id' => $user->id,
                'payable_type' => $membership->getMorphClass(),
                'payable_id' => $membership->id,
            ]);
            $membership->update(['payment_id' => $payment->id]);
        }
        User::factory()->pending()->count(4)->create()->each(
            fn (User $u) => MemberProfile::factory()->create(['user_id' => $u->id, 'full_name' => $u->name])
        );

        // Conferences with fee categories and registrations
        foreach ([2024, 2025, 2026] as $year) {
            $conference = Conference::factory()->create([
                'slug' => "agm-{$year}",
                'year' => $year,
                'name' => "MAP Annual General Meeting & Scientific Conference {$year}",
                'status' => $year === 2026 ? 'open' : 'closed',
            ]);
            $fees = collect([['MAP Member', 15000, true], ['Non-member', 30000, false], ['Student', 8000, false]])
                ->map(fn ($f) => FeeCategory::factory()->create([
                    'conference_id' => $conference->id, 'name' => $f[0], 'amount_cents' => $f[1], 'member_only' => $f[2],
                ]));

            Registration::factory()->count(8)->create([
                'conference_id' => $conference->id,
                'fee_category_id' => fn () => $fees->random()->id,
                'status' => 'paid',
            ])->each(function (Registration $r) {
                if (rand(0, 2) === 0) {
                    RegistrationAttendee::factory()->create(['registration_id' => $r->id]);
                }
            });
        }

        // Content (placeholder text; real news/events arrive through the importer)
        Post::factory()->count(8)->create(['author_id' => User::where('email', 'editor@demo.test')->value('id')]);
        Post::factory()->count(2)->draft()->create();
        Post::factory()->create(['type' => 'announcement', 'title' => 'Welcome to the new MAP website', 'slug' => 'welcome-new-map-website']);
        Event::factory()->count(6)->create();
    }
}
