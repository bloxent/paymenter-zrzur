<?php

namespace Paymenter\Extensions\Others\BloxentZrzur\Admin\Resources;

use App\Models\Product;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentZrzur\Admin\Seen;
use Paymenter\Extensions\Others\BloxentZrzur\Models\Person;
use Paymenter\Extensions\Others\BloxentZrzur\Models\Role;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-user-star-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Zrzur';

    protected static ?string $modelLabel = 'role';

    protected static ?string $slug = 'bloxent-zrzur-roles';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('Name, only for you')->required()->maxLength(100)->placeholder('Customers'),
            Select::make('role')->label('Role')->options(fn (): array => Seen::roles(true))->searchable()->required()->helperText('Roles with power over the server are not in the list: nobody should be able to buy one.'),
            Select::make('products')->label('For customers of')->multiple()->options(fn (): array => Product::orderBy('name')->pluck('name', 'id')->all())->placeholder('Any product')->helperText('They wear it while one of these services is running.'),
            Toggle::make('is_active')->label('On')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        // After a change everybody is looked at again.
        $again = fn () => Person::query()->update(['looked_at' => null]);

        return $table->emptyStateHeading('No roles yet')->emptyStateDescription('Customers who connect their account get a role, and lose it when their service ends.')
            ->columns([
                TextColumn::make('name')->label('Name')->searchable()->description(fn (Role $record): string => Seen::roles()[$record->role] ?? $record->role),
                TextColumn::make('products')->label('For customers of')->formatStateUsing(fn (string $state): string => once(fn () => Product::pluck('name', 'id'))[$state] ?? "#$state")->listWithLineBreaks()->limitList(4)->placeholder('Any product'),
                ToggleColumn::make('is_active')->label('On')->disabled(fn (Role $record): bool => ! auth()->user()?->can('update', $record))->afterStateUpdated($again),
            ])
            ->recordActions([EditAction::make()->after($again), DeleteAction::make()->modalDescription('People who wear it keep it. Turn it off first and wait a while, if it should be taken from them.')]);
    }

    public static function getPages(): array
    {
        return ['index' => RoleResource\Pages\ManageRoles::route('/')];
    }
}
