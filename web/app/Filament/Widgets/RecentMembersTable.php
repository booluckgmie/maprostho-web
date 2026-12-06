<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** The 5 newest members. Name, category, status and date only: no NRIC, phone or e-mail. */
class RecentMembersTable extends TableWidget
{
    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = '5 most recent members';

    public static function canView(): bool
    {
        return (bool) auth()->user()?->can('members.view');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => User::query()
                ->whereDoesntHave('roles', fn ($q) => $q->whereIn('name', User::STAFF_ROLES))
                ->leftJoin('member_profiles as mp', 'mp.user_id', '=', 'users.id')
                ->select('users.*', 'mp.member_type as mp_type')
                ->selectRaw('coalesce(mp.joined_on, users.created_at) as joined')
                ->orderByDesc('joined')->orderByDesc('users.id'))
            ->paginated(false)
            ->defaultKeySort(false)
            ->columns([
                TextColumn::make('name')->label('Name'),
                TextColumn::make('mp_type')->label('Category')->placeholder('Unspecified')->formatStateUsing(fn ($state) => ucfirst((string) $state)),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) { 'active' => 'success', 'pending' => 'warning', default => 'gray' }),
                TextColumn::make('joined')->label('Joined')->date('d M Y'),
            ])
            ->recordUrl(null)
            ->paginationPageOptions([5]);
    }
}
