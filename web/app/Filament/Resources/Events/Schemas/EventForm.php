<?php

namespace App\Filament\Resources\Events\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class EventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required(),
                TextInput::make('slug')
                    ->required(),
                Textarea::make('body')
                    ->columnSpanFull(),
                TextInput::make('venue'),
                DatePicker::make('starts_on'),
                DatePicker::make('ends_on'),
                TextInput::make('external_link'),
                FileUpload::make('cover_image')
                    ->image(),
                TextInput::make('status')
                    ->required()
                    ->default('draft'),
                Select::make('author_id')
                    ->relationship('author', 'name'),
                TextInput::make('legacy_source'),
            ]);
    }
}
