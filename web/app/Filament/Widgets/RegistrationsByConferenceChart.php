<?php

namespace App\Filament\Widgets;

use App\Services\DashboardStats;
use Filament\Widgets\ChartWidget;

class RegistrationsByConferenceChart extends ChartWidget
{
    protected static ?int $sort = 6;

    protected ?string $heading = 'Registrations per conference';

    protected ?string $maxHeight = '260px';

    protected int | string | array $columnSpan = 1;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('registrations.view');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $s = app(DashboardStats::class);
        $d = $s->registrationsByConference();
        return [
            'datasets' => [
                ['label' => 'Paid', 'data' => $d['paid'], 'backgroundColor' => '#3fb248'],
                ['label' => 'Pending', 'data' => $d['pending'], 'backgroundColor' => '#f59e0b'],
            ],
            'labels' => $d['labels'],
        ];
    }
}
