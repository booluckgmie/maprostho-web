<?php

namespace App\Filament\Resources\Conferences\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ConferenceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('slug'),
                TextEntry::make('year')
                    ->numeric(),
                TextEntry::make('name'),
                TextEntry::make('starts_on')
                    ->date()
                    ->placeholder('-'),
                TextEntry::make('ends_on')
                    ->date()
                    ->placeholder('-'),
                TextEntry::make('venue')
                    ->placeholder('-'),
                TextEntry::make('status'),
                TextEntry::make('registration_closes_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
