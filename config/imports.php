<?php

return [
    // Days before imports are pruned.
    'prune' => env('CAMPAIGN_IMPORTS_PRUNE', 90),
    'markdown_max_files' => 500,
    'markdown_max_bytes' => 50 * 1024 * 1024,
    'markdown_max_uncompressed_bytes' => 100 * 1024 * 1024,
    'csv_max_bytes' => 50 * 1024 * 1024,
    'backup_max_bytes' => 512 * 1024 * 1024,
];
