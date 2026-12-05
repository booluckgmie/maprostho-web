<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->required(),
                DateTimePicker::make('email_verified_at'),
                // New accounts only: staff set an initial password; blank on edit = unchanged.
                TextInput::make('password')
                    ->password()
                    ->revealable(false)
                    ->minLength(12)
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn ($state): bool => filled($state)),
                Select::make('status')
                    ->options([
                        'pending' => 'Pending approval',
                        'active' => 'Active',
                        'suspended' => 'Suspended',
                        'lapsed' => 'Lapsed',
                    ])
                    ->required()
                    ->default('pending'),
                // Only a super_admin may grant or change roles (stops privilege escalation via this form).
                Select::make('roles')
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->preload()
                    ->visible(fn () => auth()->user()?->hasRole('super_admin') ?? false)
                    ->dehydrated(fn () => auth()->user()?->hasRole('super_admin') ?? false),
                DateTimePicker::make('last_login_at'),
                TextInput::make('last_login_ip'),
                TextInput::make('failed_login_count')
                    ->required()
                    ->numeric()
                    ->default(0),
                DateTimePicker::make('locked_until'),
                Toggle::make('must_reset_password')
                    ->required(),
                TextInput::make('legacy_user_id')
                    ->numeric()
                    ->disabled()
                    ->dehydrated(false),
            ]);
    }
}
