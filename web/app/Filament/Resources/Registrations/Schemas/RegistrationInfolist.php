<?php

namespace App\Filament\Resources\Registrations\Schemas;

use App\Filament\Support\PiiField;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RegistrationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Attendee')->icon('heroicon-o-user')->columns(2)->schema([
                TextEntry::make('full_name')->label('Name')->weight('semibold')->size('lg')->columnSpanFull(),
                TextEntry::make('title')->placeholder('-'),
                TextEntry::make('participant_type')->label('Participant type')->placeholder('-'),
                TextEntry::make('email')->icon('heroicon-o-envelope')->copyable(),
                TextEntry::make('institution')->placeholder('-'),
                TextEntry::make('mdc_registration')->label('MDC no.')->placeholder('-'),
            ]),
            Section::make('Conference and fee')->icon('heroicon-o-presentation-chart-line')->columns(2)->schema([
                TextEntry::make('conference.name')->label('Conference')->badge()->color('info'),
                TextEntry::make('status')->badge()->color(fn (?string $state) => match ($state) { 'active', 'paid', 'published', 'open', 'approved' => 'success', 'pending', 'draft' => 'warning', 'failed', 'suspended', 'cancelled' => 'danger', default => 'gray' })->formatStateUsing(fn ($state) => ucfirst((string) $state)),
                TextEntry::make('feeCategory.name')->label('Fee category')->placeholder('-'),
                TextEntry::make('amount_cents')->label('Amount')->money('MYR', divideBy: 100)->weight('semibold'),
            ]),
            Section::make('Personal data')->icon('heroicon-o-finger-print')->description('Masked unless you hold the reveal permission. Every reveal is audited.')->columns(2)->schema([
                PiiField::entry('nric_passport', 'NRIC / passport'),
                PiiField::entry('phone', 'Phone'),
                PiiField::entry('practice_address', 'Practice address')->columnSpanFull(),
            ]),
            Section::make('Preferences')->icon('heroicon-o-cake')->columns(2)->schema([
                TextEntry::make('meal_preference')->label('Meal')->placeholder('-'),
                TextEntry::make('dietary_requirements')->label('Dietary requirements')->placeholder('-'),
            ]),
            Section::make('Record')->icon('heroicon-o-clock')->collapsed()->columns(2)->schema([
                TextEntry::make('legacy_source')->label('Imported from')->placeholder('-'),
                TextEntry::make('created_at')->label('Created')->dateTime('d M Y, H:i')->placeholder('-'),
                TextEntry::make('updated_at')->label('Last updated')->dateTime('d M Y, H:i')->placeholder('-'),
            ]),
        ]);
    }
}
