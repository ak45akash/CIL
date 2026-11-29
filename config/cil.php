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
        ['label' => 'Reports & Certifications', 'path' => '/reports-and-certifications'],
        ['label' => 'Videography', 'path' => '/videography'],
        ['label' => 'Blog', 'path' => '/blog'],
        ['label' => 'Contact', 'path' => '/contact'],
    ],

    // robots.txt: null = allow crawlers only in production; true/false to override.
    'allow_indexing' => env('CIL_ALLOW_INDEXING') === null ? null : filter_var(env('CIL_ALLOW_INDEXING'), FILTER_VALIDATE_BOOL),

    // Public certificate/video search. Off until the records phase is live.
    'search_enabled' => (bool) env('CIL_SEARCH_ENABLED', false),

    'tagline' => 'Leading Authority in Diamonds, Gemstones & Jewellery Identification and Visualisation',

    // Expose the component style guide at /styleguide (never in production).
    'styleguide_enabled' => env('CIL_STYLEGUIDE', false),
];
