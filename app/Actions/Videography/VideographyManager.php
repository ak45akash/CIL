<?php

namespace App\Actions\Videography;

use App\Enums\MediaKind;
use App\Enums\VideographyStatus;
use App\Exceptions\VideoCodeException;
use App\Models\Media\MediaFile;
use App\Models\User;
use App\Models\Videography\VideographyField;
use App\Models\Videography\VideographyItem;
use App\Support\Videography\VideoCode;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** All videography writes (admin screens and CSV import) go through here. */
class VideographyManager
{
    /**
     * @param  string|null  $manualCode  the code from the file name / entered by staff; never generated
     */
    public function create(User $actor, array $data, ?CarbonInterface $codeDate = null, ?string $manualCode = null, ?int $importRunId = null): VideographyItem
    {
        if ($actor->cannot('create', VideographyItem::class)) {
            throw new AuthorizationException;
        }

        $clean = $this->clean($data);

        return DB::transaction(function () use ($actor, $clean, $codeDate, $manualCode, $importRunId) {
            if (filled($manualCode)) {
                $code = VideoCode::validateManual($manualCode);
                if (VideoCode::isTaken($code)) {
                    throw new VideoCodeException("The video code {$code} is already used.");
                }
                VideoCode::registerExisting($code);
                $parsed = VideoCode::parseGenerated($code);
                $date = $parsed['date'] ?? null;
                $sequence = $parsed['sequence'] ?? null;
            } else {
                throw new VideoCodeException('The file name is the video ID. Upload the file with its ID as the file name, or enter the code. Codes are never generated or renamed by the website.');
            }

            $item = new VideographyItem;
            $item->forceFill([
                ...$clean,
                'video_code' => $code,
                'code_date' => $date?->format('Y-m-d'),
                'sequence' => $sequence,
                'status' => VideographyStatus::Draft,
                'import_run_id' => $importRunId,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ])->save();

            return $item;
        });
    }

    public function update(User $actor, VideographyItem $item, array $data): VideographyItem
    {
        if ($actor->cannot('update', $item)) {
            throw new AuthorizationException;
        }

        $item->forceFill([...$this->clean($data, $item), 'updated_by' => $actor->id])->save();

        return $item;
    }

    public function publish(User $actor, VideographyItem $item): VideographyItem
    {
        $this->authorizePublish($actor, $item);

        $video = $item->videoMedia;
        if (! $video || $video->trashed()) {
            throw ValidationException::withMessages(['video_media_id' => 'Add a video file before publishing.']);
        }

        return $this->setStatus($actor, $item, VideographyStatus::Published, 'published', 'Video published');
    }

    public function unpublish(User $actor, VideographyItem $item): VideographyItem
    {
        $this->authorizePublish($actor, $item);

        return $this->setStatus($actor, $item, VideographyStatus::Draft, 'unpublished', 'Video unpublished');
    }

    public function archive(User $actor, VideographyItem $item): VideographyItem
    {
        $this->authorizePublish($actor, $item);

        return $this->setStatus($actor, $item, VideographyStatus::Archived, 'archived', 'Video archived');
    }

    /**
     * A manager without delete rights asks for deletion: the video is
     * unpublished at once and marked, so an Admin can delete it for real or
     * publish it again. It is never deleted here.
     */
    public function requestDeletion(User $actor, VideographyItem $item): VideographyItem
    {
        if ($actor->cannot('requestDelete', $item)) {
            throw new AuthorizationException('You do not have permission to request video deletion.');
        }

        $item->forceFill([
            'status' => VideographyStatus::Draft,
            'deletion_requested_at' => now(),
            'deletion_requested_by' => $actor->id,
            'updated_by' => $actor->id,
        ])->save();

        activity('videography')->performedOn($item)->causedBy($actor)->event('deletion_requested')
            ->withProperties(['video_code' => $item->video_code])
            ->log("Deletion requested (unpublished for Admin review): {$item->video_code}");

        return $item;
    }

