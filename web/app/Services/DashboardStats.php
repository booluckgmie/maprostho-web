<?php

namespace App\Services;

use App\Models\Conference;
use App\Models\Event;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\Post;
use App\Models\Registration;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Aggregate numbers for the dashboards, straight from the database.
 * Counts and sums only: nothing here returns a name, NRIC, phone or e-mail.
 * Callers decide who may see which block (members / payments / registrations permissions).
 */
final class DashboardStats
{
    /** Members = every account that is not a staff account (sign-ups start without a profile). */
    private function memberQuery()
    {
        return User::query()->whereDoesntHave('roles', fn ($q) => $q->whereIn('name', User::STAFF_ROLES));
    }

    /** @return array{total:int, active:int, pending:int, suspended:int, lapsed:int, new_this_month:int, expiring_30d:int, expired:int} */
    public function members(): array
    {
        $byStatus = $this->memberQuery()->select('status', DB::raw('count(*) as n'))->groupBy('status')->pluck('n', 'status');
        $today = now()->toDateString();

        return [
            'total' => (int) $byStatus->sum(),
            'active' => (int) ($byStatus[User::STATUS_ACTIVE] ?? 0),
            'pending' => (int) ($byStatus[User::STATUS_PENDING] ?? 0),
            'suspended' => (int) ($byStatus[User::STATUS_SUSPENDED] ?? 0),
            'lapsed' => (int) ($byStatus[User::STATUS_LAPSED] ?? 0),
            'new_this_month' => $this->memberQuery()->where('created_at', '>=', now()->startOfMonth())->count(),
            'expiring_30d' => Membership::where('status', 'active')->whereBetween('period_end', [$today, now()->addDays(30)->toDateString()])->count(),
            'expired' => Membership::where('period_end', '<', $today)->whereNotIn('status', ['cancelled'])->count(),
        ];
    }

    /**
     * The newest members, by join date (falls back to account creation). Name, category, status and date only:
     * no NRIC, phone or e-mail.
     * @return list<array{id:int, name:string, member_type:?string, status:string, joined_on:string}>
     */
    public function recentMembers(int $limit = 5): array
    {
        return $this->memberQuery()
            ->leftJoin('member_profiles as mp', 'mp.user_id', '=', 'users.id')
            ->select('users.id', 'users.name', 'users.status', 'mp.member_type', DB::raw('coalesce(mp.joined_on, users.created_at) as joined'))
            ->orderByDesc('joined')->orderByDesc('users.id')
            ->limit($limit)->get()
            ->map(fn ($u) => [
                'id' => (int) $u->id, 'name' => (string) $u->name, 'member_type' => $u->member_type,
                'status' => (string) $u->status, 'joined_on' => CarbonImmutable::parse($u->joined)->toDateString(),
            ])->all();
    }

    /** @return array<string,int> member_type => count (blank types grouped as "Unspecified") */
    public function membersByCategory(): array
    {
        return DB::table('member_profiles')
            ->selectRaw("coalesce(nullif(member_type, ''), 'Unspecified') as category, count(*) as n")
            ->groupBy('category')->orderByDesc('n')->pluck('n', 'category')
            ->map(fn ($n) => (int) $n)->all();
    }

    /** @return array{labels: list<string>, values: list<int>} sign-ups per month, oldest first */
    public function signupsByMonth(int $months = 12): array
    {
        return $this->monthly($this->memberQuery(), 'created_at', $months);
    }

    /** @return array{paid_cents_year:int, paid_cents_month:int, pending:int, failed:int, paid_count_year:int} */
    public function payments(): array
    {
        $paid = Payment::where('status', Payment::PAID);

        return [
            'paid_cents_year' => (int) (clone $paid)->whereYear('paid_at', now()->year)->sum('amount_cents'),
            'paid_cents_month' => (int) (clone $paid)->where('paid_at', '>=', now()->startOfMonth())->sum('amount_cents'),
            'paid_count_year' => (clone $paid)->whereYear('paid_at', now()->year)->count(),
            'pending' => Payment::where('status', Payment::PENDING)->count(),
            'failed' => Payment::where('status', Payment::FAILED)->count(),
        ];
    }

    /** @return array{labels: list<string>, values: list<float>} paid revenue (RM) per month */
    public function revenueByMonth(int $months = 12): array
    {
        $start = now()->startOfMonth()->subMonths($months - 1);
        $rows = Payment::where('status', Payment::PAID)->where('paid_at', '>=', $start)->get(['paid_at', 'amount_cents']);
        $buckets = $this->emptyBuckets($months);
        foreach ($rows as $p) {
            $key = $p->paid_at->format('Y-m');
            if (isset($buckets[$key])) {
                $buckets[$key] += $p->amount_cents;
            }
        }

        return ['labels' => $this->labels($buckets), 'values' => array_values(array_map(fn ($c) => round($c / 100, 2), $buckets))];
    }

    /** @return array{total:int, paid:int, pending:int, revenue_cents:int} across all conferences */
    public function registrations(): array
    {
        return [
            'total' => Registration::count(),
            'paid' => Registration::where('status', 'paid')->count(),
            'pending' => Registration::where('status', 'pending')->count(),
            'revenue_cents' => (int) Registration::where('status', 'paid')->sum('amount_cents'),
        ];
    }

    /** @return array{labels: list<string>, paid: list<int>, pending: list<int>} registrations per conference, oldest year first */
    public function registrationsByConference(int $limit = 6): array
    {
        $conferences = Conference::orderByDesc('year')->limit($limit)->get(['id', 'name', 'year'])->sortBy('year')->values();
        $counts = Registration::whereIn('conference_id', $conferences->pluck('id'))
            ->select('conference_id', 'status', DB::raw('count(*) as n'))->groupBy('conference_id', 'status')->get();

        return [
            'labels' => $conferences->map(fn ($c) => (string) $c->year)->all(),
            'paid' => $conferences->map(fn ($c) => (int) $counts->where('conference_id', $c->id)->where('status', 'paid')->sum('n'))->all(),
            'pending' => $conferences->map(fn ($c) => (int) $counts->where('conference_id', $c->id)->where('status', 'pending')->sum('n'))->all(),
        ];
    }

    /** @return array{published_posts:int, upcoming_events:int, open_conferences:int} */
    public function content(): array
    {
        return [
            'published_posts' => Post::published()->count(),
            'upcoming_events' => Event::published()->upcoming()->count(),
            'open_conferences' => Conference::where('status', 'open')->get()->filter(fn (Conference $c) => $c->isOpen())->count(),
        ];
    }

    /** @return array{labels: list<string>, values: list<int>} */
    private function monthly($query, string $column, int $months): array
    {
        $start = now()->startOfMonth()->subMonths($months - 1);
        $buckets = $this->emptyBuckets($months);
        foreach ($query->where($column, '>=', $start)->pluck($column) as $at) {
            $key = CarbonImmutable::parse($at)->format('Y-m');
            if (isset($buckets[$key])) {
                $buckets[$key]++;
            }
        }

        return ['labels' => $this->labels($buckets), 'values' => array_values($buckets)];
    }

    /** @return array<string,int> */
    private function emptyBuckets(int $months): array
    {
        $out = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $out[now()->startOfMonth()->subMonths($i)->format('Y-m')] = 0;
        }

        return $out;
    }

    /** @param array<string,mixed> $buckets @return list<string> */
    private function labels(array $buckets): array
    {
        return array_map(fn ($k) => CarbonImmutable::createFromFormat('Y-m', $k)->format('M y'), array_keys($buckets));
    }
}
