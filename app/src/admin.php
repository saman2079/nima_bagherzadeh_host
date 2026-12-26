<?php

declare(strict_types=1);

// Admin panel routes (port of app/admin/ of the Next.js site). Every POST needs a CSRF token.

function route_admin(string $path): void
{
    header('Cache-Control: no-store');

    if ($path === '/admin/upload') {
        handle_upload();
        return;
    }

    start_session();
    $post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    $csrfOk = !$post || csrf_valid($_POST['_csrf'] ?? null);

    if ($path === '/admin/login') {
        admin_login($post, $csrfOk);
        return;
    }
    if (!is_admin()) {
        redirect('/admin/login');
        return;
    }
    if (!$csrfOk) {
        admin_page('message', ['message' => 'صفحه قدیمی شده بود. برگرد، صفحه را دوباره باز کن و دوباره بفرست.'], 'خطا', 403);
        return;
    }

    if ($path === '/admin') {
        admin_dashboard();
    } elseif ($path === '/admin/logout' && $post) {
        logout();
        redirect('/admin/login');
    } elseif ($path === '/admin/posts') {
        admin_posts();
    } elseif (preg_match('#^/admin/posts/(new|\d{1,10})$#', $path, $match)) {
        admin_post($match[1] === 'new' ? null : (int) $match[1], $post);
    } elseif (preg_match('#^/admin/posts/(\d{1,10})/delete$#', $path, $match) && $post) {
        db()->prepare('DELETE FROM posts WHERE id = ?')->execute([$match[1]]);
        redirect('/admin/posts');
    } elseif ($path === '/admin/videos') {
        admin_videos();
    } elseif (preg_match('#^/admin/videos/([A-Za-z0-9_-]{1,40})$#', $path, $match)) {
        admin_video($match[1] === 'new' ? null : $match[1], $post);
    } elseif (preg_match('#^/admin/videos/([A-Za-z0-9_-]{1,40})/delete$#', $path, $match) && $post) {
        db()->prepare('DELETE FROM videos WHERE id = ?')->execute([$match[1]]);
        redirect('/admin/videos');
    } elseif ($path === '/admin/settings') {
        admin_settings();
    } elseif (preg_match('#^/admin/settings/(content|hero|contact|profile|cinematic)$#', $path, $match) && $post) {
        admin_save_settings($match[1]);
    } else {
        admin_page('message', ['message' => 'صفحه پیدا نشد.'], 'پیدا نشد', 404);
    }
}

function redirect(string $path): void
{
    header('Location: ' . $path, true, 303);
}

function admin_page(string $view, array $data, string $title, int $status = 200): void
{
    ob_start();
    extract($data, EXTR_SKIP);
    require __DIR__ . '/../views/admin/' . $view . '.php';
    $body = (string) ob_get_clean();

    render('admin/layout', ['body' => $body, 'title' => $title], $status);
}

function admin_login(bool $post, bool $csrfOk): void
{
    if (is_admin()) {
        redirect('/admin');
        return;
    }
    $error = null;
    if ($post) {
        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $error = $csrfOk ? login($email, $password) : 'دوباره امتحان کن.';
        if ($error === null) {
            redirect('/admin');
            return;
        }
    }
    admin_page('login', ['error' => $error], 'ورود به پنل');
}

function admin_dashboard(): void
{
    $count = static function (string $sql): int {
        return (int) db()->query($sql)->fetchColumn();
    };
    admin_page('dashboard', ['stats' => [
        'مقاله‌ی منتشرشده' => $count("SELECT COUNT(*) FROM posts WHERE status = 'PUBLISHED'"),
        'پیش‌نویس'         => $count("SELECT COUNT(*) FROM posts WHERE status = 'DRAFT'"),
        'ویدیو'            => $count('SELECT COUNT(*) FROM videos'),
    ]], 'داشبورد');
}

// ---------- posts ----------

function admin_posts(): void
{
    $posts = db()->query(
        'SELECT p.id, p.title, p.status, COUNT(pv.video_id) AS videos FROM posts p
         LEFT JOIN post_videos pv ON pv.post_id = p.id
         GROUP BY p.id, p.title, p.status, p.updated_at ORDER BY p.updated_at DESC'
    )->fetchAll();
    admin_page('posts', ['posts' => $posts], 'مقالات');
}

