<?php

return [

    'disk' => env('MEDIA_DISK', 'media'),

    /*
    | Allowed uploads by kind. The MIME type is detected from file contents,
    | never trusted from the browser or the extension. SVG is deliberately
    | excluded (it can carry scripts). Sizes are in megabytes; the effective
    | limit is also capped by the server's PHP upload settings.
    */
    'kinds' => [
        'image' => [
            'label' => 'Image',
            'mimes' => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/avif' => 'avif'],
            'max_mb' => (int) env('MEDIA_MAX_IMAGE_MB', 25),
            'public_by_default' => true,
        ],
        'video' => [
            'label' => 'Video',
            'mimes' => ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'],
            'max_mb' => (int) env('MEDIA_MAX_VIDEO_MB', 1024),
            'public_by_default' => true,
        ],
        'pdf' => [
            'label' => 'PDF',
            'mimes' => ['application/pdf' => 'pdf'],
            'max_mb' => (int) env('MEDIA_MAX_PDF_MB', 50),
            // Reports/certificates: private unless deliberately made public.
            'public_by_default' => false,
        ],
    ],

    'images' => [
        // Responsive widths generated from each image (never upscaled).
        'widths' => [320, 640, 1024, 1600, 2400],
        // Derivatives are lossy WebP for fast delivery; the original is always kept untouched.
        'format' => env('MEDIA_IMAGE_FORMAT', 'webp'),
        'quality' => (int) env('MEDIA_IMAGE_QUALITY', 82),
        // Memory allowed while resizing; very large images fail safely if it isn't enough.
        'memory_limit' => env('MEDIA_IMAGE_MEMORY', '512M'),
        'max_pixels' => (int) env('MEDIA_IMAGE_MAX_PIXELS', 60_000_000),
    ],

    'video' => [
        // Used only to read duration/dimensions and grab a poster frame.
        // Transcoding is intentionally NOT done until hosting support is confirmed.
        'ffprobe' => env('FFPROBE_BINARY', 'ffprobe'),
        'ffmpeg' => env('FFMPEG_BINARY', 'ffmpeg'),
        'poster_at_seconds' => 1.0,
    ],

    // Run processing on the queue only when a reliable worker exists.
    'process_async' => (bool) env('MEDIA_PROCESS_ASYNC', false),

    // Browser cache lifetime for public files (they are immutable per version).
    'cache_seconds' => (int) env('MEDIA_CACHE_SECONDS', 60 * 60 * 24 * 30),
];
