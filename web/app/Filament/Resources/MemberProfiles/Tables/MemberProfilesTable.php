<?php

namespace App\Filament\Resources\MemberProfiles\Tables;

use App\Filament\Support\PiiField;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MemberProfilesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->searchable(),
                TextColumn::make('title')
                    ->searchable(),
                TextColumn::make('full_name')
                    ->searchable(),
                TextColumn::make('sex')
                    ->searchable(),
                TextColumn::make('organization')
                    ->searchable(),
                TextColumn::make('practice')
                    ->searchable(),
                TextColumn::make('member_type')
                    ->searchable(),
                TextColumn::make('mdc_no')
                    ->searchable(),
                PiiField::column('nric', 'NRIC'),
                TextColumn::make('postcode')
                    ->searchable(),
                TextColumn::make('city')
                    ->searchable(),
                TextColumn::make('state')
                    ->searchable(),
                TextColumn::make('joined_on')
                    ->date()
                    ->sortable(),
                TextColumn::make('renewal_due_on')
                    ->date()
                    ->sortable(),
                TextColumn::make('avatar_path')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
