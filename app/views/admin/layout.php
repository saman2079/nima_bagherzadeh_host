<?php /** @var string $body @var string $title */ ?>
<!doctype html>
<html lang="fa" dir="rtl" class="h-full antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf" content="<?= e(csrf_token()) ?>">
    <title><?= e($title) ?> | پنل مدیریت</title>
    <link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
    <script src="<?= e(asset('js/site.js')) ?>" defer></script>
    <script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</head>
<body class="min-h-full flex flex-col">
<div class="mx-auto w-full max-w-5xl px-6 py-8">
    <?php if (isset($_SESSION['admin_id'])): ?>
        <header class="mb-8 flex flex-wrap items-center justify-between gap-4 border-b border-steel/30 pb-4">
            <nav class="flex flex-wrap gap-5 text-sm" aria-label="منوی پنل">
                <?php foreach (['/admin' => 'داشبورد', '/admin/posts' => 'مقالات', '/admin/videos' => 'ویدیوها', '/admin/settings' => 'تنظیمات'] as $href => $label): ?>
                    <a href="<?= $href ?>" class="text-muted transition hover:text-text"><?= $label ?></a>
                <?php endforeach; ?>
                <a href="/" class="text-haze">مشاهده سایت</a>
            </nav>
            <form method="post" action="/admin/logout">
                <?= csrf_field() ?>
                <button type="submit" class="text-sm text-muted transition hover:text-text">خروج</button>
            </form>
        </header>
    <?php endif; ?>
    <?= $body ?>
</div>
</body>
</html>
