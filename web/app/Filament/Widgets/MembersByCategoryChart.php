<?php

namespace App\Filament\Widgets;

use App\Services\DashboardStats;
use Filament\Widgets\ChartWidget;

class MembersByCategoryChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Members by category';

    protected ?string $maxHeight = '260px';

    protected int | string | array $columnSpan = 1;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('members.view');
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $s = app(DashboardStats::class);
        $rows = $s->membersByCategory();
        return [
            'datasets' => [['data' => array_values($rows), 'backgroundColor' => ['#1cb3bb', '#3fb248', '#0b6f76', '#f59e0b', '#8b5cf6', '#94a3b8']]],
            'labels' => array_keys($rows),
        ];
    }
}
