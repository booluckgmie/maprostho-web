<?php

namespace App\Filament\Resources\Registrations\Schemas;

use App\Filament\Support\PiiField;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RegistrationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Registration details')->icon('heroicon-o-clipboard-document-check')->columns(2)->schema([
                Select::make('conference_id')
                    ->relationship('conference', 'name')
                    ->required(),
                Select::make('user_id')
                    ->relationship('user', 'name'),
                TextInput::make('title'),
                TextInput::make('full_name')
                    ->required(),
                PiiField::input('nric_passport', 'NRIC / Passport'),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->required(),
                PiiField::input('phone', 'Phone'),
                TextInput::make('institution'),
                PiiField::input('practice_address', 'Practice address')->columnSpanFull(),
                TextInput::make('mdc_registration'),
                Select::make('fee_category_id')
                    ->relationship('feeCategory', 'name'),
                TextInput::make('amount_cents')
                    ->numeric(),
                TextInput::make('status')
                    ->required()
                    ->default('pending'),
                TextInput::make('participant_type'),
                TextInput::make('meal_preference'),
                TextInput::make('dietary_requirements'),
                TextInput::make('supporting_document_path'),
                TextInput::make('legacy_source'),
            ]),
            ]);
    }
}
