<?php

declare(strict_types=1);

// Errors go to the server log, never to the visitor.
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

date_default_timezone_set('Asia/Tehran');

require __DIR__ . '/src/http.php';
require __DIR__ . '/src/view.php';
require __DIR__ . '/src/format.php';
require __DIR__ . '/src/richtext.php';
require __DIR__ . '/src/content.php';
require __DIR__ . '/src/pages.php';
require __DIR__ . '/src/db.php';
require __DIR__ . '/src/import.php';
require __DIR__ . '/src/setup.php';
require __DIR__ . '/src/health.php';
require __DIR__ . '/src/auth.php';
require __DIR__ . '/src/input.php';
require __DIR__ . '/src/upload.php';
require __DIR__ . '/src/admin.php';
require __DIR__ . '/src/presence.php';
require __DIR__ . '/src/seo.php';

set_exception_handler(static function (Throwable $error): void {
    error_log((string) $error);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
    }
    echo 'خطایی رخ داد. لطفاً کمی بعد دوباره تلاش کنید.';
});

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header_remove('X-Powered-By');

route(request_path());
