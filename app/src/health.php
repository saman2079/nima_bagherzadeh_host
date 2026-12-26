<?php

declare(strict_types=1);

/**
 * Facts about the host that decide how the next stages are built.
 * Temporary: remove together with views/health.php before the final switch.
 */
function health_report(): array
{
    // Extension => what we need it for.
    $needed = [
        'pdo_mysql' => 'database',
        'mbstring'  => 'Persian text',
        'json'      => 'article bodies and settings',
        'fileinfo'  => 'checking uploaded files',
        'gd'        => 'resizing images',
    ];

    $extensions = [];
    foreach ($needed as $name => $purpose) {
        $extensions[$name] = ['purpose' => $purpose, 'loaded' => extension_loaded($name)];
    }

    $limits = [];
    foreach (['upload_max_filesize', 'post_max_size', 'memory_limit', 'max_execution_time'] as $key) {
        $limits[$key] = (string) ini_get($key);
    }

    // Written by the deploy workflow: the commit that is currently on the host.
    $versionFile = __DIR__ . '/../version.txt';
    $version = is_file($versionFile) ? trim((string) file_get_contents($versionFile)) : 'local';

    return [
        'php'        => PHP_VERSION,
        'server'     => (string) ($_SERVER['SERVER_SOFTWARE'] ?? 'unknown'),
        'version'    => $version,
        'extensions' => $extensions,
        'limits'     => $limits,
        'database'   => database_status(),
        'writable'   => [
            'uploads' => is_writable(PUBLIC_DIR . '/uploads') || is_writable(PUBLIC_DIR),
            'storage' => is_writable(__DIR__ . '/../storage') || is_writable(__DIR__ . '/..'),
        ],
    ];
}

/** Public page, so no error details here: they are in the server log. */
function database_status(): string
{
    if (app_config() === null) {
        return 'config.php ساخته نشده';
    }
    try {
        return 'وصل (' . db()->getAttribute(PDO::ATTR_SERVER_VERSION) . ')';
    } catch (Throwable $error) {
        error_log((string) $error);
        return 'وصل نشد';
    }
}
