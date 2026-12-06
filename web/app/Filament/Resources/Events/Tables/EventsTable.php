<?php

namespace App\Filament\Resources\Events\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->weight('semibold')->wrap()->description(fn ($record) => $record->venue),
                TextColumn::make('starts_on')->label('Starts')->date('d M Y')->sortable(),
                TextColumn::make('ends_on')->label('Ends')->date('d M Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')->searchable()->badge()->color(fn (?string $state) => match ($state) { 'active', 'paid', 'published', 'open', 'approved' => 'success', 'pending', 'draft' => 'warning', 'failed', 'suspended', 'cancelled' => 'danger', default => 'gray' })->formatStateUsing(fn ($state) => ucfirst((string) $state)),
                TextColumn::make('author.name')->label('Author')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('slug')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->striped()
            ->defaultSort('starts_on', 'desc')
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
