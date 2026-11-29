<?php

namespace App\Filament\Resources\VideographyFields\Pages;

use App\Filament\Resources\VideographyFields\VideographyFieldResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageVideographyFields extends ManageRecords
{
    protected static string $resource = VideographyFieldResource::class;

    public function getSubheading(): ?string
    {
        return 'The Product Details shown beside each video. The starting list comes from the reference screenshot; CIL should confirm it. Drag to reorder.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add field')];
    }
}
