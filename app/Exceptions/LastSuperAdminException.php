<?php

namespace App\Exceptions;

use RuntimeException;

class LastSuperAdminException extends RuntimeException
{
    public static function make(): self
    {
        return new self('This is the last active Super Admin. Add or activate another Super Admin first.');
    }
}
