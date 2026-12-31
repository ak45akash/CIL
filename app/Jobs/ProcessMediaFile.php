<?php

namespace App\Jobs;

use App\Enums\MediaKind;
use App\Enums\MediaProcessingStatus;
use App\Models\Media\MediaDerivative;
use App\Models\Media\MediaFile;
use App\Support\Media\ImageProcessor;
use App\Support\Media\LocalCopy;
use App\Support\Media\MediaPaths;
use App\Support\Media\VideoProcessor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Builds derivatives for one media file. Safe to re-run: it replaces earlier derivatives. */
class ProcessMediaFile implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 600;

    public function __construct(public MediaFile $media) {}

    public static function run(MediaFile $media): void
    {
        config('media.process_async') ? self::dispatch($media) : self::dispatchSync($media);
    }

    public function handle(ImageProcessor $images, VideoProcessor $videos): void
    {
        $media = $this->media->fresh();
        if ($media === null) {
            return;
        }

        if ($media->kind === MediaKind::Pdf) {
            // PDFs are kept exactly as uploaded: optimisation could damage text, signatures or layout.
            $media->forceFill(['processing_status' => MediaProcessingStatus::NotRequired, 'processing_error' => null, 'processed_at' => now()])->save();

            return;
        }

        $media->forceFill(['processing_status' => MediaProcessingStatus::Processing, 'processing_error' => null])->save();

        try {
            $outputs = LocalCopy::of($media->disk, $media->path, function (string $local) use ($media, $images, $videos) {
                if ($media->kind === MediaKind::Image) {
                    return $images->makeDerivatives($media, $local);
                }

                $result = $videos->process($media, $local);
                if ($result['probe']) {
                    $media->forceFill([
                        'width' => $result['probe']['width'] ?? $media->width,
                        'height' => $result['probe']['height'] ?? $media->height,
                        'duration_seconds' => $result['probe']['duration'] ?? $media->duration_seconds,
                    ]);
                }

                return array_filter([$result['poster']]);
            });

            $this->storeDerivatives($media, $outputs);

            $media->forceFill([
                // Nothing generated (e.g. animated GIF, or no FFmpeg on the server): the original is used as-is.
                'processing_status' => $outputs === [] && ! ($media->isVideo() && $media->duration_seconds)
                    ? MediaProcessingStatus::NotRequired
                    : MediaProcessingStatus::Ready,
                'processing_error' => null,
                'processed_at' => now(),
            ])->save();
        } catch (Throwable $e) {
            report($e);
            $media->forceFill([
                'processing_status' => MediaProcessingStatus::Failed,
                'processing_error' => LocalCopy::redact($e->getMessage()),
                'processed_at' => now(),
            ])->save();
        }
    }

    /** @param list<array{variant: string, width: ?int, height: ?int, mime: string, path: string}> $outputs */
    private function storeDerivatives(MediaFile $media, array $outputs): void
    {
        $storage = Storage::disk($media->disk);
        $keep = [];

        try {
            foreach ($outputs as $output) {
                $extension = explode('/', $output['mime'])[1];
                $path = MediaPaths::derivative($media->uuid, $output['variant'], $extension, $media->created_at);
                $stream = fopen($output['path'], 'rb');
                $storage->put($path, $stream);
                is_resource($stream) && fclose($stream);

                MediaDerivative::updateOrCreate(
                    ['media_file_id' => $media->id, 'variant' => $output['variant']],
                    [
                        'disk' => $media->disk,
                        'path' => $path,
                        'mime_type' => $output['mime'],
                        'width' => $output['width'],
                        'height' => $output['height'],
                        'size_bytes' => filesize($output['path']),
                        'sha256' => hash_file('sha256', $output['path']),
                    ],
                );
                $keep[] = $output['variant'];
            }
        } finally {
            foreach ($outputs as $output) {
                @unlink($output['path']);
            }
        }

        $media->derivatives()->whereNotIn('variant', $keep)->get()->each(function (MediaDerivative $old) use ($storage) {
            $storage->delete($old->path);
            $old->delete();
        });
    }
}
