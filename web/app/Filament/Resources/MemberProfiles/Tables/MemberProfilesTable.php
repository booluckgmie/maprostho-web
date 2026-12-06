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
                TextColumn::make('full_name')->label('Name')->searchable()->weight('semibold')->description(fn ($record) => $record->user?->email),
                TextColumn::make('member_type')->label('Category')->badge()->color('success')->formatStateUsing(fn ($state) => ucfirst((string) $state))->placeholder('-')->searchable(),
                TextColumn::make('user.status')->label('Status')->badge()->color(fn (?string $state) => match ($state) { 'active' => 'success', 'pending' => 'warning', 'suspended' => 'danger', default => 'gray' })->formatStateUsing(fn ($state) => ucfirst((string) $state)),
                TextColumn::make('organization')->searchable()->placeholder('-')->limit(40),
                TextColumn::make('renewal_due_on')->label('Renewal due')->date('d M Y')->sortable()->placeholder('-'),
                TextColumn::make('mdc_no')->label('MDC no.')->searchable()->toggleable(isToggledHiddenByDefault: true),
                PiiField::column('nric', 'NRIC')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('city')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('state')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('joined_on')->label('Member since')->date('d M Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->striped()
            ->defaultSort('full_name', 'asc')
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