    /** Only for videos that have never been published (no links can exist yet). */
    public function changeCode(User $actor, VideographyItem $item, string $newCode): VideographyItem
    {
        if ($actor->cannot('changeCode', $item)) {
            throw new AuthorizationException('Codes of videos that have been published cannot be changed.');
        }

        $code = VideoCode::validateManual($newCode);
        if (VideoCode::isTaken($code)) {
            throw new VideoCodeException("The video code {$code} is already used.");
        }

        $old = $item->video_code;
        $parsed = VideoCode::parseGenerated($code);
        VideoCode::registerExisting($code);

        $item->forceFill([
            'video_code' => $code,
            'code_date' => $parsed['date'] ?? null,
            'sequence' => $parsed['sequence'] ?? null,
            'updated_by' => $actor->id,
        ])->save();

        activity('videography')->performedOn($item)->causedBy($actor)->event('code_changed')
            ->withProperties(['old' => $old, 'new' => $code])->log("Video code changed from {$old} to {$code}");

        return $item;
    }

    /** Keep known fields; validate numbers, media kinds and the Video ID. */
    public function clean(array $data, ?VideographyItem $existing = null): array
    {
        $clean = [];
        $errors = [];
        $fields = VideographyField::all()->keyBy('key');

        if (array_key_exists('details', $data)) {
            $details = $existing?->details ?? [];

            foreach ((array) $data['details'] as $key => $value) {
                if (! $field = $fields->get($key)) {
                    continue;
                }

                $value = is_string($value) ? trim($value) : $value;
                if ($value === '' || $value === null) {
                    unset($details[$key]);

                    continue;
                }

                $value = (string) $value;
                if ($field->type === 'number' && ! is_numeric(str_replace(',', '', $value))) {
                    $errors["details.{$key}"] = "{$field->label} must be a number.";
                } elseif (mb_strlen($value) > ($field->type === 'textarea' ? 2000 : 255)) {
                    $errors["details.{$key}"] = "{$field->label} is too long.";
                }

                $details[$key] = $field->type === 'number' ? str_replace(',', '', $value) : $value;
            }

            $clean['details'] = $details;
        }

        if (array_key_exists('hidden_fields', $data)) {
            $clean['hidden_fields'] = array_values(array_intersect((array) $data['hidden_fields'], $fields->keys()->all())) ?: null;
        }

        if (array_key_exists('video_id', $data)) {
            $videoId = trim((string) $data['video_id']);
            $videoId = $videoId === '' ? null : $videoId; // "0" is a valid Video ID
            if ($videoId !== null) {
                if (mb_strlen($videoId) > 64) {
                    $errors['video_id'] = 'The Video ID is too long.';
                } elseif (VideographyItem::withTrashed()->where('video_id', $videoId)->when($existing, fn ($q) => $q->whereKeyNot($existing->id))->exists()) {
                    $errors['video_id'] = "Video ID {$videoId} is already used by another video.";
                }
            }
            $clean['video_id'] = $videoId;
        }

        foreach (['video_media_id' => MediaKind::Video, 'poster_media_id' => MediaKind::Image] as $key => $kind) {
            if (array_key_exists($key, $data)) {
                $id = blank($data[$key]) ? null : (int) $data[$key];
                if ($id !== null && ! MediaFile::whereKey($id)->where('kind', $kind)->exists()) {
                    $errors[$key] = $kind === MediaKind::Video ? 'Choose a video file.' : 'The poster must be an image.';
                }
                $clean[$key] = $id;
            }
        }

        foreach (['title' => 255, 'description' => 5000, 'terms' => 2000, 'internal_notes' => 5000] as $key => $max) {
            if (array_key_exists($key, $data)) {
                $value = trim((string) $data[$key]);
                $value = $value === '' ? null : $value;
                if ($value !== null && mb_strlen($value) > $max) {
                    $errors[$key] = ucfirst(str_replace('_', ' ', $key)).' is too long.';
                }
                $clean[$key] = $value;
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $clean;
    }

    private function authorizePublish(User $actor, VideographyItem $item): void
    {
        if ($actor->cannot('publish', $item)) {
            throw new AuthorizationException('You do not have permission to publish videos.');
        }
    }

    private function setStatus(User $actor, VideographyItem $item, VideographyStatus $status, string $event, string $message): VideographyItem
    {
        $item->forceFill([
            'status' => $status,
            'published_at' => $status === VideographyStatus::Published ? ($item->published_at ?? now()) : $item->published_at,
            // Publishing again answers a deletion request: the mark clears.
            'deletion_requested_at' => $status === VideographyStatus::Published ? null : $item->deletion_requested_at,
            'deletion_requested_by' => $status === VideographyStatus::Published ? null : $item->deletion_requested_by,
            'updated_by' => $actor->id,
        ])->save();

        activity('videography')->performedOn($item)->causedBy($actor)->event($event)->log("{$message}: {$item->video_code}");

        return $item;
    }
}
