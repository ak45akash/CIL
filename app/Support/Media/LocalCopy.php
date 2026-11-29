<?php

namespace App\Support\Media;

use Closure;
use Illuminate\Support\Facades\Storage;

/** Gives processors a local filesystem path for a stored file, whatever the disk driver. */
final class LocalCopy
{
    /**
     * @template T
     *
     * @param  Closure(string): T  $callback
     * @return T
     */
    public static function of(string $disk, string $path, Closure $callback): mixed
    {
        $storage = Storage::disk($disk);

        if (config("filesystems.disks.{$disk}.driver") === 'local') {
            return $callback($storage->path($path));
        }

        $temp = tempnam(sys_get_temp_dir(), 'cil-media-');
        $out = fopen($temp, 'wb');
        stream_copy_to_stream($storage->readStream($path), $out);
        fclose($out);

        try {
            return $callback($temp);
        } finally {
            @unlink($temp);
        }
    }

    /** Hide filesystem locations from error messages shown in the admin. */
    public static function redact(string $message): string
    {
        $roots = array_filter([
            config('filesystems.disks.'.config('media.disk').'.root'),
            storage_path(),
            base_path(),
            sys_get_temp_dir(),
        ]);

        return str_replace($roots, '[storage]', $message);
    }
}
