<?php

return [

    /*
    | Fixed website pages (edited in the admin under Website pages).
    */
    'pages' => [
        'home' => ['path' => '/', 'label' => 'Home'],
        'about' => ['path' => '/about', 'label' => 'About'],
        'reports' => ['path' => '/reports-and-certifications', 'label' => 'Reports & Certifications'],
        'videography' => ['path' => '/videography', 'label' => 'Videography'],
        'contact' => ['path' => '/contact', 'label' => 'Contact'],
    ],

    /*
    | Main public navigation. Paths are placeholders until the public pages
    | and legacy QR routes are confirmed (see project plan).
    */
    'navigation' => [
        ['label' => 'Home', 'path' => '/'],
        ['label' => 'About', 'path' => '/about'],
        ['label' => 'Certification', 'path' => '/reports-and-certifications'],
        ['label' => 'Videography', 'path' => '/videography'],
        ['label' => 'Blog', 'path' => '/blog'],
        ['label' => 'Contact', 'path' => '/contact'],
    ],

    // robots.txt: null = allow crawlers only in production; true/false to override.
    'allow_indexing' => env('CIL_ALLOW_INDEXING') === null ? null : filter_var(env('CIL_ALLOW_INDEXING'), FILTER_VALIDATE_BOOL),

    // Public certificate/video search and result pages. In production they stay off (404) until
    // this is true; outside production they are always on so staff can test them.
    'search_enabled' => (bool) env('CIL_SEARCH_ENABLED', false),

    'records' => [
        // The one canonical public address is /?s=CODE, exactly as printed on QR codes
        // (already printed, cannot change). /verify is the search page; old
        // /certificate/{code} and /video/{code} page addresses 301 to /?s=CODE.
        // The certificate_path/video_path prefixes remain only for record file routes.
        'search_path' => 'verify',
        'certificate_path' => 'certificate',
        'video_path' => 'video',

        // Result pages are noindex unless CIL decides search engines should list them.
        'index_result_pages' => (bool) env('CIL_INDEX_RESULT_PAGES', false),

        /*
        | Old WordPress QR links, redirected (301) to the new result pages. Fill in once CIL sends
        | sample QR links. Each pattern is matched against the path + query string and must
        | capture the code as (?<code>…). type: certificate | video | any.
        |   ['pattern' => '#^/verification/\?id=(?<code>\d{10})$#', 'type' => 'certificate'],
        */
        'legacy_links' => [],
    ],

    'tagline' => 'Leading Authority in Diamonds, Gemstones & Jewellery Identification and Visualisation',

    // Expose the component style guide at /styleguide (never in production).
    'styleguide_enabled' => env('CIL_STYLEGUIDE', false),
];
