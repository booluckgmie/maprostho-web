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
                TextColumn::make('full_name')->label('Name')->searchable()->weight('semibold')->description(fn ($record) => $record->email),
                TextColumn::make('conference.name')->label('Conference')->searchable()->badge()->color('info'),
                TextColumn::make('feeCategory.name')->label('Category')->placeholder('-'),
                TextColumn::make('amount_cents')->label('Amount')->money('MYR', divideBy: 100)->sortable()->alignEnd(),
                TextColumn::make('status')->searchable()->badge()->color(fn (?string $state) => match ($state) { 'active', 'paid', 'published', 'open', 'approved' => 'success', 'pending', 'draft' => 'warning', 'failed', 'suspended', 'cancelled' => 'danger', default => 'gray' })->formatStateUsing(fn ($state) => ucfirst((string) $state)),
                TextColumn::make('institution')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('mdc_registration')->label('MDC no.')->searchable()->toggleable(isToggledHiddenByDefault: true),
                PiiField::column('nric_passport', 'NRIC / Passport')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Registered')->dateTime('d M Y')->sortable(),
            ])
            ->striped()
            ->defaultSort('created_at', 'desc')
            ->paginationPageOptions([10, 25, 50])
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
