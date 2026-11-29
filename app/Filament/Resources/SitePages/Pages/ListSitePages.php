<?php

namespace App\Filament\Resources\SitePages\Pages;

use App\Filament\Resources\SitePages\SitePageResource;
use Filament\Resources\Pages\ListRecords;

class ListSitePages extends ListRecords
{
    protected static string $resource = SitePageResource::class;

    public function getSubheading(): ?string
    {
        return 'Edits are saved as a draft. Preview them, then publish to update the website.';
    }
}
