<?php

return [
    'hard_delete' => env('APP_ENTITY_HARD_DELETE', 30),
    'hard_delete_posts' => env('APP_ENTITY_HARD_DELETE_POSTS', 30),
    'logs' => env('APP_ENTITY_FULL_LOGS', 30),
    'logs_delete' => env('APP_ENTITY_LOGS_DELETE', 365),
    // Experimental flag
    'custom' => env('APP_CUSTOM_ENTITIES', false),
    'fulltext_premium_only' => (bool) env('FULLTEXT_PREMIUM_ONLY', false),
];
