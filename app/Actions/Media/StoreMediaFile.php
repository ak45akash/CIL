<?php

namespace App\Actions\Media;

use App\Enums\MediaKind;
use App\Enums\MediaProcessingStatus;
use App\Exceptions\DuplicateMediaException;
use App\Exceptions\MediaRejectedException;
use App\Jobs\ProcessMediaFile;
use App\Models\Media\MediaFile;
use App\Models\User;
use App\Support\Media\MediaInspector;
use App\Support\Media\MediaPaths;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Throwable;

/**
 * Adds a file to the media library. The original is copied byte-for-byte to
 * the private media disk and its SHA-256 checksum recorded; derivatives are
 * built afterwards by ProcessMediaFile.
 */
class StoreMediaFile
{
    public function __construct(private MediaInspector $inspector) {}

    /**
     * @param  array{title?: ?string, alt_text?: ?string, caption?: ?string, description?: ?string, folder_id?: ?int, is_public?: ?bool}  $attributes
     *
     * @throws MediaRejectedException|DuplicateMediaException|AuthorizationException
     */
    public function handle(User $actor, string $localPath, string $originalName, array $attributes = [], bool $allowDuplicate = false): MediaFile
    {
        if ($actor->cannot('create', MediaFile::class)) {
            throw new AuthorizationException;
        }

        [$kind, $mime, $extension, $size] = $this->validate($localPath);
        $sha256 = $this->inspector->sha256($localPath);

        if (! $allowDuplicate && ($existing = MediaFile::withTrashed()->where('sha256', $sha256)->first())) {
            throw new DuplicateMediaException($existing);
        }

        $uuid = (string) Str::uuid();
        $disk = config('media.disk');
        $path = MediaPaths::original($uuid, $extension);
        $dimensions = $kind === MediaKind::Image ? $this->inspector->imageDimensions($localPath) : null;

        $this->writeOriginal($disk, $path, $localPath, $sha256);

        try {
            $media = DB::transaction(function () use ($attributes, $kind, $uuid, $disk, $path, $originalName, $mime, $extension, $size, $sha256, $dimensions, $actor) {
                $media = new MediaFile([
                    'title' => filled($attributes['title'] ?? null) ? $attributes['title'] : self::titleFromFilename($originalName),
                    'alt_text' => $attributes['alt_text'] ?? null,
                    'caption' => $attributes['caption'] ?? null,
                    'description' => $attributes['description'] ?? null,
                    'folder_id' => $attributes['folder_id'] ?? null,
                    'is_public' => $attributes['is_public'] ?? $kind->publicByDefault(),
                ]);

                $media->forceFill([
                    'uuid' => $uuid,
                    'kind' => $kind,
                    'disk' => $disk,
                    'path' => $path,
                    'original_filename' => mb_substr(basename($originalName), 0, 255),
                    'mime_type' => $mime,
                    'extension' => $extension,
                    'size_bytes' => $size,
                    'sha256' => $sha256,
                    'width' => $dimensions['width'] ?? null,
                    'height' => $dimensions['height'] ?? null,
                    'processing_status' => MediaProcessingStatus::Pending,
                    'uploaded_by' => $actor->id,
                ])->save();

                return $media;
            });
        } catch (Throwable $e) {
            Storage::disk($disk)->delete($path);
            throw $e;
        }

        ProcessMediaFile::run($media);

        return $media->fresh();
    }

    /** @return array{MediaKind, string, string, int} */
    public function validate(string $localPath): array
    {
        if (! is_file($localPath) || ! is_readable($localPath)) {
            throw new MediaRejectedException('The uploaded file could not be read.');
        }

        $mime = $this->inspector->mimeType($localPath);
        $kind = MediaKind::fromMime($mime)
            ?? throw new MediaRejectedException("This file type ({$mime}) is not allowed. Upload a JPG, PNG, WebP, GIF or AVIF image, an MP4/WebM/MOV video, or a PDF.");

        $size = (int) filesize($localPath);
        if ($size === 0) {
            throw new MediaRejectedException('The file is empty.');
        }

        if ($size > $kind->maxBytes()) {
            throw new MediaRejectedException(sprintf(
                '%s files can be at most %s (this one is %s).',
                $kind->label(), Number::fileSize($kind->maxBytes()), Number::fileSize($size),
            ));
        }

        if ($kind === MediaKind::Image && $this->inspector->imageDimensions($localPath) === null) {
            throw new MediaRejectedException('The image appears to be damaged and could not be read.');
        }

        return [$kind, $mime, $kind->mimes()[$mime], $size];
    }

    /** Stream the original to storage and verify the stored bytes match. */
    public function writeOriginal(string $disk, string $path, string $localPath, string $sha256): void
    {
        $storage = Storage::disk($disk);
        $stream = fopen($localPath, 'rb');

        try {
            $storage->put($path, $stream);
        } finally {
            is_resource($stream) && fclose($stream);
        }

        $check = hash_init('sha256');
        hash_update_stream($check, $storage->readStream($path));

        if (! hash_equals($sha256, hash_final($check))) {
            $storage->delete($path);
            throw new MediaRejectedException('The file was not stored correctly (checksum mismatch). Please try again.');
        }
    }

    public static function titleFromFilename(string $name): string
    {
        // The uploaded name is the ID the jeweller gave the file; never rename it.
        $title = basename(trim($name));

        return mb_substr($title !== '' ? $title : 'Untitled', 0, 255);
    }
}
