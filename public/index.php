<?php
// Front controller: the only PHP file inside the web root.
// The application lives outside the web root, so it can never be downloaded.
// This file must stay parsable by old PHP versions to be able to report them.

// Local development (php -S): let the built-in server deliver real static files.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($file !== __FILE__ && is_file($file)) {
        return false;
    }
}

if (version_compare(PHP_VERSION, '8.0.0', '<')) {
    http_response_code(500);
    exit('PHP 8.0+ is required. Current version: ' . PHP_VERSION);
}

// On the host the app folder is "nima_app", somewhere above the web root.
// The search depth covers both public_html/ and public_html/<subdomain>/.
$bootstrap = null;
$dir = __DIR__;
for ($level = 0; $level < 4; $level++) {
    $dir = dirname($dir);
    // "@": open_basedir may forbid looking above the account folder.
    if (@is_file($dir . '/nima_app/bootstrap.php')) {
        $bootstrap = $dir . '/nima_app/bootstrap.php';
        break;
    }
}

// Inside the repository the same folder is called "app".
if ($bootstrap === null && is_file(__DIR__ . '/../app/bootstrap.php')) {
    $bootstrap = __DIR__ . '/../app/bootstrap.php';
}

if ($bootstrap === null) {
    http_response_code(503);
    exit('Application folder not found.');
}

// The uploads folder lives here.
define('PUBLIC_DIR', __DIR__);

require $bootstrap;
