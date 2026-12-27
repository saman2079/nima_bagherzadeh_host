<?php

declare(strict_types=1);

// sitemap.xml, robots.txt and the RSS feed (port of app/sitemap.ts, app/robots.ts, app/feed.xml).

/** Address of the site without a trailing slash: 'site_url' of config.php, or else the requested host. */
function site_url(): string
{
    $configured = rtrim((string) (app_config()['site_url'] ?? ''), '/');
    if ($configured !== '') {
        return $configured;
    }

    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if (!preg_match('/^[A-Za-z0-9.-]+(:\d+)?$/', $host)) {
        $host = 'localhost';
    }
    $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';

    return ($https ? 'https://' : 'http://') . $host;
}

function show_robots(): void
{
    header('Content-Type: text/plain; charset=UTF-8');
    // The test subdomain must never show up in search results next to the real site.
    if (strpos((string) parse_url(site_url(), PHP_URL_HOST), 'test.') === 0) {
        echo "User-agent: *\nDisallow: /\n";
        return;
    }
    echo "User-agent: *\nAllow: /\nDisallow: /admin\n\nSitemap: " . site_url() . "/sitemap.xml\n";
}

function show_sitemap(): void
{
    $base = site_url();
    $entry = static function (string $path, ?string $modified = null) use ($base): string {
        return '<url><loc>' . e($base . $path) . '</loc>'
            . ($modified === null ? '' : '<lastmod>' . e(substr($modified, 0, 10)) . '</lastmod>') . "</url>\n";
    };

    $xml = $entry('/') . $entry('/articles') . $entry('/work') . $entry('/about');
    foreach (published_posts(5000) as $post) {
        $xml .= $entry('/articles/' . $post['slug'], $post['date']);
    }
    foreach (published_videos(5000) as $video) {
        $xml .= $entry('/watch/' . rawurlencode($video['id']));
    }

    header('Content-Type: application/xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n" . $xml . '</urlset>';
}

function show_feed(): void
{
    $base = site_url();
    $items = '';
    foreach (published_posts(30) as $post) {
        $link = e($base . '/articles/' . $post['slug']);
        // Dates are stored in UTC.
        $items .= '<item><title>' . e($post['title']) . "</title><link>$link</link><guid>$link</guid>"
            . '<pubDate>' . gmdate(DATE_RSS, (int) strtotime($post['date'] . ' UTC')) . '</pubDate>'
            . '<description>' . e($post['excerpt']) . "</description></item>\n";
    }

    header('Content-Type: application/rss+xml; charset=UTF-8');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<rss version="2.0"><channel><title>نیما باقرزاده</title><link>' . e($base) . '</link>'
        . '<description>فیلم، مقاله و پشت‌صحنه</description><language>fa</language>' . "\n" . $items . '</channel></rss>';
}
