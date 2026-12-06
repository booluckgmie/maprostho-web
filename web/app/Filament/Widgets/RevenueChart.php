<?php

namespace App\Filament\Widgets;

use App\Services\DashboardStats;
use Filament\Widgets\ChartWidget;

class RevenueChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected ?string $heading = 'Paid revenue (RM), last 12 months';

    protected ?string $maxHeight = '260px';

    protected int | string | array $columnSpan = 1;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('payments.view');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $s = app(DashboardStats::class);
        $d = $s->revenueByMonth();
        return [
            'datasets' => [['label' => 'RM', 'data' => $d['values'], 'backgroundColor' => '#3fb248']],
            'labels' => $d['labels'],
        ];
    }
}
