<?php

namespace App\Filament\Pages;

use App\Models\AuditLog;
use App\Services\MembershipArrears;
use App\Services\PaymentReport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/** Arrears (renewals not paid) and monthly / cumulative income, with CSV exports for staff holding `export-data`. */
class FinanceReports extends Page
{
    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static string | UnitEnum | null $navigationGroup = 'Conferences & payments';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Finance reports';

    protected string $view = 'filament.pages.finance-reports';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->canAny(['payments.view', 'members.view']);
    }

    protected function getHeaderActions(): array
    {
        $can = fn () => (bool) auth()->user()?->can('export-data');

        return [
            Action::make('exportArrears')->label('Export arrears (CSV)')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->visible($can)->action(fn () => $this->arrearsCsv()),
            Action::make('exportMonthly')->label('Export monthly + cumulative (CSV)')->icon('heroicon-o-arrow-down-tray')
                ->visible($can)->action(fn () => $this->monthlyCsv()),
        ];
    }

    protected function getViewData(): array
    {
        $arrears = new MembershipArrears;
        $monthly = array_reverse((new PaymentReport)->monthly());

        return [
            'arrears' => $arrears->summary(),
            'top' => $arrears->rows()->sortByDesc('owed')->take(10)->values(),
            'monthly' => array_slice($monthly, 0, 24),
            'canExport' => (bool) auth()->user()?->can('export-data'),
        ];
    }

    private function arrearsCsv(): StreamedResponse
    {
        AuditLog::record('report.exported', null, ['arrears']);
        $withEmail = (bool) auth()->user()?->can('reveal-pii');
        $rows = (new MembershipArrears)->rows();

        return response()->streamDownload(function () use ($rows, $withEmail) {
            $out = fopen('php://output', 'w');
            fputcsv($out, array_merge(['Name'], $withEmail ? ['Email'] : [], ['Category', 'Account status', 'Renewal was due', 'Years overdue', 'Annual fee (RM)', 'Amount owed (RM)']));
            foreach ($rows as $r) {
                fputcsv($out, array_map([self::class, 'safe'], array_merge([$r['name']], $withEmail ? [$r['email']] : [], [ucfirst($r['category']), $r['status'], $r['due'], $r['years'], $r['fee'], $r['owed']])));
            }
            fclose($out);
        }, 'map-arrears-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function monthlyCsv(): StreamedResponse
    {
        AuditLog::record('report.exported', null, ['monthly']);
        $rows = (new PaymentReport)->monthly();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Month', 'Paid payments', 'Of which amount not recorded', 'Income (RM)', 'Cumulative income to date (RM)']);
            foreach ($rows as $r) {
                fputcsv($out, [$r['month'], $r['count'], $r['unrecorded'], number_format($r['cents'] / 100, 2, '.', ''), number_format($r['cumulative_cents'] / 100, 2, '.', '')]);
            }
            fclose($out);
        }, 'map-income-by-month-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    /** Neutralise spreadsheet formulas in text cells (a name starting with = + - @ would otherwise run in Excel). */
    public static function safe(mixed $v): mixed
    {
        return is_string($v) && $v !== '' && str_contains("=+-@\t\r", $v[0]) ? "'".$v : $v;
    }
}
