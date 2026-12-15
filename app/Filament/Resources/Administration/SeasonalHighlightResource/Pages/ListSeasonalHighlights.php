<?php

namespace App\Filament\Resources\Administration\SeasonalHighlightResource\Pages;

use App\Filament\Resources\Administration\SeasonalHighlightResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSeasonalHighlights extends ListRecords
{
    protected static string $resource = SeasonalHighlightResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
