<?php

namespace App\Filament\Resources\Conferences\Schemas;


use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ConferenceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Conference')->icon('heroicon-o-presentation-chart-line')->columns(2)->schema([
                TextEntry::make('name')->weight('semibold')->size('lg')->columnSpanFull(),
                TextEntry::make('year')->badge()->color('info'),
                TextEntry::make('status')->badge()->color(fn (?string $state) => match ($state) { 'active', 'paid', 'published', 'open', 'approved' => 'success', 'pending', 'draft' => 'warning', 'failed', 'suspended', 'cancelled' => 'danger', default => 'gray' })->formatStateUsing(fn ($state) => ucfirst((string) $state)),
                TextEntry::make('venue')->icon('heroicon-o-map-pin')->placeholder('-'),
                TextEntry::make('slug')->copyable(),
            ]),
            Section::make('Dates')->icon('heroicon-o-calendar-days')->columns(3)->schema([
                TextEntry::make('starts_on')->label('Starts')->date('d M Y')->placeholder('-'),
                TextEntry::make('ends_on')->label('Ends')->date('d M Y')->placeholder('-'),
                TextEntry::make('registration_closes_at')->label('Registration closes')->dateTime('d M Y, H:i')->placeholder('-'),
            ]),
            Section::make('Record')->icon('heroicon-o-clock')->collapsed()->columns(2)->schema([
                TextEntry::make('created_at')->label('Created')->dateTime('d M Y, H:i')->placeholder('-'),
                TextEntry::make('updated_at')->label('Last updated')->dateTime('d M Y, H:i')->placeholder('-'),
            ]),
        ]);
    }
}
