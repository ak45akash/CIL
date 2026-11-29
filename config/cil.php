<?php

return [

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

    /*
    | Contact details shown in the footer. Leave null until CIL approves them;
    | unapproved values are never displayed.
    */
    'contact' => [
        'email' => env('CIL_CONTACT_EMAIL'),
        'phone' => env('CIL_CONTACT_PHONE'),
        'address' => env('CIL_CONTACT_ADDRESS'),
    ],

    'tagline' => 'Leading Authority in Diamonds, Gemstones & Jewellery Identification and Visualisation',

    // Expose the component style guide at /styleguide (never in production).
    'styleguide_enabled' => env('CIL_STYLEGUIDE', false),
];
