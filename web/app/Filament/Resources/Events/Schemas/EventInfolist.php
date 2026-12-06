<?php

namespace App\Filament\Resources\Events\Schemas;


use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EventInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Event')->icon('heroicon-o-calendar-days')->columns(2)->schema([
                TextEntry::make('title')->weight('semibold')->size('lg')->columnSpanFull(),
                TextEntry::make('status')->badge()->color(fn (?string $state) => match ($state) { 'active', 'paid', 'published', 'open', 'approved' => 'success', 'pending', 'draft' => 'warning', 'failed', 'suspended', 'cancelled' => 'danger', default => 'gray' })->formatStateUsing(fn ($state) => ucfirst((string) $state)),
                TextEntry::make('venue')->icon('heroicon-o-map-pin')->placeholder('-'),
                TextEntry::make('starts_on')->label('Starts')->date('d M Y')->placeholder('-'),
                TextEntry::make('ends_on')->label('Ends')->date('d M Y')->placeholder('-'),
                TextEntry::make('external_link')->label('External link')->url(fn ($state) => $state, shouldOpenInNewTab: true)->placeholder('-')->columnSpanFull(),
                TextEntry::make('body')->label('Details')->markdown()->placeholder('-')->columnSpanFull(),
            ]),
            Section::make('Publishing')->icon('heroicon-o-newspaper')->collapsed()->columns(2)->schema([
                TextEntry::make('author.name')->label('Author')->placeholder('-'),
                TextEntry::make('slug')->copyable(),
            ]),
            Section::make('Record')->icon('heroicon-o-clock')->collapsed()->columns(2)->schema([
                TextEntry::make('created_at')->label('Created')->dateTime('d M Y, H:i')->placeholder('-'),
                TextEntry::make('updated_at')->label('Last updated')->dateTime('d M Y, H:i')->placeholder('-'),
            ]),
        ]);
    }
}