function admin_post(?int $id, bool $submitted): void
{
    $existing = null;
    if ($id !== null) {
        $statement = db()->prepare('SELECT * FROM posts WHERE id = ?');
        $statement->execute([$id]);
        $existing = $statement->fetch();
        if ($existing === false) {
            admin_page('message', ['message' => 'مقاله پیدا نشد.'], 'پیدا نشد', 404);
            return;
        }
    }

    $error = null;
    if ($submitted) {
        try {
            save_post($existing);
            redirect('/admin/posts');
            return;
        } catch (InvalidArgumentException $invalid) {
            $error = $invalid->getMessage();
        } catch (PDOException $failed) {
            if ($failed->getCode() !== '23000') {
                throw $failed;
            }
            $error = 'این نامک قبلاً استفاده شده است.';
        }
    }

    if ($submitted) {
        // Show what was typed, so nothing is lost after an error.
        $text = static function (string $key): string {
            return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
        };
        $form = [
            'title' => $text('title'), 'slug' => $text('slug'), 'excerpt' => $text('excerpt'),
            'cover_url' => $text('cover_url'), 'tags' => $text('tags'), 'tone' => (int) $text('tone'),
            'status' => $text('status'), 'body' => $text('body'), 'video_ids' => (array) json_decode($text('video_ids'), true),
        ];
    } elseif ($existing !== null) {
        $links = db()->prepare('SELECT video_id FROM post_videos WHERE post_id = ? ORDER BY position');
        $links->execute([$id]);
        $form = [
            'title' => $existing['title'], 'slug' => $existing['slug'], 'excerpt' => $existing['excerpt'],
            'cover_url' => (string) $existing['cover_url'],
            'tags' => implode('، ', (array) json_decode($existing['tags'], true)),
            'tone' => (int) $existing['tone'], 'status' => $existing['status'], 'body' => $existing['body'],
            'video_ids' => $links->fetchAll(PDO::FETCH_COLUMN),
        ];
    } else {
        $form = [
            'title' => '', 'slug' => 'post-' . bin2hex(random_bytes(3)), 'excerpt' => '', 'cover_url' => '',
            'tags' => '', 'tone' => 0, 'status' => 'DRAFT', 'body' => '{"type":"doc","content":[]}', 'video_ids' => [],
        ];
    }

    $videos = db()->query('SELECT id, title FROM videos ORDER BY created_at DESC, id')->fetchAll();
    admin_page('post_form', ['id' => $id, 'form' => $form, 'videos' => $videos, 'error' => $error],
        $id === null ? 'مقاله‌ی جدید' : 'ویرایش مقاله');
}

