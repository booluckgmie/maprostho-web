<x-filament-panels::page>
    @php
        $rm = fn ($n) => 'RM '.number_format($n, 0);
        $rm2 = fn ($c) => 'RM '.number_format($c / 100, 2);
        $card = 'background:#fff;border-radius:14px;box-shadow:0 1px 3px rgba(5,39,43,.12);padding:16px 18px';
        $th = 'text-align:left;padding:8px 10px;font-size:12px;font-weight:600;color:#0a4a50;background:#e9f3f3';
        $td = 'padding:8px 10px;font-size:14px;color:#12292d;border-top:1px solid #eef1f1';
    @endphp

    {{-- Colours: #12292d on white 14:1; #0a4a50 on #e9f3f3 9:1; #8a1c1c on white 8:1 --}}
    <div style="display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr))">
        <div style="{{ $card }}">
            <div style="font-size:13px;color:#4b5b5e">Unpaid renewals (estimated)</div>
            <div style="font-size:30px;font-weight:700;color:#8a1c1c">{{ $rm($arrears['total']) }}</div>
            <div style="font-size:13px;color:#4b5b5e">owed by {{ number_format($arrears['members']) }} members</div>
        </div>
        @foreach ($arrears['by_category'] as $cat => $c)
            <div style="{{ $card }}">
                <div style="font-size:13px;color:#4b5b5e">{{ ucfirst($cat) }}</div>
                <div style="font-size:26px;font-weight:700;color:#0a4a50">{{ $rm($c['total']) }}</div>
                <div style="font-size:13px;color:#4b5b5e">{{ number_format($c['members']) }} members</div>
            </div>
        @endforeach
        <div style="{{ $card }}">
            <div style="font-size:13px;color:#4b5b5e">No renewal date on file</div>
            <div style="font-size:26px;font-weight:700;color:#12292d">{{ number_format($arrears['no_date']) }}</div>
            <div style="font-size:13px;color:#4b5b5e">cannot be calculated</div>
        </div>
    </div>

    <div style="display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(340px,1fr))">
        <div style="{{ $card }}">
            <div style="font-size:16px;font-weight:600;color:#0a4a50;margin-bottom:8px">Arrears by years overdue</div>
            <table style="width:100%;border-collapse:collapse">
                <thead><tr><th style="{{ $th }}">Overdue</th><th style="{{ $th }}">Members</th><th style="{{ $th }};text-align:right">Amount owed</th></tr></thead>
                <tbody>
                    @foreach ($arrears['by_years'] as $y)
                        <tr><td style="{{ $td }}">{{ $y['years'] }}</td><td style="{{ $td }}">{{ number_format($y['members']) }}</td><td style="{{ $td }};text-align:right;font-weight:600">{{ $rm($y['total']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            <p style="font-size:12px;color:#4b5b5e;margin-top:8px">Owed = missed renewals x annual fee (Student RM 30, Ordinary and Associate RM 80). Life members are excluded. Confirm the fees with MAP.</p>
        </div>

        <div style="{{ $card }}">
            <div style="font-size:16px;font-weight:600;color:#0a4a50;margin-bottom:8px">Largest balances</div>
            <table style="width:100%;border-collapse:collapse">
                <thead><tr><th style="{{ $th }}">Member</th><th style="{{ $th }}">Years</th><th style="{{ $th }};text-align:right">Owed</th></tr></thead>
                <tbody>
                    @forelse ($top as $r)
                        <tr><td style="{{ $td }}">{{ $r['name'] }}<div style="font-size:12px;color:#4b5b5e">{{ ucfirst($r['category']) }} · due {{ \Carbon\Carbon::parse($r['due'])->format('d M Y') }}</div></td><td style="{{ $td }}">{{ $r['years'] }}</td><td style="{{ $td }};text-align:right;font-weight:600">{{ $rm($r['owed']) }}</td></tr>
                    @empty
                        <tr><td colspan="3" style="{{ $td }}">No overdue renewals.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div style="{{ $card }}">
        <div style="font-size:16px;font-weight:600;color:#0a4a50;margin-bottom:8px">Income by month (latest 24) with cumulative total to date</div>
        <table style="width:100%;border-collapse:collapse">
            <thead><tr><th style="{{ $th }}">Month</th><th style="{{ $th }}">Paid payments</th><th style="{{ $th }};text-align:right">Income</th><th style="{{ $th }};text-align:right">Cumulative</th></tr></thead>
            <tbody>
                @forelse ($monthly as $m)
                    <tr>
                        <td style="{{ $td }}">{{ \Carbon\Carbon::createFromFormat('Y-m', $m['month'])->format('M Y') }}</td>
                        <td style="{{ $td }}">{{ $m['count'] }}@if ($m['unrecorded']) <span style="font-size:12px;color:#4b5b5e">({{ $m['unrecorded'] }} without amount)</span>@endif</td>
                        <td style="{{ $td }};text-align:right">{{ $rm2($m['cents']) }}</td>
                        <td style="{{ $td }};text-align:right;font-weight:600">{{ $rm2($m['cumulative_cents']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="{{ $td }}">No paid payments yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        @unless ($canExport)
            <p style="font-size:12px;color:#4b5b5e;margin-top:8px">Exports need the export-data permission.</p>
        @endunless
    </div>
</x-filament-panels::page>
