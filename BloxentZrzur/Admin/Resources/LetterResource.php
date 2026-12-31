<?php

namespace Paymenter\Extensions\Others\BloxentZrzur\Admin\Resources;

use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentZrzur\Models\Letter;
use Paymenter\Extensions\Others\BloxentZrzur\News;

class LetterResource extends Resource
{
    private const array STATES = ['waiting' => 'Waits', 'sending' => 'On its way', 'done' => 'Sent', 'failed' => 'Given up'];

    protected static ?string $model = Letter::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-history-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Zrzur';

    protected static ?string $modelLabel = 'message';

    protected static ?string $slug = 'bloxent-zrzur-messages';

    protected static ?int $navigationSort = 5;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->modifyQueryUsing(fn ($query) => $query->with(['place', 'user']))->emptyStateHeading('Nothing yet')->emptyStateDescription('Messages are kept for 30 days.')
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime()->sortable(),
                TextColumn::make('event')->label('What')->formatStateUsing(fn (string $state): string => News::EVENTS[$state] ?? ['bill' => 'A new bill', 'answered' => 'Your answer in a ticket'][$state] ?? $state),
                TextColumn::make('to')->label('To')->state(fn (Letter $record): ?string => $record->place?->name ?? $record->user?->email),
                TextColumn::make('state')->label('State')->formatStateUsing(fn (string $state): string => self::STATES[$state] ?? $state)->description(fn (Letter $record): ?string => $record->error),
            ])
            ->filters([SelectFilter::make('state')->label('State')->options(self::STATES)])
            ->recordActions([Action::make('again')->label('Try again')->authorize('update')->visible(fn (Letter $record): bool => $record->state === 'failed')->action(fn (Letter $record) => $record->update(['state' => 'waiting', 'tries' => 0, 'next_at' => now()]))]);
    }

    public static function getPages(): array
    {
        return ['index' => LetterResource\Pages\ManageLetters::route('/')];
    }
}
