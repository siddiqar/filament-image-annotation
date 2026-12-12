<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Default Color Palette
    |--------------------------------------------------------------------------
    |
    | Colors assigned automatically by label hash and offered in the inline
    | label details palette.
    |
    */
    'palette' => [
        '#e11d48',
        '#d97706',
        '#0369a1',
        '#059669',
        '#7c3aed',
        '#db2777',
        '#0891b2',
        '#4f46e5',
    ],

    'locked_color' => '#64748b',

    'aspect_ratio' => '400 / 280',

    /*
    |--------------------------------------------------------------------------
    | Security
    |--------------------------------------------------------------------------
    |
    | Allow fetching local/private hosts when resolving image paths for
    | server-side auto-annotation callbacks. Keep false in production unless
    | images are hosted on an internal trusted network.
    |
    */
    'allow_private_image_hosts' => (bool) env('IMAGE_ANNOTATION_ALLOW_PRIVATE_IMAGE_HOSTS', false),
];
