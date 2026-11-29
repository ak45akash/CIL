<?php

namespace App\Filament\Resources\VideographyItems\Pages;

use App\Actions\Videography\VideographyManager;
use App\Exceptions\VideoCodeException;
use App\Filament\Resources\VideographyItems\VideographyItemResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class CreateVideographyItem extends CreateRecord
{
    protected static string $resource = VideographyItemResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $manual = ($data['code_mode'] ?? 'generate') === 'manual' ? ($data['manual_code'] ?? null) : null;
        $date = ! $manual && filled($data['code_date'] ?? null) ? Carbon::parse($data['code_date']) : null;

        try {
            return app(VideographyManager::class)->create(auth()->user(), $data, $date, $manual);
        } catch (VideoCodeException $e) {
            Notification::make()->danger()->title('Video not created')->body($e->getMessage())->persistent()->send();
            $this->halt();
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Draft video '.$this->getRecord()->video_code.' created';
    }
}
