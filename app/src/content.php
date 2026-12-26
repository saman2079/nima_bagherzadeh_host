<?php

declare(strict_types=1);

// Read side of the public site: published content and settings with their defaults
// (mirrors lib/data.ts and lib/site-settings.ts of the Next.js site).

function published_posts(int $limit = 500): array
{
    $statement = db()->prepare(
        "SELECT * FROM posts WHERE status = 'PUBLISHED' ORDER BY published_at DESC, id DESC LIMIT ?"
    );
    $statement->bindValue(1, $limit, PDO::PARAM_INT);
    $statement->execute();

    return array_map('to_post', $statement->fetchAll());
}

function published_post(string $slug): ?array
{
    $statement = db()->prepare("SELECT * FROM posts WHERE slug = ? AND status = 'PUBLISHED'");
    $statement->execute([$slug]);
    $row = $statement->fetch();

    return $row === false ? null : to_post($row);
}

function published_videos(int $limit = 500): array
{
    $statement = db()->prepare(
        'SELECT * FROM videos WHERE is_published = 1 ORDER BY created_at DESC, id LIMIT ?'
    );
    $statement->bindValue(1, $limit, PDO::PARAM_INT);
    $statement->execute();

    return $statement->fetchAll();
}

function published_video(string $id): ?array
{
    $statement = db()->prepare('SELECT * FROM videos WHERE id = ? AND is_published = 1');
    $statement->execute([$id]);
    $row = $statement->fetch();

    return $row === false ? null : $row;
}

/** The published videos of an article, in series order. */
function post_videos(int $postId): array
{
    $statement = db()->prepare(
        'SELECT v.* FROM post_videos pv JOIN videos v ON v.id = pv.video_id
         WHERE pv.post_id = ? AND v.is_published = 1 ORDER BY pv.position'
    );
    $statement->execute([$postId]);

    return $statement->fetchAll();
}

function to_post(array $row): array
{
    $row['tags'] = array_filter((array) json_decode($row['tags'], true), 'is_string');
    $row['date'] = $row['published_at'] ?? $row['created_at'];

    return $row;
}

/** All settings at once: ['bio' => string, 'contact' => [], 'hero' => [], 'content' => [], 'video' => ?string] */
function site_settings(): array
{
    static $settings = null;
    if ($settings !== null) {
        return $settings;
    }

    $rows = [];
    foreach (db()->query('SELECT name, value FROM settings') as $row) {
        $rows[$row['name']] = (array) json_decode($row['value'], true);
    }

    $contact = [];
    foreach (['instagram', 'telegram', 'youtube', 'whatsapp', 'aparat', 'phone', 'email'] as $key) {
        $contact[$key] = text_or($rows['contact'][$key] ?? null, '');
    }

    $video = safe_url($rows['cinematic']['videoUrl'] ?? null);

    return $settings = [
        'bio'     => text_or($rows['profile']['bio'] ?? null, ''),
        'contact' => $contact,
        'hero'    => hero_settings($rows['hero'] ?? []),
        'content' => content_settings($rows['content'] ?? []),
        'video'   => $video,
    ];
}

function text_or($value, string $default): string
{
    return is_string($value) ? $value : $default;
}

function hero_settings(array $raw): array
{
    $number = static function (string $key, float $default, float $min, float $max) use ($raw): float {
        $value = $raw[$key] ?? null;

        return is_int($value) || is_float($value) ? (float) min($max, max($min, $value)) : $default;
    };

    return [
        'photo'  => safe_url($raw['photo'] ?? null) ?? '',
        'focusX' => $number('focusX', 50, 0, 100),
        'focusY' => $number('focusY', 12, 0, 100),
        'zoom'   => $number('zoom', 1, 1, 2.5),
        'lightX' => $number('lightX', 45, 0, 100),
        'lightY' => $number('lightY', 40, 0, 100),
        'spread' => $number('spread', 74, 30, 120),
        'side'   => ($raw['side'] ?? null) === 'left' ? 'left' : 'right',
    ];
}

function content_settings(array $raw): array
{
    $content = [
        'brandName'     => 'نیما باقرزاده',
        'heroEyebrow'   => 'FILMMAKER · CINEMATOGRAPHER',
        'heroBefore'    => 'داستان‌ها رو با',
        'heroHighlight' => 'نور و تصویر',
        'heroAfter'     => 'تعریف می‌کنم.',
        'heroSubtitle'  => 'نیما باقرزاده؛ فیلم‌ساز و فیلم‌بردار. فیلم‌ها، پشت‌صحنه‌ها و یادداشت‌هام اینجاست.',
        'ctaPrimary'    => 'تماشای کارها',
        'ctaSecondary'  => 'خواندن مقالات',
        'featuredTitle' => 'کارهای منتخب',
        'articlesTitle' => 'تازه‌ترین مقالات',
        'aboutTitle'    => 'درباره‌ی من',
        'aboutFallback' => "من نیما هستم. سال‌ها مدیریت محتوا و شبکه‌های اجتماعی کردم و حالا مسیرم رو به سمت فیلم‌سازی و فیلم‌برداری برگردوندم.\n\nعاشق نور، رنگ و روایت‌هایی‌ام که توی چند دقیقه یک حس رو منتقل می‌کنن.",
        'footerStart'   => '© نیما باقرزاده',
        'footerEnd'     => 'فیلم‌ساز و فیلم‌بردار',
    ];
    foreach ($content as $key => $default) {
        $content[$key] = text_or($raw[$key] ?? null, $default);
    }

    $steps = [
        ['title' => 'یه ویدیو انتخاب کن', 'text' => 'از بخش کارها یا از داخل مقاله‌ها.'],
        ['title' => 'تو سالن سینما ببین', 'text' => 'وارد سالن میشی و فیلم روی پرده پخش میشه.'],
        ['title' => 'مقاله‌ش رو بخون', 'text' => 'هر ویدیو یه یادداشت کامل کنارش داره.'],
    ];
    foreach ($steps as $index => $step) {
        foreach ($step as $key => $default) {
            $steps[$index][$key] = text_or($raw['steps'][$index][$key] ?? null, $default);
        }
    }

    $content['steps'] = $steps;
    $content['showSteps'] = !is_bool($raw['showSteps'] ?? null) || $raw['showSteps'];

    return $content;
}
