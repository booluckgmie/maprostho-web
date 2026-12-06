<?php

namespace App\Filament\Resources\Posts\Schemas;


use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PostInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Post')->icon('heroicon-o-newspaper')->columns(2)->schema([
                TextEntry::make('title')->weight('semibold')->size('lg')->columnSpanFull(),
                TextEntry::make('type')->badge()->color('info')->formatStateUsing(fn ($state) => ucfirst((string) $state)),
                TextEntry::make('status')->badge()->color(fn (?string $state) => match ($state) { 'active', 'paid', 'published', 'open', 'approved' => 'success', 'pending', 'draft' => 'warning', 'failed', 'suspended', 'cancelled' => 'danger', default => 'gray' })->formatStateUsing(fn ($state) => ucfirst((string) $state)),
                TextEntry::make('published_at')->label('Published')->dateTime('d M Y, H:i')->placeholder('-'),
                TextEntry::make('author.name')->label('Author')->placeholder('-'),
                TextEntry::make('body')->label('Content')->markdown()->placeholder('-')->columnSpanFull(),
            ]),
            Section::make('Publishing')->icon('heroicon-o-link')->collapsed()->columns(2)->schema([
                TextEntry::make('slug')->copyable(),
                TextEntry::make('legacy_source')->label('Imported from')->placeholder('-'),
            ]),
            Section::make('Record')->icon('heroicon-o-clock')->collapsed()->columns(2)->schema([
                TextEntry::make('created_at')->label('Created')->dateTime('d M Y, H:i')->placeholder('-'),
                TextEntry::make('updated_at')->label('Last updated')->dateTime('d M Y, H:i')->placeholder('-'),
            ]),
        ]);
    }
}
