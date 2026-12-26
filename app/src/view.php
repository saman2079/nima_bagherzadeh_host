<?php

declare(strict_types=1);

/** Print app/views/partials/<name>.php. */
function partial(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require __DIR__ . '/../views/partials/' . $name . '.php';
}

/**
 * Render a view inside the site layout.
 * $meta: title, description, chrome (header and footer; false for the full-screen hall).
 */
function page(string $view, array $data = [], array $meta = []): void
{
    ob_start();
    extract($data, EXTR_SKIP);
    require __DIR__ . '/../views/' . $view . '.php';
    $body = (string) ob_get_clean();

    render('layout', ['body' => $body, 'meta' => $meta]);
}

/** URL of a static file, changing with every deploy so browsers can cache it for long. */
function asset(string $path): string
{
    static $version = null;
    if ($version === null) {
        $file = __DIR__ . '/../version.txt';
        $version = is_file($file) ? trim((string) file_get_contents($file)) : 'local';
    }

    return '/assets/' . $path . '?v=' . rawurlencode($version);
}

/** Inline icon (Lucide paths, ISC licence) and the social brand glyphs of the old site. */
function icon(string $name, string $class = 'size-5', float $width = 1.8): string
{
    static $paths = [
        'house'        => '<path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .7-1.5l7-6a2 2 0 0 1 2.6 0l7 6A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
        'file-text'    => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4M10 9H8M16 13H8M16 17H8"/>',
        'clapperboard' => '<path d="M20.2 6 3 11l-.9-2.4c-.3-1.1.3-2.2 1.3-2.5l13.5-4c1.1-.3 2.2.3 2.5 1.3Z"/><path d="m6.2 5.3 3.1 3.9M12.4 3.4l3.1 4M3 11h18v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/>',
        'user'         => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'play'         => '<polygon points="6 3 20 12 6 21" fill="currentColor"/>',
        'zap'          => '<path d="M13 2 3 14h9l-1 8 10-12h-9z"/>',
        'mail'         => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-9 5.7a2 2 0 0 1-2 0L2 7"/>',
        'phone'        => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
        'arrow-right'  => '<path d="M5 12h14M12 5l7 7-7 7"/>',
        'skip-forward' => '<polygon points="5 4 15 12 5 20"/><path d="M19 5v14"/>',
        'scan' => '<path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/>',
        'crosshair' => '<circle cx="12" cy="12" r="10"/><path d="M22 12h-4M6 12H2M12 6V2M12 22v-4"/>',
        'lightbulb' => '<path d="M15 14c.2-1 .7-1.7 1.5-2.5A6 6 0 1 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5M9 18h6M10 22h4"/>',
        'sparkles' => '<path d="m12 3 1.9 5.8L20 11l-6.1 2.2L12 19l-1.9-5.8L4 11l6.1-2.2zM19 3v4M21 5h-4"/>',
        'pause' => '<rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/>',
        'rewind' => '<polygon points="11 19 2 12 11 5"/><polygon points="22 19 13 12 22 5"/>',
        'fast-forward' => '<polygon points="13 19 22 12 13 5"/><polygon points="2 19 11 12 2 5"/>',
        'rotate-ccw' => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.7 2.7L3 8"/><path d="M3 3v5h5"/>',
        'book-open' => '<path d="M12 7v14M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z"/>',
        'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        'speaker' => '<rect x="4" y="2" width="16" height="20" rx="2"/><circle cx="12" cy="14" r="4"/><path d="M12 6h.01"/>',
        'volume' => '<path d="M11 5 6 9H2v6h4l5 4zM15.5 8.5a5 5 0 0 1 0 7M19 5a10 10 0 0 1 0 14"/>',
        'volume-x' => '<path d="M11 5 6 9H2v6h4l5 4zM22 9l-6 6M16 9l6 6"/>',
        'maximize'     => '<path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/>',
        'instagram'    => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="0.9" fill="currentColor" stroke="none"/>',
        'telegram'     => '<path d="M21 4 3 11l5.5 2L10 19l3-4 5 4z"/><path d="M8.5 13 21 4"/>',
        'youtube'      => '<rect x="2.5" y="5.5" width="19" height="13" rx="4"/><path d="m10 9.5 5 2.5-5 2.5z" fill="currentColor"/>',
        'whatsapp'     => '<path d="M4 20l1.2-4A8 8 0 1 1 8.2 19z"/><path d="M9 9c0 3 3 6 6 6l1.2-1.3-2-1-1 .7c-1-.4-2-1.4-2.4-2.4l.7-1-1-2z"/>',
        'aparat'       => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2.2"/><circle cx="12" cy="6.5" r="1.4"/><circle cx="7.3" cy="14.5" r="1.4"/><circle cx="16.7" cy="14.5" r="1.4"/>',
    ];

    return '<svg aria-hidden="true" viewBox="0 0 24 24" class="' . e($class) . '" fill="none" stroke="currentColor"'
        . ' stroke-width="' . $width . '" stroke-linecap="round" stroke-linejoin="round">' . $paths[$name] . '</svg>';
}
