<?php

namespace Paymenter\Extensions\Others\BloxentZrzur\Admin\Resources\PlaceResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Paymenter\Extensions\Others\BloxentZrzur\Admin\Resources\PlaceResource;

class ManagePlaces extends ManageRecords
{
    protected static string $resource = PlaceResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
