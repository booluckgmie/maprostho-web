<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Post;
use App\Models\Registration;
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

        return Inertia::render('Dashboard', [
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
            'isStaff' => $user->isActive() && $user->hasAnyRole(\App\Models\User::STAFF_ROLES),
        ]);
    }
}
