<?php

namespace App\Filament\Resources\MediaFiles\Pages;

use App\Filament\Resources\MediaFiles\Actions\UploadMediaAction;
use App\Filament\Resources\MediaFiles\MediaFileResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Session;

class ListMediaFiles extends ListRecords
{
    protected static string $resource = MediaFileResource::class;

    /** grid | list, remembered per staff session. */
    #[Session]
    public string $viewMode = 'grid';

    public function setViewMode(string $mode): void
    {
        $this->viewMode = in_array($mode, ['grid', 'list'], true) ? $mode : 'grid';
        $this->resetTable();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('grid')
                ->label('Grid')->icon(Heroicon::OutlinedSquares2x2)->color(fn () => $this->viewMode === 'grid' ? 'primary' : 'gray')
                ->outlined(fn () => $this->viewMode !== 'grid')
                ->action(fn () => $this->setViewMode('grid')),
            Action::make('list')
                ->label('List')->icon(Heroicon::OutlinedListBullet)->color(fn () => $this->viewMode === 'list' ? 'primary' : 'gray')
                ->outlined(fn () => $this->viewMode !== 'list')
                ->action(fn () => $this->setViewMode('list')),
            UploadMediaAction::make(),
        ];
    }
}
