<?php

return [

    /*
    | Generated public video codes: prefix + YYYYMMDD + 2-digit daily number,
    | e.g. V2026082201. The prefix keeps video codes distinct from 10-digit
    | certificate codes in a shared search box. Staff may also enter a code.
    | Format awaiting CIL confirmation.
    */
    'code_prefix' => env('VIDEO_CODE_PREFIX', 'V'),
    'code_digits' => 2,

    // Manually entered codes: letters, digits and hyphens only.
    'manual_code_pattern' => '/^[A-Za-z0-9][A-Za-z0-9\-]{2,31}$/',

    'import_max_rows' => (int) env('VIDEOGRAPHY_IMPORT_MAX_ROWS', 10000),
    'import_max_kb' => (int) env('VIDEOGRAPHY_IMPORT_MAX_KB', 20480),

    'media_folder' => 'Product videos',
];
