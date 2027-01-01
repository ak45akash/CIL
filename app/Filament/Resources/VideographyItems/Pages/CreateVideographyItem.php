<?php

namespace App\Filament\Resources\VideographyItems\Pages;

use App\Actions\Videography\VideographyManager;
use App\Exceptions\VideoCodeException;
use App\Filament\Resources\VideographyItems\VideographyItemResource;
use App\Models\Media\MediaFile;
use App\Support\Videography\VideoCode;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateVideographyItem extends CreateRecord
{
    protected static string $resource = VideographyItemResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $manual = filled($data['manual_code'] ?? null) ? trim((string) $data['manual_code']) : null;

        if ($manual === null) {
            // The file name is the ID, in any format. It is never renamed
            // and no code is generated: only a duplicate name is refused.
            $media = isset($data['video_media_id']) ? MediaFile::find($data['video_media_id']) : null;
            $stem = $media ? pathinfo((string) $media->original_filename, PATHINFO_FILENAME) : '';

            try {
                $manual = VideoCode::validateManual($stem);
            } catch (VideoCodeException) {
                Notification::make()->danger()->title('Video not created')
                    ->body('The file name is the video ID, in whatever format it was given. Enter the code above if the file has no name, and try again. The website never renames files or generates codes.')
                    ->persistent()->send();
                $this->halt();
            }

            if (VideoCode::isTaken($manual)) {
                Notification::make()->danger()->title('Video not created')
                    ->body("The ID {$manual} already exists. The file was not renamed; check the file name and upload it with its correct ID.")
                    ->persistent()->send();
                $this->halt();
            }
        }

        try {
            return app(VideographyManager::class)->create(auth()->user(), $data, null, $manual);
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
