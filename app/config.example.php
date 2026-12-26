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
    // Enables /setup. At least 16 random characters; empty it again after the import.
    'setup_key' => '',
];
