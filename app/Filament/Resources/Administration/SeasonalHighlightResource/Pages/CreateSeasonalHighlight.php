<?php

namespace App\Filament\Resources\Administration\SeasonalHighlightResource\Pages;

use App\Filament\Resources\Administration\SeasonalHighlightResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSeasonalHighlight extends CreateRecord
{
    protected static string $resource = SeasonalHighlightResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
