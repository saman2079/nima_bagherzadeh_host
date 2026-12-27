<?php
/** @var string $body @var array $meta */
$settings = site_settings();
$brand = $settings['content']['brandName'];
$chrome = $meta['chrome'] ?? true;
$title = isset($meta['title']) ? $meta['title'] . ' | نیما باقرزاده' : 'نیما باقرزاده | فیلم‌ساز و فیلم‌بردار';
$description = $meta['description'] ?? 'وب‌سایت شخصی نیما باقرزاده؛ فیلم، مقاله و پشت‌صحنه.';
?>
<!doctype html>
<html lang="fa" dir="rtl" class="h-full antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <meta name="description" content="<?= e($description) ?>">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="fa_IR">
    <meta property="og:site_name" content="نیما باقرزاده">
    <meta property="og:title" content="<?= e($title) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:url" content="<?= e(site_url() . request_path()) ?>">
    <link rel="canonical" href="<?= e(site_url() . request_path()) ?>">
    <link rel="alternate" type="application/rss+xml" title="نیما باقرزاده" href="/feed.xml">
    <script>document.documentElement.classList.add('js')</script>
    <link rel="preload" href="/assets/fonts/TRYVesterbro-Regular.ttf" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
    <script src="<?= e(asset('js/site.js')) ?>" defer></script>
</head>
<body class="min-h-full flex flex-col">
    <?php if ($chrome): ?>
        <canvas data-cinematic="<?= e($settings['video'] ?? '') ?>" aria-hidden="true" class="pointer-events-none fixed inset-0 -z-10 h-full w-full"></canvas>
        <?php partial('header', ['brand' => $brand]); ?>
    <?php endif; ?>

    <div class="page-in flex flex-1 flex-col"><?= $body ?></div>

    <?php if ($chrome): ?>
        <?php partial('footer', ['settings' => $settings]); ?>
        <script src="<?= e(asset('js/cinematic.js')) ?>" defer></script>
    <?php else: ?>
        <script src="<?= e(asset('js/theater.js')) ?>" defer></script>
    <?php endif; ?>
</body>
</html>
