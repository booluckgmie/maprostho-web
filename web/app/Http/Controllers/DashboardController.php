<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Post;
use App\Models\Registration;
use App\Models\User;
use App\Services\DashboardStats;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Member dashboard: own record only. Identifiers are masked; nothing here reveals another member's data. */
class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $profile = $user->profile;
        $membership = $user->memberships()->current()->latest('period_end')->first()
            ?? $user->memberships()->latest('period_end')->first();

        $isStaff = $user->isActive() && $user->hasAnyRole(User::STAFF_ROLES);

        return Inertia::render('Dashboard', [
            'stats' => $isStaff ? $this->stats($user) : null,
            'member' => [
                'name' => $user->name,
                'email' => $user->email,
                'status' => $user->status,
                'member_type' => $profile?->member_type,
                'mdc_no' => $profile?->mdc_no,
                'nric_masked' => $profile?->maskedNric(),
                'mobile_masked' => $profile?->maskedMobile(),
                'joined_on' => $profile?->joined_on?->toDateString(),
                'renewal_due_on' => $profile?->renewal_due_on?->toDateString(),
            ],
            'membership' => $membership ? [
                'status' => $membership->status,
                'period_start' => $membership->period_start?->toDateString(),
                'period_end' => $membership->period_end?->toDateString(),
            ] : null,
            'registrations' => Registration::with('conference:id,name')
                ->where('user_id', $user->id)->latest()->limit(5)->get()
                ->map(fn ($r) => [
                    'id' => $r->id, 'conference' => $r->conference?->name, 'status' => $r->status,
                    'amount' => $r->amount_cents === null ? null : number_format($r->amount_cents / 100, 2, '.', ''),
                ]),
            'payments' => $user->payments()->latest()->limit(5)->get()
                ->map(fn ($p) => [
                    'id' => $p->id, 'status' => $p->status, 'amount' => $p->amountFormatted(),
                    'date' => ($p->paid_at ?? $p->created_at)?->toDateString(),
                ]),
            'news' => Post::published()->latest('published_at')->limit(3)->get(['title', 'slug', 'published_at']),
            'events' => Event::published()->upcoming()->limit(3)->get(['title', 'slug', 'starts_on']),
            'isStaff' => $isStaff,
        ]);
    }

    /** Association-wide aggregates for staff, each block gated by the matching permission. Counts and sums only. */
    private function stats(User $user): array
    {
        $s = app(DashboardStats::class);
        $out = ['content' => $s->content()];

        if ($user->can('members.view')) {
            $out['members'] = $s->members();
            $out['byCategory'] = $s->membersByCategory();
            $out['signups'] = $s->signupsByMonth();
            $out['recentMembers'] = $s->recentMembers(5);
        }
        if ($user->can('payments.view')) {
            $p = $s->payments();
            $out['payments'] = [
                'paid_year' => number_format($p['paid_cents_year'] / 100, 2),
                'paid_month' => number_format($p['paid_cents_month'] / 100, 2),
                'paid_count_year' => $p['paid_count_year'],
                'pending' => $p['pending'],
                'failed' => $p['failed'],
            ];
            $out['revenue'] = $s->revenueByMonth();
        }
        if ($user->can('registrations.view')) {
            $r = $s->registrations();
            $out['registrations'] = ['total' => $r['total'], 'paid' => $r['paid'], 'pending' => $r['pending']];
            $out['byConference'] = $s->registrationsByConference();
        }

        return $out;
    }
}
