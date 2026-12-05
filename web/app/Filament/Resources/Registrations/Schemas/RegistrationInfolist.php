<?php

namespace App\Filament\Resources\Registrations\Schemas;

use App\Filament\Support\PiiField;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class RegistrationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('conference.name')
                    ->label('Conference'),
                TextEntry::make('user.name')
                    ->label('User')
                    ->placeholder('-'),
                TextEntry::make('title')
                    ->placeholder('-'),
                TextEntry::make('full_name'),
                PiiField::entry('nric_passport', 'NRIC / Passport'),
                TextEntry::make('email')
                    ->label('Email address'),
                PiiField::entry('phone', 'Phone'),
                TextEntry::make('institution')
                    ->placeholder('-'),
                PiiField::entry('practice_address', 'Practice address')->columnSpanFull(),
                TextEntry::make('mdc_registration')
                    ->placeholder('-'),
                TextEntry::make('feeCategory.name')
                    ->label('Fee category')
                    ->placeholder('-'),
                TextEntry::make('amount_cents')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('status'),
                TextEntry::make('participant_type')
                    ->placeholder('-'),
                TextEntry::make('meal_preference')
                    ->placeholder('-'),
                TextEntry::make('dietary_requirements')
                    ->placeholder('-'),
                TextEntry::make('supporting_document_path')
                    ->placeholder('-'),
                TextEntry::make('legacy_source')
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
