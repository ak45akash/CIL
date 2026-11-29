<?php

namespace App\Exceptions;

use App\Models\Media\MediaFile;
use RuntimeException;

class DuplicateMediaException extends RuntimeException
{
    public function __construct(public readonly MediaFile $existing)
    {
        parent::__construct("An identical file is already in the library: “{$existing->title}”.");
    }
}
