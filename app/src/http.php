<?php

declare(strict_types=1);

/** Path of the current request without the query string and trailing slash. */
function request_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if (!is_string($path)) {
        return '/';
    }

    return '/' . trim($path, '/');
}

/** Escape a value for HTML. Every dynamic value printed in a view goes through this. */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Render app/views/<view>.php with the given variables. */
function render(string $view, array $data = [], int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    extract($data, EXTR_SKIP);
    require __DIR__ . '/../views/' . $view . '.php';
}
