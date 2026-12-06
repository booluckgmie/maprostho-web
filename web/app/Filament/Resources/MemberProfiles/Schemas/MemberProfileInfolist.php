<?php

namespace App\Filament\Resources\MemberProfiles\Schemas;

use App\Filament\Support\PiiField;
use App\Models\MemberProfile;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class MemberProfileInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                // Banner. Inline styles on purpose: the admin panel's CSS bundle only contains Filament's own classes.
                // Every dynamic value is escaped.
                Html::make(fn (MemberProfile $record) => new HtmlString(self::banner($record)))->columnSpanFull(),

                Grid::make(['default' => 1, 'lg' => 3])->schema([
                    Grid::make(1)->columnSpan(['lg' => 2])->schema([
                        Section::make('Professional')->icon('heroicon-o-academic-cap')->columns(2)->schema([
                            TextEntry::make('member_type')->label('Category')->badge()->color('success')->formatStateUsing(fn ($state) => ucfirst((string) $state))->placeholder('-'),
                            TextEntry::make('mdc_no')->label('MDC no.')->icon('heroicon-o-identification')->placeholder('-'),
                            TextEntry::make('organization')->icon('heroicon-o-building-office-2')->placeholder('-'),
                            TextEntry::make('practice')->icon('heroicon-o-briefcase')->placeholder('-'),
                        ]),
                        Section::make('Contact (personal data)')->icon('heroicon-o-phone')
                            ->description('Masked unless you hold the reveal permission. Every reveal is audited.')
                            ->columns(2)->schema([
                                PiiField::entry('nric', 'NRIC / passport')->icon('heroicon-o-finger-print'),
                                PiiField::entry('mobile', 'Mobile')->icon('heroicon-o-device-phone-mobile'),
                                PiiField::entry('office_tel', 'Office tel')->icon('heroicon-o-phone'),
                                PiiField::entry('fax', 'Fax')->icon('heroicon-o-printer'),
                            ]),
                        Section::make('Address')->icon('heroicon-o-map-pin')->columns(3)->schema([
                            PiiField::entry('address_line1', 'Address line 1')->columnSpan(3),
                            PiiField::entry('address_line2', 'Address line 2')->columnSpan(3),
                            TextEntry::make('postcode')->placeholder('-'),
                            TextEntry::make('city')->placeholder('-'),
                            TextEntry::make('state')->placeholder('-'),
                        ]),
                    ]),
                    Grid::make(1)->columnSpan(['lg' => 1])->schema([
                        Section::make('Membership')->icon('heroicon-o-calendar-days')->schema([
                            TextEntry::make('user.status')->label('Account status')->badge()
                                ->color(fn (?string $state) => match ($state) { 'active' => 'success', 'pending' => 'warning', 'suspended' => 'danger', default => 'gray' }),
                            TextEntry::make('joined_on')->label('Member since')->date('d M Y')->placeholder('-'),
                            TextEntry::make('renewal_due_on')->label('Renewal due')->date('d M Y')->placeholder('-')
                                ->color(fn ($state) => $state && $state->isPast() ? 'danger' : null),
                        ]),
                        Section::make('Personal')->icon('heroicon-o-user')->schema([
                            TextEntry::make('title')->placeholder('-'),
                            TextEntry::make('sex')->formatStateUsing(fn ($state) => ucfirst((string) $state))->placeholder('-'),
                            TextEntry::make('user.email')->label('Login email')->icon('heroicon-o-envelope')->copyable(),
                        ]),
                        Section::make('Record')->icon('heroicon-o-clock')->collapsed()->schema([
                            TextEntry::make('created_at')->label('Created')->dateTime('d M Y, H:i')->placeholder('-'),
                            TextEntry::make('updated_at')->label('Last updated')->dateTime('d M Y, H:i')->placeholder('-'),
                        ]),
                    ]),
                ])->columnSpanFull(),
            ]);
    }

    private static function banner(MemberProfile $record): string
    {
        $name = $record->full_name ?: ($record->user?->name ?? 'Member');
        $initials = collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'M';
        $type = e(ucfirst((string) ($record->member_type ?: 'member')));
        $status = (string) ($record->user?->status ?? '');
        // white on #1e7a2b = 5.6:1, dark ink on amber = 8:1, white on slate #475569 = 7.6:1
        [$statusColour, $statusText] = match ($status) { 'active' => ['#1e7a2b', '#ffffff'], 'pending' => ['#f59e0b', '#2b1d00'], default => ['#475569', '#ffffff'] };
        $since = $record->joined_on ? 'Member since '.$record->joined_on->format('M Y') : 'Join date not recorded';

        return '<div style="position:relative;overflow:hidden;border-radius:16px;padding:24px 28px;color:#fff;background:linear-gradient(120deg,#05272b 0%,#0b6f76 60%,#1cb3bb 100%);display:flex;align-items:center;gap:20px">'
            .'<div style="position:absolute;right:-30px;top:-50px;width:190px;height:190px;border-radius:50%;background:rgba(255,255,255,.08)"></div>'
            .'<div style="position:absolute;right:140px;bottom:-60px;width:130px;height:130px;border-radius:50%;background:rgba(63,178,72,.28)"></div>'
            .'<div style="position:relative;width:64px;height:64px;flex:none;border-radius:50%;background:rgba(255,255,255,.16);border:2px solid rgba(255,255,255,.5);display:grid;place-items:center;font-size:22px;font-weight:600">'.e($initials).'</div>'
            .'<div style="position:relative">'
            .'<div style="font-size:22px;font-weight:600;line-height:1.2">'.e($name).'</div>'
            .'<div style="margin-top:8px;display:flex;flex-wrap:wrap;gap:8px;align-items:center;font-size:12px">'
            .'<span style="background:rgba(255,255,255,.18);padding:3px 10px;border-radius:99px">'.$type.'</span>'
            .($status !== '' ? '<span style="background:'.$statusColour.';color:'.$statusText.';padding:3px 10px;border-radius:99px;text-transform:capitalize">'.e($status).'</span>' : '')
            .'<span style="color:#e3f1f2">'.e($since).'</span>'
            .'</div></div></div>';
    }
}
