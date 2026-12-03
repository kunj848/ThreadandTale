<?php
require_once __DIR__ . '/app.php';

return [
    'uri'      => env('MONGODB_URI', ''),
    'database' => env('MONGODB_DATABASE', 'threadandteals'),
];
