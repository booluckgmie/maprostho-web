<?php

namespace App\Filament\Resources\Payments\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')->label('Member')->searchable()->weight('semibold')->placeholder('-'),
                TextColumn::make('amount_cents')->label('Amount')->money('MYR', divideBy: 100)->placeholder('Not recorded')->sortable()->alignEnd(),
                TextColumn::make('status')->searchable()->badge()->color(fn (?string $state) => match ($state) { 'active', 'paid', 'published', 'open', 'approved' => 'success', 'pending', 'draft' => 'warning', 'failed', 'suspended', 'cancelled' => 'danger', default => 'gray' })->formatStateUsing(fn ($state) => ucfirst((string) $state)),
                TextColumn::make('paid_at')->label('Paid')->date('d M Y')->sortable()->placeholder('-'),
                TextColumn::make('provider')->badge()->color('gray')->formatStateUsing(fn ($state) => ucfirst((string) $state))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('payable_type')->label('For')->formatStateUsing(fn ($state) => class_basename((string) $state))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('provider_bill_id')->label('Bill ID')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('uuid')->label('Reference')->searchable()->copyable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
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
