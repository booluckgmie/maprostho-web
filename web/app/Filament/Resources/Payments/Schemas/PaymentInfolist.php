<?php

namespace App\Filament\Resources\Payments\Schemas;


use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PaymentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Payment')->icon('heroicon-o-banknotes')->columns(3)->schema([
                TextEntry::make('amount_cents')->label('Amount')->money('MYR', divideBy: 100)->weight('semibold')->size('lg'),
                TextEntry::make('status')->badge()->color(fn (?string $state) => match ($state) { 'active', 'paid', 'published', 'open', 'approved' => 'success', 'pending', 'draft' => 'warning', 'failed', 'suspended', 'cancelled' => 'danger', default => 'gray' })->formatStateUsing(fn ($state) => ucfirst((string) $state)),
                TextEntry::make('paid_at')->label('Paid')->dateTime('d M Y, H:i')->placeholder('-'),
                TextEntry::make('user.name')->label('Member')->placeholder('-'),
                TextEntry::make('payable_type')->label('For')->formatStateUsing(fn ($state) => class_basename((string) $state)),
                TextEntry::make('payable_id')->label('Item ID'),
            ]),
            Section::make('Provider')->icon('heroicon-o-credit-card')->columns(2)->schema([
                TextEntry::make('provider')->formatStateUsing(fn ($state) => ucfirst((string) $state)),
                TextEntry::make('provider_bill_id')->label('Bill ID')->copyable()->placeholder('-'),
                TextEntry::make('callback_verified_at')->label('Callback verified')->dateTime('d M Y, H:i')->placeholder('Not verified'),
                TextEntry::make('uuid')->label('Reference')->copyable(),
            ]),
            Section::make('Record')->icon('heroicon-o-clock')->collapsed()->columns(2)->schema([
                TextEntry::make('legacy_source')->label('Imported from')->placeholder('-'),
                TextEntry::make('created_at')->label('Created')->dateTime('d M Y, H:i')->placeholder('-'),
                TextEntry::make('updated_at')->label('Last updated')->dateTime('d M Y, H:i')->placeholder('-'),
            ]),
        ]);
    }
}
