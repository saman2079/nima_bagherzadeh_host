<?php

declare(strict_types=1);

// One-time import of GET /api/public/content (version 1) from the Next.js site.
// JSON is decoded into objects, not arrays, so that "{}" inside article bodies stays "{}".

function create_tables(PDO $pdo): void
{
    $sql = (string) file_get_contents(__DIR__ . '/../schema.sql');
    $sql = (string) preg_replace('/^\s*--.*$/m', '', $sql);

    foreach (preg_split('/;\s*$/m', $sql) as $statement) {
        if (trim($statement) !== '') {
            $pdo->exec($statement);
        }
    }
}

/**
 * All or nothing. Refuses to run on a database that already has content,
 * so it can never overwrite what was edited in the admin panel.
 *
 * @return array{posts: int, videos: int}
 */
function import_content(PDO $pdo, string $json): array
{
    $data = json_decode($json, false, 128, JSON_THROW_ON_ERROR);
    if (!is_object($data) || ($data->version ?? null) !== 1
        || !is_array($data->posts ?? null) || !is_array($data->videos ?? null)
        || !is_object($data->settings ?? null)) {
        throw new InvalidArgumentException('این فایل خروجی سایت (نسخه‌ی ۱) نیست.');
    }

    foreach (['posts', 'videos', 'settings'] as $table) {
        if ((int) $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn() > 0) {
            throw new InvalidArgumentException('دیتابیس از قبل محتوا دارد؛ ایمپورت انجام نشد.');
        }
    }

    $pdo->beginTransaction();
    try {
        import_videos($pdo, $data->videos);
        import_posts($pdo, $data->posts);
        import_settings($pdo, $data->settings);
        $pdo->commit();
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }

    return ['posts' => count($data->posts), 'videos' => count($data->videos)];
}

function import_videos(PDO $pdo, array $videos): void
{
    $insert = $pdo->prepare(
        'INSERT INTO videos (id, title, description, duration_sec, poster_url, tone, provider,
                             provider_id, embed_url, qualities, is_published, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)'
    );
    $now = time();

    foreach (array_values($videos) as $index => $video) {
        // The export is newest first and has no dates: one second apart keeps the order.
        $created = gmdate('Y-m-d H:i:s', $now - $index);
        $insert->execute([
            $video->id,
            $video->title,
            $video->description,
            $video->durationSec,
            $video->poster,
            $video->tone,
            $video->provider,
            $video->providerId,
            $video->embedUrl,
            empty($video->qualities) ? null : to_json($video->qualities),
            $created,
            $created,
        ]);
    }
}

function import_posts(PDO $pdo, array $posts): void
{
    $insert = $pdo->prepare(
        "INSERT INTO posts (slug, title, excerpt, cover_url, tone, tags, body, reading_minutes,
                            status, published_at, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'PUBLISHED', ?, ?, ?)"
    );
    $link = $pdo->prepare('INSERT INTO post_videos (post_id, video_id, position) VALUES (?, ?, ?)');

    foreach ($posts as $post) {
        $published = (new DateTimeImmutable($post->publishedAt))
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');

        $insert->execute([
            $post->slug,
            $post->title,
            $post->excerpt,
            $post->cover,
            $post->tone,
            to_json($post->tags),
            to_json($post->body),
            $post->readingMinutes,
            $published,
            $published,
            $published,
        ]);

        $postId = (int) $pdo->lastInsertId();
        foreach (array_values($post->videoIds) as $position => $videoId) {
            $link->execute([$postId, $videoId, $position]);
        }
    }
}

/** Same keys and shapes as the Setting table of the Next.js site. */
function import_settings(PDO $pdo, object $settings): void
{
    $rows = [
        'profile'   => (object) ['bio' => $settings->bio],
        'contact'   => $settings->contact,
        'hero'      => $settings->hero,
        'content'   => $settings->content,
        'cinematic' => (object) ['videoUrl' => $settings->cinematicVideoUrl],
    ];

    $insert = $pdo->prepare('INSERT INTO settings (name, value, updated_at) VALUES (?, ?, ?)');
    foreach ($rows as $name => $value) {
        $insert->execute([$name, to_json($value), gmdate('Y-m-d H:i:s')]);
    }
}

function to_json($value): string
{
    return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}
