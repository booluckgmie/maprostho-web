<?php

namespace App\Filament\Resources\MemberProfiles\Schemas;

use App\Filament\Support\PiiField;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class MemberProfileInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('user.name')
                    ->label('User'),
                TextEntry::make('title')
                    ->placeholder('-'),
                TextEntry::make('full_name'),
                TextEntry::make('sex')
                    ->placeholder('-'),
                TextEntry::make('organization')
                    ->placeholder('-'),
                TextEntry::make('practice')
                    ->placeholder('-'),
                TextEntry::make('member_type')
                    ->placeholder('-'),
                TextEntry::make('mdc_no')
                    ->placeholder('-'),
                PiiField::entry('nric', 'NRIC'),
                PiiField::entry('mobile', 'Mobile'),
                PiiField::entry('office_tel', 'Office tel'),
                PiiField::entry('fax', 'Fax'),
                PiiField::entry('address_line1', 'Address line 1')->columnSpanFull(),
                PiiField::entry('address_line2', 'Address line 2')->columnSpanFull(),
                TextEntry::make('postcode')
                    ->placeholder('-'),
                TextEntry::make('city')
                    ->placeholder('-'),
                TextEntry::make('state')
                    ->placeholder('-'),
                TextEntry::make('joined_on')
                    ->date()
                    ->placeholder('-'),
                TextEntry::make('renewal_due_on')
                    ->date()
                    ->placeholder('-'),
                TextEntry::make('avatar_path')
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
