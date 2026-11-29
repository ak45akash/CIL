<?php

namespace App\Exceptions;

use RuntimeException;

/** A certificate code is invalid, taken, or the day's numbers are used up. Safe to show staff. */
class CertificateCodeException extends RuntimeException {}
