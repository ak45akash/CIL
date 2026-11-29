<?php

namespace App\Exceptions;

use RuntimeException;

/** An upload/replacement was refused. The message is safe to show to staff. */
class MediaRejectedException extends RuntimeException {}
