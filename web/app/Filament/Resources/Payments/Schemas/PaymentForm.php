<?php

namespace App\Filament\Resources\Payments\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Payment details')->icon('heroicon-o-banknotes')->columns(2)->schema([
                TextInput::make('uuid')
                    ->label('UUID')
                    ->required(),
                Select::make('user_id')
                    ->relationship('user', 'name'),
                TextInput::make('payable_type'),
                TextInput::make('payable_id')
                    ->numeric(),
                TextInput::make('provider')
                    ->required()
                    ->default('billplz'),
                TextInput::make('provider_bill_id'),
                TextInput::make('amount_cents')
                    ->numeric(),
                TextInput::make('currency')
                    ->required()
                    ->default('MYR'),
                TextInput::make('status')
                    ->required()
                    ->default('pending'),
                DateTimePicker::make('paid_at'),
                DateTimePicker::make('callback_verified_at'),
                TextInput::make('legacy_source'),
            ]),
            ]);
    }
}
