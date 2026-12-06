<?php

namespace App\Services;

use App\Models\MemberProfile;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Who owes how much for lapsed renewals.
 *
 * A member whose `renewal_due_on` is in the past has missed one renewal period for the due date, plus one more
 * for every full year since. Owed = missed periods x the annual fee for their category (config/membership.php).
 * Members with no renewal date are counted separately: the amount cannot be worked out for them.
 */
class MembershipArrears
{
    /** @return array{fee: int, years: int, owed: int} */
    public static function owed(?string $type, ?\DateTimeInterface $due, ?CarbonImmutable $today = null): array
    {
        $fee = (int) (config('membership.annual_fees')[strtolower((string) $type)] ?? 0);
        if ($fee === 0 || $due === null) {
            return ['fee' => $fee, 'years' => 0, 'owed' => 0];
        }
        $today ??= CarbonImmutable::today();
        $due = CarbonImmutable::instance($due)->startOfDay();
        if (! $due->lt($today)) {
            return ['fee' => $fee, 'years' => 0, 'owed' => 0];
        }
        $years = (int) $due->diffInYears($today) + 1;

        return ['fee' => $fee, 'years' => $years, 'owed' => $years * $fee];
    }

    /** @return Collection<int, array{id: int, name: string, email: ?string, category: string, status: string, due: string, years: int, fee: int, owed: int}> oldest due date first */
    public function rows(): Collection
    {
        $today = CarbonImmutable::today();

        return MemberProfile::query()->with('user:id,name,email,status')
            ->whereNotNull('renewal_due_on')->whereDate('renewal_due_on', '<', $today->toDateString())
            ->orderBy('renewal_due_on')->get()
            ->map(function (MemberProfile $p) use ($today) {
                $o = self::owed($p->member_type, $p->renewal_due_on, $today);

                return $o['owed'] === 0 ? null : [
                    'id' => $p->id,
                    'name' => (string) ($p->full_name ?: $p->user?->name),
                    'email' => $p->user?->email,
                    'category' => (string) $p->member_type,
                    'status' => (string) ($p->user?->status ?? ''),
                    'due' => $p->renewal_due_on->toDateString(),
                    'years' => $o['years'], 'fee' => $o['fee'], 'owed' => $o['owed'],
                ];
            })->filter()->values();
    }

    /** @return array{members: int, total: int, no_date: int, by_years: array<int, array{years: string, members: int, total: int}>, by_category: array<string, array{members: int, total: int}>} */
    public function summary(): array
    {
        $rows = $this->rows();
        $byYears = [];
        foreach ([[1, 1, '1 year'], [2, 2, '2 years'], [3, 4, '3-4 years'], [5, 999, '5+ years']] as [$lo, $hi, $label]) {
            $set = $rows->filter(fn ($r) => $r['years'] >= $lo && $r['years'] <= $hi);
            $byYears[] = ['years' => $label, 'members' => $set->count(), 'total' => $set->sum('owed')];
        }
        $byCategory = $rows->groupBy('category')->map(fn ($g) => ['members' => $g->count(), 'total' => $g->sum('owed')])->all();

        $payable = array_keys(array_filter(config('membership.annual_fees')));

        return [
            'members' => $rows->count(),
            'total' => (int) $rows->sum('owed'),
            'no_date' => MemberProfile::whereNull('renewal_due_on')->whereIn('member_type', $payable)->count(),
            'by_years' => $byYears,
            'by_category' => $byCategory,
        ];
    }
}