function save_post($existing): void
{
    $title = field('title', 200, 'عنوان', true);
    $slug = strtolower(field('slug', 191, 'نامک', true));
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
        throw new InvalidArgumentException('نامک فقط حروف انگلیسی کوچک، عدد و خط تیره می‌پذیرد.');
    }
    $excerpt = field('excerpt', 400, 'چکیده');
    $cover = url_field('cover_url', 'تصویر کاور');
    $status = ($_POST['status'] ?? '') === 'PUBLISHED' ? 'PUBLISHED' : 'DRAFT';
    $tone = (int) number_field('tone', 0, 5, 0);

    $tags = preg_split('/[,،]/u', field('tags', 500, 'تگ‌ها'));
    $tags = array_slice(array_values(array_filter(array_map('trim', $tags), 'strlen')), 0, 12);

    $doc = json_field('body');
    if (!is_object($doc) || ($doc->type ?? '') !== 'doc') {
        throw new InvalidArgumentException('متن مقاله معتبر نیست.');
    }
    $doc->content = is_array($doc->content ?? null) ? $doc->content : [];

    // Keep the chosen order; ignore videos that were deleted in the meantime.
    $known = db()->query('SELECT id FROM videos')->fetchAll(PDO::FETCH_COLUMN);
    $chosen = json_field('video_ids');
    $videoIds = array_values(array_unique(array_intersect(array_filter((array) $chosen, 'is_string'), $known)));

    $now = gmdate('Y-m-d H:i:s');
    $publishedAt = $existing['published_at'] ?? ($status === 'PUBLISHED' ? $now : null);
    $values = [
        $slug, $title, $excerpt, $cover, $tone, to_json($tags), to_json($doc),
        reading_minutes($doc), $status, $publishedAt, $now,
    ];

    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($existing === null) {
            $pdo->prepare(
                'INSERT INTO posts (slug, title, excerpt, cover_url, tone, tags, body, reading_minutes,
                                    status, published_at, updated_at, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute(array_merge($values, [$now]));
            $postId = (int) $pdo->lastInsertId();
        } else {
            $postId = (int) $existing['id'];
            $pdo->prepare(
                'UPDATE posts SET slug = ?, title = ?, excerpt = ?, cover_url = ?, tone = ?, tags = ?, body = ?,
                        reading_minutes = ?, status = ?, published_at = ?, updated_at = ? WHERE id = ?'
            )->execute(array_merge($values, [$postId]));
            $pdo->prepare('DELETE FROM post_videos WHERE post_id = ?')->execute([$postId]);
        }
        $link = $pdo->prepare('INSERT INTO post_videos (post_id, video_id, position) VALUES (?, ?, ?)');
        foreach ($videoIds as $position => $videoId) {
            $link->execute([$postId, $videoId, $position]);
        }
        $pdo->commit();
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

/** About 200 words per minute, as on the Next.js site. */
function reading_minutes(object $doc): int
{
    $collect = static function ($node) use (&$collect): string {
        $text = is_string($node->text ?? null) ? $node->text : '';
        foreach ((array) ($node->content ?? []) as $child) {
            if (is_object($child)) {
                $text .= ' ' . $collect($child);
            }
        }
        return $text;
    };
    $words = preg_split('/\s+/u', $collect($doc), -1, PREG_SPLIT_NO_EMPTY);

    return max(1, (int) round(count($words ?: []) / 200));
}

// ---------- videos ----------

function admin_videos(): void
{
    $videos = db()->query(
        'SELECT v.id, v.title, v.duration_sec, v.is_published, COUNT(pv.post_id) AS posts FROM videos v
         LEFT JOIN post_videos pv ON pv.video_id = v.id
         GROUP BY v.id, v.title, v.duration_sec, v.is_published, v.created_at ORDER BY v.created_at DESC, v.id'
    )->fetchAll();
    admin_page('videos', ['videos' => $videos], 'ویدیوها');
}

function admin_video(?string $id, bool $submitted): void
{
    $existing = null;
    if ($id !== null) {
        $statement = db()->prepare('SELECT * FROM videos WHERE id = ?');
        $statement->execute([$id]);
        $existing = $statement->fetch();
        if ($existing === false) {
            admin_page('message', ['message' => 'ویدیو پیدا نشد.'], 'پیدا نشد', 404);
            return;
        }
    }

    $error = null;
    if ($submitted) {
        try {
            save_video($existing);
            redirect('/admin/videos');
            return;
        } catch (InvalidArgumentException $invalid) {
            $error = $invalid->getMessage();
        }
    }

    if ($submitted) {
        $text = static function (string $key): string {
            return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
        };
        $form = [
            'title' => $text('title'), 'description' => $text('description'),
            'minutes' => (int) $text('minutes'), 'seconds' => (int) $text('seconds'),
            'provider' => $text('provider'), 'embed_url' => $text('embed_url'), 'poster_url' => $text('poster_url'),
            'tone' => (int) $text('tone'), 'is_published' => isset($_POST['is_published']),
            'qualities' => $text('qualities'),
        ];
    } else {
        $seconds = (int) ($existing['duration_sec'] ?? 0);
        $form = [
            'title' => $existing['title'] ?? '', 'description' => $existing['description'] ?? '',
            'minutes' => intdiv($seconds, 60), 'seconds' => $seconds % 60,
            'provider' => $existing['provider'] ?? 'embed', 'embed_url' => (string) ($existing['embed_url'] ?? ''),
            'poster_url' => (string) ($existing['poster_url'] ?? ''), 'tone' => (int) ($existing['tone'] ?? 0),
            'is_published' => $existing === null || (bool) $existing['is_published'],
            'qualities' => (string) ($existing['qualities'] ?? '[]'),
        ];
    }

    admin_page('video_form', ['id' => $id, 'form' => $form, 'error' => $error],
        $id === null ? 'ویدیوی جدید' : 'ویرایش ویدیو');
}

function save_video($existing): void
{
    $title = field('title', 200, 'عنوان', true);
    $description = field('description', 1000, 'توضیح');
    $duration = (int) number_field('minutes', 0, 600, 0) * 60 + (int) number_field('seconds', 0, 59, 0);
    $provider = in_array($_POST['provider'] ?? '', ['file', 'embed'], true) ? $_POST['provider'] : 'mock';
    $embed = url_field('embed_url', 'آدرس ویدیو');
    if ($provider !== 'mock' && $embed === null) {
        throw new InvalidArgumentException('برای این نوع ویدیو آدرس لازم است.');
    }
    $poster = url_field('poster_url', 'پوستر');

    $qualities = [];
    foreach (array_slice((array) json_field('qualities'), 0, 8) as $quality) {
        $label = is_string($quality->label ?? null) ? trim($quality->label) : '';
        $url = safe_url($quality->url ?? null);
        if ($label === '' || mb_strlen($label) > 10 || $url === null) {
            throw new InvalidArgumentException('آدرس یکی از کیفیت‌ها معتبر نیست.');
        }
        $qualities[] = ['label' => $label, 'url' => $url];
    }

    $now = gmdate('Y-m-d H:i:s');
    $values = [
        $title, $description, $duration, $provider, $embed, $poster, (int) number_field('tone', 0, 5, 0),
        isset($_POST['is_published']) ? 1 : 0, $qualities === [] ? null : to_json($qualities), $now,
    ];

    if ($existing === null) {
        db()->prepare(
            'INSERT INTO videos (title, description, duration_sec, provider, embed_url, poster_url, tone,
                                 is_published, qualities, updated_at, created_at, id, provider_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute(array_merge($values, [$now, bin2hex(random_bytes(12)), $provider . '-' . bin2hex(random_bytes(4))]));
    } else {
        db()->prepare(
            'UPDATE videos SET title = ?, description = ?, duration_sec = ?, provider = ?, embed_url = ?,
                    poster_url = ?, tone = ?, is_published = ?, qualities = ?, updated_at = ? WHERE id = ?'
        )->execute(array_merge($values, [$existing['id']]));
    }
}

// ---------- settings ----------

function admin_settings(?string $failed = null, ?string $error = null): void
{
    $settings = site_settings();
    // After an error, show what was typed in that section.
    if ($failed === 'content' || $failed === 'contact' || $failed === 'hero') {
        $typed = array_filter($_POST, 'is_string');
        $settings[$failed] = array_merge($settings[$failed], array_intersect_key($typed, $settings[$failed]));
    } elseif ($failed === 'profile' && is_string($_POST['bio'] ?? null)) {
        $settings['bio'] = $_POST['bio'];
    }

    $saved = $_SESSION['saved'] ?? null;
    unset($_SESSION['saved']);

    admin_page('settings', ['settings' => $settings, 'saved' => $saved, 'failed' => $failed, 'error' => $error], 'تنظیمات');
}

function admin_save_settings(string $section): void
{
    try {
        $value = settings_value($section);
    } catch (InvalidArgumentException $invalid) {
        admin_settings($section, $invalid->getMessage());
        return;
    }

    db()->prepare(
        'INSERT INTO settings (name, value, updated_at) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE value = VALUES(value), updated_at = VALUES(updated_at)'
    )->execute([$section, to_json($value), gmdate('Y-m-d H:i:s')]);

    $_SESSION['saved'] = $section;
    redirect('/admin/settings#' . $section);
}

function settings_value(string $section): array
{
    switch ($section) {
        case 'profile':
            return ['bio' => field('bio', 5000, 'متن درباره')];

        case 'cinematic':
            return ['videoUrl' => url_field('videoUrl', 'آدرس ویدیو') ?? ''];

        case 'contact':
            $links = ['instagram' => 'اینستاگرام', 'telegram' => 'تلگرام', 'youtube' => 'یوتیوب',
                      'whatsapp' => 'واتساپ', 'aparat' => 'آپارات'];
            $value = [];
            foreach ($links as $key => $label) {
                $value[$key] = url_field($key, $label) ?? '';
            }
            $value['phone'] = field('phone', 30, 'شماره تماس');
            if (!preg_match('/^[0-9+\-\s()۰-۹]*$/u', $value['phone'])) {
                throw new InvalidArgumentException('شماره تماس معتبر نیست.');
            }
            $value['email'] = field('email', 120, 'ایمیل');
            if ($value['email'] !== '' && !filter_var($value['email'], FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('ایمیل معتبر نیست.');
            }
            return $value;

        case 'hero':
            return [
                'photo'  => url_field('photo', 'عکس') ?? '',
                'focusX' => number_field('focusX', 0, 100, 50),
                'focusY' => number_field('focusY', 0, 100, 12),
                'zoom'   => number_field('zoom', 1, 2.5, 1),
                'lightX' => number_field('lightX', 0, 100, 45),
                'lightY' => number_field('lightY', 0, 100, 40),
                'spread' => number_field('spread', 30, 120, 74),
                'side'   => ($_POST['side'] ?? '') === 'left' ? 'left' : 'right',
            ];

        default:
            $lengths = [
                'brandName' => 60, 'heroEyebrow' => 60, 'heroBefore' => 80, 'heroHighlight' => 60, 'heroAfter' => 80,
                'heroSubtitle' => 300, 'ctaPrimary' => 40, 'ctaSecondary' => 40, 'featuredTitle' => 60,
                'articlesTitle' => 60, 'aboutTitle' => 60, 'aboutFallback' => 3000, 'footerStart' => 80, 'footerEnd' => 80,
            ];
            $value = [];
            foreach ($lengths as $key => $max) {
                $value[$key] = field($key, $max, $key, $key === 'brandName');
            }
            $value['showSteps'] = isset($_POST['showSteps']);
            for ($i = 0; $i < 3; $i++) {
                $step = (array) ($_POST['steps'][$i] ?? []);
                $value['steps'][] = [
                    'title' => field('title', 60, 'عنوان مرحله', false, $step),
                    'text'  => field('text', 160, 'توضیح مرحله', false, $step),
                ];
            }
            return $value;
    }
}
