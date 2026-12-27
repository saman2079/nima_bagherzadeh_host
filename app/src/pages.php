<?php

declare(strict_types=1);

function route(string $path): void
{
    if ($path === '/admin' || strpos($path, '/admin/') === 0) {
        route_admin($path);
    } elseif ($path === '/') {
        page('home', ['posts' => published_posts(3), 'videos' => published_videos(3), 'settings' => site_settings()]);
    } elseif ($path === '/work') {
        page('work', ['videos' => published_videos()], [
            'title' => 'کارها', 'description' => 'فیلم‌های کوتاه، پشت‌صحنه‌ها و ویدیوهای آموزشی.',
        ]);
    } elseif ($path === '/articles') {
        page('articles', ['posts' => published_posts()], [
            'title' => 'مقالات', 'description' => 'یادداشت‌ها و آموزش‌های فیلم‌سازی، نورپردازی و رنگ‌بندی.',
        ]);
    } elseif (preg_match('#^/articles/([a-z0-9-]{1,191})$#', $path, $match)) {
        show_article($match[1]);
    } elseif (preg_match('#^/watch/([A-Za-z0-9_-]{1,40})$#', $path, $match)) {
        show_watch($match[1]);
    } elseif ($path === '/robots.txt') {
        show_robots();
    } elseif ($path === '/sitemap.xml') {
        show_sitemap();
    } elseif ($path === '/feed.xml') {
        show_feed();
    } elseif ($path === '/presence') {
        handle_presence();
    } elseif ($path === '/about') {
        page('about', ['settings' => site_settings()], [
            'title' => 'درباره', 'description' => 'نیما باقرزاده، فیلم‌ساز و فیلم‌بردار.',
        ]);
    } elseif ($path === '/health') {
        render('health', ['report' => health_report()]);
    } elseif ($path === '/setup') {
        handle_setup();
    } else {
        render('404', [], 404);
    }
}

function show_article(string $slug): void
{
    $post = published_post($slug);
    if ($post === null) {
        render('404', [], 404);
        return;
    }
    page('article', ['post' => $post, 'videos' => post_videos((int) $post['id'])], [
        'title' => $post['title'], 'description' => $post['excerpt'],
    ]);
}

function show_watch(string $id): void
{
    $video = published_video($id);
    if ($video === null) {
        render('404', [], 404);
        return;
    }
    // Set when the visitor came from an article: the hall then links back to it.
    $from = $_GET['from'] ?? null;
    $article = is_string($from) && preg_match('/^[a-z0-9-]{1,191}$/', $from) ? published_post($from) : null;

    page('watch', ['video' => $video, 'article' => $article], [
        'title' => $video['title'], 'description' => $video['description'], 'chrome' => false,
    ]);
}
