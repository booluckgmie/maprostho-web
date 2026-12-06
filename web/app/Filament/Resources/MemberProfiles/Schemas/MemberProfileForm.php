<?php

namespace App\Filament\Resources\MemberProfiles\Schemas;

use App\Filament\Support\PiiField;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Same section layout as the view page. Personal identifiers stay masked unless the staff member holds `reveal-pii`. */
class MemberProfileForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Account')->icon('heroicon-o-user-circle')->columns(2)->schema([
                    Select::make('user_id')->label('User')->relationship('user', 'name')->searchable()->preload()->required(),
                    TextInput::make('full_name')->required(),
                    TextInput::make('title'),
                    TextInput::make('sex'),
                ]),
                Section::make('Professional')->icon('heroicon-o-academic-cap')->columns(2)->schema([
                    TextInput::make('member_type')->label('Category'),
                    TextInput::make('mdc_no')->label('MDC no.'),
                    TextInput::make('organization'),
                    TextInput::make('practice'),
                ]),
                Section::make('Contact (personal data)')->icon('heroicon-o-phone')
                    ->description('Masked unless you hold the reveal permission.')
                    ->columns(2)->schema([
                        PiiField::input('nric', 'NRIC / passport'),
                        PiiField::input('mobile', 'Mobile'),
                        PiiField::input('office_tel', 'Office tel'),
                        PiiField::input('fax', 'Fax'),
                    ]),
                Section::make('Address')->icon('heroicon-o-map-pin')->columns(3)->schema([
                    PiiField::input('address_line1', 'Address line 1')->columnSpanFull(),
                    PiiField::input('address_line2', 'Address line 2')->columnSpanFull(),
                    TextInput::make('postcode'),
                    TextInput::make('city'),
                    TextInput::make('state'),
                ]),
                Section::make('Membership')->icon('heroicon-o-calendar-days')->columns(2)->schema([
                    DatePicker::make('joined_on')->label('Member since'),
                    DatePicker::make('renewal_due_on')->label('Renewal due'),
                    TextInput::make('avatar_path')->columnSpanFull(),
                ]),
            ]);
    }
}
