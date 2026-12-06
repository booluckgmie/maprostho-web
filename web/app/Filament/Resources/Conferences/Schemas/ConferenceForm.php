<?php

namespace App\Filament\Resources\Conferences\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ConferenceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Conference details')->icon('heroicon-o-presentation-chart-line')->columns(2)->schema([
                TextInput::make('slug')
                    ->required(),
                TextInput::make('year')
                    ->required()
                    ->numeric(),
                TextInput::make('name')
                    ->required(),
                DatePicker::make('starts_on'),
                DatePicker::make('ends_on'),
                TextInput::make('venue'),
                TextInput::make('status')
                    ->required()
                    ->default('draft'),
                DateTimePicker::make('registration_closes_at'),
            ]),
            ]);
    }
}
