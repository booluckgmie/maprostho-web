<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->weight('semibold')->description(fn ($record) => $record->email),
                TextColumn::make('status')->searchable()->badge()->color(fn (?string $state) => match ($state) { 'active', 'paid', 'published', 'open', 'approved' => 'success', 'pending', 'draft' => 'warning', 'failed', 'suspended', 'cancelled' => 'danger', default => 'gray' })->formatStateUsing(fn ($state) => ucfirst((string) $state)),
                TextColumn::make('roles.name')->label('Role')->badge()->color('info')->formatStateUsing(fn ($state) => ucwords(str_replace('_', ' ', (string) $state)))->placeholder('Member'),
                TextColumn::make('last_login_at')->label('Last login')->since()->sortable()->placeholder('Never'),
                TextColumn::make('created_at')->label('Joined')->date('d M Y')->sortable(),
                TextColumn::make('email_verified_at')->label('Verified')->dateTime('d M Y')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('failed_login_count')->label('Failed logins')->numeric()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('locked_until')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('legacy_user_id')->label('Old site ID')->numeric()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deleted_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->striped()
            ->defaultSort('created_at', 'desc')
            ->paginationPageOptions([10, 25, 50])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
