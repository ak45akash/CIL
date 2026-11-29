<?php

/*
 * Local development shim (copied to vendor/autoload.php by dev/setup.sh).
 * The real Composer vendor directory lives on the internal disk because the
 * project drive is exFAT. Not used in production, where vendor/ is real.
 */
$vendorDir = getenv('CIL_VENDOR_DIR') ?: (getenv('HOME') ?: posix_getpwuid(posix_getuid())['dir']).'/.cil-india-deps/vendor';

putenv('COMPOSER_VENDOR_DIR='.$vendorDir);
putenv('APP_BASE_PATH='.dirname(__DIR__)); // Laravel otherwise infers the base path from the vendor dir
$_ENV['APP_BASE_PATH'] = $_SERVER['APP_BASE_PATH'] = dirname(__DIR__);
$_ENV['COMPOSER_VENDOR_DIR'] = $_SERVER['COMPOSER_VENDOR_DIR'] = $vendorDir;

return require $vendorDir.'/autoload.php';
