<?php

namespace App\Filament\Support;

use App\Models\AuditLog;
use App\Support\PiiIndex;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;

/**
 * Personal data in the admin panel is masked by default. Only staff holding the
 * `reveal-pii` permission can see or edit the real value, and every reveal is audited.
 * Table columns are ALWAYS masked (never revealed in bulk lists).
 */
final class PiiField
{
    public static function canReveal(): bool
    {
        return auth()->user()?->can('reveal-pii') ?? false;
    }

    /** NRIC / passport fields hide their last 4 characters; other identifiers keep the old mask. */
    private static function mask(string $name, ?string $state): ?string
    {
        return in_array($name, ['nric', 'nric_passport'], true) ? PiiIndex::maskIdentifier($state) : PiiIndex::mask($state);
    }

    public static function input(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->formatStateUsing(fn ($state) => self::canReveal() ? $state : self::mask($name, $state))
            // Showing the real value on an edit form is a reveal too: audit it (field name only).
            ->afterStateHydrated(function ($state, $record) use ($name) {
                if ($record && filled($state) && self::canReveal()) {
                    AuditLog::record('pii.revealed', $record, [$name]);
                }
            })
            ->disabled(fn () => ! self::canReveal())
            ->dehydrated(fn () => self::canReveal());
    }

    public static function entry(string $name, string $label): TextEntry
    {
        return TextEntry::make($name)
            ->label($label)
            ->placeholder('-')
            ->formatStateUsing(function ($state, $record) use ($name) {
                if ($state === null || $state === '') {
                    return null;
                }

                if (! self::canReveal()) {
                    return self::mask($name, $state);
                }

                AuditLog::record('pii.revealed', $record, [$name]);

                return $state;
            });
    }

    public static function column(string $name, string $label): TextColumn
    {
        return TextColumn::make($name)
            ->label($label)
            ->formatStateUsing(fn ($state) => self::mask($name, $state));
    }
}
