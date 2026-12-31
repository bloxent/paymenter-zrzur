<?php

namespace Paymenter\Extensions\Others\BloxentZrzur\Admin\Resources;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Paymenter\Extensions\Others\BloxentZrzur\Admin\Seen;
use Paymenter\Extensions\Others\BloxentZrzur\Api;
use Paymenter\Extensions\Others\BloxentZrzur\Models\Place;
use Paymenter\Extensions\Others\BloxentZrzur\News;
use Paymenter\Extensions\Others\BloxentZrzur\Problem;
use Paymenter\Extensions\Others\BloxentZrzur\Refused;

class PlaceResource extends Resource
{
    protected static ?string $model = Place::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-hashtag';

    protected static string|\UnitEnum|null $navigationGroup = 'Zrzur';

    protected static ?string $modelLabel = 'channel';

    protected static ?string $slug = 'bloxent-zrzur-channels';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('Name, only for you')->required()->maxLength(100),
            Select::make('channel')->label('Channel')->options(fn (): array => Seen::channels())->searchable()->required()->helperText('Those the bot sees. It needs the right to write there.'),
            CheckboxList::make('events')->label('What it hears about')->options(News::EVENTS)->columns(2)->required(),
            Select::make('mention')->label('Call this role')->options(fn (): array => Seen::roles())->searchable()->placeholder('Nobody'),
            Toggle::make('who')->label('With names of customers and subjects of tickets')->default(false)->helperText('Only for channels that nobody but your team can read.'),
            Toggle::make('is_active')->label('On')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->emptyStateHeading('No channels yet')->emptyStateDescription('A new order, a new ticket: your team hears it in the chat.')
            ->columns([
                TextColumn::make('name')->label('Name')->searchable()->description(fn (Place $record): string => Seen::channels()[$record->channel] ?? $record->channel),
                TextColumn::make('events')->label('Hears about')->formatStateUsing(fn (string $state): string => News::EVENTS[$state] ?? $state)->listWithLineBreaks()->limitList(4),
                ToggleColumn::make('is_active')->label('On')->disabled(fn (Place $record): bool => ! auth()->user()?->can('update', $record)),
            ])
            ->recordActions([
                Action::make('try')->label('Send a test')->authorize('update')->action(function (Place $record): void {
                    try {
                        Api::send($record->channel, ['content' => __('bxzrzur::t.test', [], Api::text('language') ?: 'en')], 'bxshop-test-'.Str::random(16));
                        Notification::make()->title('It is in the channel')->success()->send();
                    } catch (Problem $why) {
                        Notification::make()->title($why->said())->danger()->send();
                    } catch (Refused $why) {
                        Notification::make()->title($why->getMessage())->danger()->send();
                    }
                }),
                EditAction::make(), DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => PlaceResource\Pages\ManagePlaces::route('/')];
    }
}
