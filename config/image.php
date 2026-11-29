<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Image Compression Settings
    |--------------------------------------------------------------------------
    |
    | These settings control the default compression and resizing options
    | for different types of images throughout the application.
    |
    */

    'compression' => [
        'default' => [
            'quality' => 75,
            'max_width' => 1200,
            'max_height' => 800, // Set to null to maintain original aspect ratio
            'force_aspect_ratio' => true, // Always maintain aspect ratio
        ],
        'thumbnail' => [
            'quality' => 70,
            'max_width' => 300,
            'max_height' => null, // Set to null to maintain original aspect ratio
            'force_aspect_ratio' => true,
        ],
        'icon' => [
            'quality' => 75,
            'max_width' => 400,
            'max_height' => null, // Set to null to maintain original aspect ratio
            'force_aspect_ratio' => true,
        ],
        'editor' => [
            'quality' => 80,
            'max_width' => 1600,
            'max_height' => null, // Set to null to maintain original aspect ratio
            'force_aspect_ratio' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | WebP Support
    |--------------------------------------------------------------------------
    |
    | Enable WebP format support for better compression and performance.
    | This will generate WebP versions of images alongside original formats.
    |
    */
    'webp' => [
        'enabled' => false, // Set to true to enable WebP generation
        'quality' => 80,
    ],

    /*
    |--------------------------------------------------------------------------
    | Image Storage Paths
    |--------------------------------------------------------------------------
    |
    | Define the storage paths for different types of images.
    |
    */
    'paths' => [
        'uploads' => 'uploads',
        'albums' => 'uploads/albums',
        'editor' => 'images',
    ],
];
