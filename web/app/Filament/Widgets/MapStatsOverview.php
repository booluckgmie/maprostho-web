<?php

namespace App\Filament\Widgets;

use App\Services\DashboardStats;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Headline numbers, read live from the database. Each block is shown only to staff who may see that area. */
class MapStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->canAny(['members.view', 'payments.view', 'registrations.view']);
    }

    protected function getStats(): array
    {
        $s = app(DashboardStats::class);
        $user = auth()->user();
        $stats = [];

        if ($user->can('members.view')) {
            $m = $s->members();
            $stats[] = Stat::make('Members', number_format($m['total']))->description("{$m['active']} active · {$m['pending']} pending")->color('primary');
            $stats[] = Stat::make('New this month', number_format($m['new_this_month']))->description('sign-ups since the 1st')->color('success');
            $stats[] = Stat::make('Expiring in 30 days', number_format($m['expiring_30d']))->description("{$m['expired']} already expired")->color($m['expiring_30d'] > 0 ? 'warning' : 'gray');
        }

        if ($user->can('payments.view')) {
            $p = $s->payments();
            $stats[] = Stat::make('Paid this year (RM)', number_format($p['paid_cents_year'] / 100, 2))->description('RM '.number_format($p['paid_cents_month'] / 100, 2)." this month · {$p['paid_count_year']} payments")->color('success');
            $stats[] = Stat::make('Payments to follow up', number_format($p['pending'] + $p['failed']))->description("{$p['pending']} pending · {$p['failed']} failed")->color(($p['pending'] + $p['failed']) > 0 ? 'warning' : 'gray');
        }

        if ($user->can('registrations.view')) {
            $r = $s->registrations();
            $stats[] = Stat::make('Conference registrations', number_format($r['total']))->description("{$r['paid']} paid · {$r['pending']} pending")->color('primary');
        }

        return $stats;
    }
}
