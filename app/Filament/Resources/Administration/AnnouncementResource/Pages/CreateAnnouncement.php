<?php

namespace App\Filament\Resources\Administration\AnnouncementResource\Pages;

use App\Filament\Resources\Administration\AnnouncementResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAnnouncement extends CreateRecord
{
    protected static string $resource = AnnouncementResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
