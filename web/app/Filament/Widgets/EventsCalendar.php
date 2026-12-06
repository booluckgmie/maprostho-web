<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Events\EventResource;
use App\Models\Event;
use Carbon\CarbonImmutable;
use Filament\Widgets\Widget;

/**
 * Month calendar + "upcoming events" list, shown above the events table.
 * Placed on the Events list page only (not auto-discovered onto the dashboard).
 */
class EventsCalendar extends Widget
{
    protected static bool $isDiscovered = false;

    protected string $view = 'filament.widgets.events-calendar';

    protected int | string | array $columnSpan = 'full';

    public int $year;

    public int $month;

    public function mount(): void
    {
        $this->year = now()->year;
        $this->month = now()->month;
    }

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('content.view');
    }

    public function previousMonth(): void
    {
        $this->shift(-1);
    }

    public function nextMonth(): void
    {
        $this->shift(1);
    }

    public function today(): void
    {
        $this->mount();
    }

    private function shift(int $by): void
    {
        $d = CarbonImmutable::create($this->year, $this->month, 1)->addMonths($by);
        $this->year = $d->year;
        $this->month = $d->month;
    }

    protected function getViewData(): array
    {
        $first = CarbonImmutable::create($this->year, $this->month, 1);
        $gridStart = $first->startOfWeek(CarbonImmutable::MONDAY);
        $gridEnd = $first->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);

        // Events that overlap the visible grid (multi-day events appear on each of their days).
        $events = Event::query()
            ->whereNotNull('starts_on')
            ->where('starts_on', '<=', $gridEnd->toDateString())
            ->where(fn ($q) => $q->where('ends_on', '>=', $gridStart->toDateString())->orWhere(fn ($q) => $q->whereNull('ends_on')->where('starts_on', '>=', $gridStart->toDateString())))
            ->orderBy('starts_on')->get(['id', 'title', 'slug', 'venue', 'starts_on', 'ends_on', 'status']);

        $weeks = [];
        for ($day = $gridStart; $day <= $gridEnd; $day = $day->addDay()) {
            $dayEvents = $events->filter(fn (Event $e) => $day->betweenIncluded($e->starts_on, $e->ends_on ?? $e->starts_on))
                ->map(fn (Event $e) => ['title' => $e->title, 'draft' => $e->status !== 'published', 'url' => EventResource::getUrl('view', ['record' => $e])])
                ->values()->all();
            $weeks[(int) floor($gridStart->diffInDays($day) / 7)][] = [
                'day' => $day->day, 'inMonth' => $day->month === $first->month, 'today' => $day->isToday(), 'events' => $dayEvents,
            ];
        }

        $upcoming = Event::query()->where('status', 'published')->whereNotNull('starts_on')
            ->where('starts_on', '>=', now()->toDateString())->orderBy('starts_on')->limit(5)
            ->get(['id', 'title', 'slug', 'venue', 'starts_on'])
            ->map(fn (Event $e) => [
                'title' => $e->title, 'venue' => $e->venue, 'day' => $e->starts_on->format('d'), 'mon' => $e->starts_on->format('M'),
                'url' => EventResource::getUrl('view', ['record' => $e]),
            ]);

        $listTitle = 'Upcoming events';
        if ($upcoming->isEmpty()) {
            // Nothing scheduled ahead: show the most recent published events instead so the card is never blank.
            $listTitle = 'Latest events';
            $upcoming = Event::query()->where('status', 'published')->whereNotNull('starts_on')
                ->orderByDesc('starts_on')->limit(5)->get(['id', 'title', 'slug', 'venue', 'starts_on'])
                ->map(fn (Event $e) => [
                    'title' => $e->title, 'venue' => $e->venue, 'day' => $e->starts_on->format('d'), 'mon' => $e->starts_on->format('M y'),
                    'url' => EventResource::getUrl('view', ['record' => $e]),
                ]);
        }

        return ['monthLabel' => $first->format('F Y'), 'weeks' => $weeks, 'upcoming' => $upcoming, 'listTitle' => $listTitle];
    }
}
