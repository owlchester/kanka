<?php

return [
    'benefits' => [
        'admin' => 3,
        'standard' => [
            'Kobold' => 0,
            'Goblin' => 0,
            'Owlbear' => 1,
            'Wyvern' => 3,
            'Elemental' => 7,
        ],
        'legacy' => [
            'Kobold' => 0,
            'Goblin' => 1,
            'Owlbear' => 3,
            'Wyvern' => 6,
            'Elemental' => 10,
        ],
    ],

    'maps' => [
        'zoom' => [
            'default' => [
                'min' => -10,
                'max' => 10,
            ],
            'real' => [
                'min' => 0,
                'max' => 18,
            ],
            'tile' => [
                'min' => 8,
                'max' => 13,
            ],
        ],
    ],

    'campaigns' => [
        'premium' => env('APP_PREMIUM', false),
        /**
         * Limits in place for standard campaigns. Premium campaigns are unlimited
         */
        'members' => env('APP_MEMBER_LIMIT', 10),
        'roles' => env('APP_ROLE_LIMIT', 3),
        'bookmarks' => env('APP_BOOKMARK_LIMIT', 3),

        /**
         * Entities have a limited number of files (a type of entity_asset) available on each entity
         */
        'files' => [
            'standard' => env('APP_FILE_LIMIT', 3),
            'premium' => env('APP_PREMIUM_FILE_LIMIT', 20),
        ],
        /**
         * Number of custom modules allowed per subscription tier.
         */
        'modules' => [
            'premium' => env('APP_MODULE_LIMIT', 5),
            'wyvern' => env('APP_WYVERN_MODULE_LIMIT', 10),
            'elemental' => env('APP_ELEMENTAL_MODULE_LIMIT', 20),
        ],

        /**
         * Number of custom styles allowed per subscription tier.
         */
        'styles' => [
            'premium' => env('APP_STYLE_LIMIT', 45),
            'wyvern' => env('APP_WYVERN_STYLE_LIMIT', 100),
            'elemental' => env('APP_ELEMENTAL_STYLE_LIMIT', 100),
        ],

        'export' => 6, // hours after which exports get deleted
        'maps' => [
            // Maximum number of groups per map
            'groups' => [
                'standard' => 1,
                'premium' => 20,
            ],
            'layers' => [
                'standard' => 1,
                'premium' => 20,
            ],
        ],
        'logs' => [
            'standard' => 7,
            'premium' => 180,
        ],
        'conversations' => [
            'message_length' => [
                'standard' => 4000,
                'premium' => 10000,
            ],
        ],
        'aliases' => env('APP_ALIAS_LIMIT', 2),
        'web' => 10,
    ],

    /**
     * Default file upload size for standard user, in MB
     */
    'filesize' => [
        'image' => [
            'standard' => env('APP_IMAGE_SIZE_MB', 3),
            'owlbear' => env('APP_IMAGE_SIZE_OWLBEAR_MB', 10),
            'wyvern' => env('APP_IMAGE_SIZE_WYVERN_MB', 50),
            'elemental' => env('APP_IMAGE_SIZE_ELEMENTAL_MB', 100),
            'admin' => env('APP_IMAGE_SIZE_ADMIN_MB', 50),
        ],
        'map' => env('APP_MAP_SIZE_MB', 5),
    ],

    'gallery' => [
        'standard' => env('APP_GALLERY_STANDARD', 150 * 1024),
        'premium' => env('APP_GALLERY_PREMIUM', 3 * 1024 * 1024),
        'wyvern' => env('APP_GALLERY_WYVERN', 10 * 1024 * 1024),
        'elemental' => env('APP_GALLERY_ELEMENTAL', 25 * 1024 * 1024),
        // 'premium' => 20 * 1024,
    ],

    'pagination' => env('APP_PAGINATION', 15),

    'api' => [
        // Throttling values of requests per minute before a 421 "back down" response is thrown
        'throttle' => [
            'subscriber' => env('API_THROTTLE_SUBSCRIBER_LIMIT', 90),
            'default' => env('API_THROTTLE_LIMIT', 30),
        ],
    ],
];
