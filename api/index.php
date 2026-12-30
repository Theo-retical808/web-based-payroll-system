<?php

// Ensure writable /tmp directories exist on Vercel's read-only serverless filesystem.
$tmpDirs = [
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/views',
    '/tmp/storage/logs',
    '/tmp/views',
    '/tmp/cache',
];

foreach ($tmpDirs as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

// Forward Vercel serverless requests to Laravel's front controller.
require __DIR__ . '/../public/index.php';
