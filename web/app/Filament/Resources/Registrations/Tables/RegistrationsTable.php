<?php

namespace App\Filament\Resources\Registrations\Tables;

use App\Filament\Support\PiiField;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RegistrationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('conference.name')
                    ->searchable(),
                TextColumn::make('user.name')
                    ->searchable(),
                TextColumn::make('title')
                    ->searchable(),
                TextColumn::make('full_name')
                    ->searchable(),
                PiiField::column('nric_passport', 'NRIC / Passport'),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable(),
                TextColumn::make('institution')
                    ->searchable(),
                TextColumn::make('mdc_registration')
                    ->searchable(),
                TextColumn::make('feeCategory.name')
                    ->searchable(),
                TextColumn::make('amount_cents')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('status')
                    ->searchable(),
                TextColumn::make('participant_type')
                    ->searchable(),
                TextColumn::make('meal_preference')
                    ->searchable(),
                TextColumn::make('dietary_requirements')
                    ->searchable(),
                TextColumn::make('supporting_document_path')
                    ->searchable(),
                TextColumn::make('legacy_source')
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
