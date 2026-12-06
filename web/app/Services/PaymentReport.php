<?php

namespace App\Services;

use App\Models\Payment;

/** Paid money per calendar month with a running (cumulative) total up to that month. Amounts are in cents. */
class PaymentReport
{
    /**
     * @return list<array{month: string, count: int, unrecorded: int, cents: int, cumulative_cents: int}> oldest month first
     */
    public function monthly(?int $year = null): array
    {
        $buckets = [];
        $query = Payment::where('status', Payment::PAID)->whereNotNull('paid_at')->orderBy('paid_at');
        // Cumulative always starts from the very first payment, even when one year is shown.
        foreach ($query->cursor() as $p) {
            $key = $p->paid_at->format('Y-m');
            $buckets[$key] ??= ['month' => $key, 'count' => 0, 'unrecorded' => 0, 'cents' => 0, 'cumulative_cents' => 0];
            $buckets[$key]['count']++;
            $p->amount_cents === null ? $buckets[$key]['unrecorded']++ : $buckets[$key]['cents'] += $p->amount_cents;
        }

        // Fill empty months so the series has no gaps.
        if ($buckets) {
            $cursor = \Carbon\CarbonImmutable::createFromFormat('Y-m-d', array_key_first($buckets).'-01');
            $end = now()->startOfMonth()->toImmutable();
            for (; $cursor <= $end; $cursor = $cursor->addMonth()) {
                $buckets[$cursor->format('Y-m')] ??= ['month' => $cursor->format('Y-m'), 'count' => 0, 'unrecorded' => 0, 'cents' => 0, 'cumulative_cents' => 0];
            }
            ksort($buckets);
        }

        $running = 0;
        foreach ($buckets as &$b) {
            $running += $b['cents'];
            $b['cumulative_cents'] = $running;
        }
        unset($b);

        $rows = array_values($buckets);

        return $year ? array_values(array_filter($rows, fn ($r) => str_starts_with($r['month'], (string) $year))) : $rows;
    }
}
