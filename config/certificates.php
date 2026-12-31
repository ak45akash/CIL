<?php

return [

    // YYYYMMDD + two-digit daily sequence.
    'code_pattern' => '/^(\d{4})(\d{2})(\d{2})(\d{2})$/',

    /*
    | What happens when a day's 99 numbers are used up. "block" refuses to
    | create more that day (never silently overflows). Awaiting CIL's decision.
    */
    'daily_overflow' => 'block',

    // Bulk CSV import. Imports run in the request, so keep files modest on shared hosting.
    'import_max_rows' => (int) env('CERTIFICATE_IMPORT_MAX_ROWS', 10000),
    'import_max_kb' => (int) env('CERTIFICATE_IMPORT_MAX_KB', 20480),

    // Folder used for report files uploaded from the certificates screen.
    'media_folder' => 'Certificate reports',
];
