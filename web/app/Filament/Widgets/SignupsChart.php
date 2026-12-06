<?php

namespace App\Filament\Widgets;

use App\Services\DashboardStats;
use Filament\Widgets\ChartWidget;

class SignupsChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'New sign-ups, last 12 months';

    protected ?string $maxHeight = '260px';

    protected int | string | array $columnSpan = 1;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('members.view');
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $s = app(DashboardStats::class);
        $d = $s->signupsByMonth();
        return [
            'datasets' => [['label' => 'Sign-ups', 'data' => $d['values'], 'borderColor' => '#1cb3bb', 'backgroundColor' => 'rgba(28,179,187,0.15)', 'fill' => true, 'tension' => 0.3]],
            'labels' => $d['labels'],
        ];
    }
}
