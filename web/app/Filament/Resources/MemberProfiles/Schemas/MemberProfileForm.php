<?php

namespace App\Filament\Resources\MemberProfiles\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use App\Filament\Support\PiiField;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MemberProfileForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                TextInput::make('title'),
                TextInput::make('full_name')
                    ->required(),
                TextInput::make('sex'),
                TextInput::make('organization'),
                TextInput::make('practice'),
                TextInput::make('member_type'),
                TextInput::make('mdc_no'),
                // Personal identifiers: masked unless the staff member holds `reveal-pii`.
                PiiField::input('nric', 'NRIC'),
                PiiField::input('mobile', 'Mobile'),
                PiiField::input('office_tel', 'Office tel'),
                PiiField::input('fax', 'Fax'),
                PiiField::input('address_line1', 'Address line 1')->columnSpanFull(),
                PiiField::input('address_line2', 'Address line 2')->columnSpanFull(),
                TextInput::make('postcode'),
                TextInput::make('city'),
                TextInput::make('state'),
                DatePicker::make('joined_on'),
                DatePicker::make('renewal_due_on'),
                TextInput::make('avatar_path'),
            ]);
    }
}
