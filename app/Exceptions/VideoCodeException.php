<?php

namespace App\Exceptions;

use RuntimeException;

/** A video code is invalid or taken, or the day's numbers are used up. Safe to show staff. */
class VideoCodeException extends RuntimeException {}
