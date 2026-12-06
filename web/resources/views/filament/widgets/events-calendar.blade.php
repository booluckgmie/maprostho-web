<x-filament-widgets::widget>
    <div style="display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(300px,1fr))">
        {{-- Month calendar. Text colours: #12292d on white 14:1; #0a4a50 on #e9f3f3 9:1; white on #0b6f76 5.9:1 --}}
        <div style="grid-column:span 2;background:#fff;border-radius:14px;box-shadow:0 1px 3px rgba(5,39,43,.12);overflow:hidden;min-width:300px">
            <div style="display:flex;align-items:center;gap:8px;padding:14px 18px;border-bottom:1px solid #e3e8e8">
                <div style="font-size:16px;font-weight:600;color:#0a4a50;flex:1">{{ $monthLabel }}</div>
                <button type="button" wire:click="previousMonth" aria-label="Previous month" style="border:1px solid #c9d3d4;background:#fff;color:#12292d;border-radius:8px;padding:4px 10px;cursor:pointer">&larr;</button>
                <button type="button" wire:click="today" style="border:1px solid #c9d3d4;background:#fff;color:#12292d;border-radius:8px;padding:4px 12px;cursor:pointer;font-size:13px">Today</button>
                <button type="button" wire:click="nextMonth" aria-label="Next month" style="border:1px solid #c9d3d4;background:#fff;color:#12292d;border-radius:8px;padding:4px 10px;cursor:pointer">&rarr;</button>
            </div>
            <div style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));background:#e9f3f3">
                @foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $d)
                    <div style="padding:6px 8px;font-size:12px;font-weight:600;color:#0a4a50;text-align:left">{{ $d }}</div>
                @endforeach
            </div>
            @foreach ($weeks as $week)
                <div style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));border-top:1px solid #e3e8e8">
                    @foreach ($week as $cell)
                        <div style="min-height:78px;padding:4px 6px;border-left:1px solid #eef1f1;background:{{ $cell['inMonth'] ? '#fff' : '#f6f8f8' }}">
                            <div style="font-size:12px;margin-bottom:2px;{{ $cell['today'] ? 'display:inline-block;background:#0b6f76;color:#fff;border-radius:99px;padding:0 7px;font-weight:600' : 'color:'.($cell['inMonth'] ? '#12292d' : '#5c6b6e') }}">{{ $cell['day'] }}</div>
                            @foreach (array_slice($cell['events'], 0, 2) as $ev)
                                <a href="{{ $ev['url'] }}" title="{{ $ev['title'] }}" style="display:block;margin-top:2px;padding:1px 5px;border-radius:5px;font-size:11px;line-height:1.35;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;text-decoration:none;{{ $ev['draft'] ? 'background:#fdecc8;color:#5a3a00' : 'background:#0b6f76;color:#fff' }}">{{ $ev['title'] }}</a>
                            @endforeach
                            @if (count($cell['events']) > 2)
                                <div style="margin-top:2px;font-size:11px;color:#0a4a50;font-weight:600">+{{ count($cell['events']) - 2 }} more</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
            <div style="padding:8px 18px;border-top:1px solid #e3e8e8;font-size:12px;color:#4b5b5e">
                <span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:#0b6f76;margin-right:4px"></span>Published
                <span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:#fdecc8;border:1px solid #d9b45a;margin:0 4px 0 14px"></span>Draft
            </div>
        </div>

        {{-- Upcoming --}}
        <div style="background:#fff;border-radius:14px;box-shadow:0 1px 3px rgba(5,39,43,.12);padding:14px 18px;min-width:260px">
            <div style="font-size:16px;font-weight:600;color:#0a4a50;margin-bottom:10px">{{ $listTitle }}</div>
            @forelse ($upcoming as $e)
                <a href="{{ $e['url'] }}" style="display:flex;gap:12px;align-items:center;padding:8px 0;border-top:1px solid #eef1f1;text-decoration:none">
                    <div style="flex:none;width:46px;text-align:center;border-radius:10px;background:#e9f3f3;padding:4px 0">
                        <div style="font-size:18px;font-weight:700;color:#0a4a50;line-height:1.1">{{ $e['day'] }}</div>
                        <div style="font-size:11px;color:#0a4a50;text-transform:uppercase">{{ $e['mon'] }}</div>
                    </div>
                    <div style="min-width:0">
                        <div style="font-size:14px;font-weight:600;color:#12292d">{{ $e['title'] }}</div>
                        @if ($e['venue'])<div style="font-size:12px;color:#4b5b5e">{{ $e['venue'] }}</div>@endif
                    </div>
                </a>
            @empty
                <div style="font-size:13px;color:#4b5b5e;padding:8px 0">No upcoming published events.</div>
            @endforelse
        </div>
    </div>
</x-filament-widgets::widget>
