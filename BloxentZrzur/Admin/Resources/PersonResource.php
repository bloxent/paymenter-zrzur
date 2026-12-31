<?php

namespace Paymenter\Extensions\Others\BloxentZrzur\Admin\Resources;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentZrzur\Models\Person;
use Paymenter\Extensions\Others\BloxentZrzur\People;
use Paymenter\Extensions\Others\BloxentZrzur\Problem;
use Paymenter\Extensions\Others\BloxentZrzur\Refused;

class PersonResource extends Resource
{
    protected static ?string $model = Person::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-links-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Zrzur';

    protected static ?string $modelLabel = 'connected person';

    protected static ?string $pluralModelLabel = 'connected people';

    protected static ?string $slug = 'bloxent-zrzur-people';

    protected static ?int $navigationSort = 4;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->modifyQueryUsing(fn ($query) => $query->with('user'))->emptyStateHeading('Nobody yet')->emptyStateDescription('Customers connect themselves on their account page.')
            ->columns([
                TextColumn::make('user.email')->label('Customer')->searchable(),
                TextColumn::make('name')->label('In Zrzur')->searchable()->description(fn (Person $record): string => $record->zrzur_id),
                TextColumn::make('looked_at')->label('Roles looked at')->since()->placeholder('Not yet')->description(fn (Person $record): ?string => $record->problem),
            ])
            ->recordActions([
                Action::make('look')->label('Look now')->authorize('update')->action(function (Person $record): void {
                    try {
                        People::roles($record);
                        $record->refresh()->problem ? Notification::make()->title($record->problem)->warning()->send() : Notification::make()->title('The roles are right')->success()->send();
                    } catch (Problem $why) {
                        Notification::make()->title($why->said())->danger()->send();
                    } catch (Refused $why) {
                        Notification::make()->title($why->getMessage())->danger()->send();
                    }
                }),
                Action::make('end')->label('End')->color('danger')->authorize('update')->requiresConfirmation()->modalDescription('Their roles from the shop are taken off. They can connect again.')->action(fn (Person $record) => People::unlink($record)),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => PersonResource\Pages\ManagePeople::route('/')];
    }
}
