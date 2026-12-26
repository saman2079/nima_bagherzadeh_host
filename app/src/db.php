<?php

declare(strict_types=1);

/** Contents of app/config.php, or null while it has not been created on the host. */
function app_config(): ?array
{
    static $config = false;
    if ($config === false) {
        $file = __DIR__ . '/../config.php';
        $config = is_file($file) ? require $file : null;
    }

    return $config;
}

/** The single database connection of a request, opened on first use. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $config = app_config()['db'] ?? null;
    if ($config === null) {
        throw new RuntimeException('app/config.php is missing or has no database settings.');
    }

    $connection = new PDO(
        sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $config['host'], $config['name']),
        $config['user'],
        $config['password'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
    // Store UTC, and fail loudly instead of silently cutting long values.
    $connection->exec("SET time_zone = '+00:00', sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");

    return $pdo = $connection;
}
