<?php
// Copy this file to config.php (same folder, on the host only) and fill it in.
// config.php is never committed and never overwritten by the deploy.

return [
    'db' => [
        'host'     => 'localhost',
        'name'     => '',
        'user'     => '',
        'password' => '',
    ],
    // Public address for the sitemap and feed, e.g. 'https://example.ir'. Empty: taken from the request.
    'site_url' => '',
    // Enables /setup. At least 16 random characters; empty it again after the import.
    'setup_key' => '',
];
