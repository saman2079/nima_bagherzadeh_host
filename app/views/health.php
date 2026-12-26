<?php /** @var array $report */ ?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>سلام | تست هاست</title>
    <style>
        body { margin: 0; padding: 2rem 1rem; background: #050c18; color: #eaf1fb; font: 16px/1.9 Tahoma, sans-serif; }
        main { max-width: 32rem; margin: 0 auto; }
        h2 { font-size: 1.1rem; margin-block-start: 2rem; color: #6fa3d8; }
        dl { margin: 0; }
        dl div { display: flex; justify-content: space-between; gap: 1rem; padding-block: .4rem; border-bottom: 1px solid #0f2240; }
        dt { color: #94a7c2; }
        dd { margin: 0; text-align: end; overflow-wrap: anywhere; }
        .missing { color: #e5484d; }
    </style>
</head>
<body>
<main>
    <h1>سلام! PHP روی هاست کار می‌کند.</h1>
    <p><a href="/" style="color:#6fa3d8">رفتن به سایت</a></p>

    <h2>سرور</h2>
    <dl>
        <div><dt>نسخه‌ی PHP</dt><dd dir="ltr"><?= e($report['php']) ?></dd></div>
        <div><dt>وب‌سرور</dt><dd dir="ltr"><?= e($report['server']) ?></dd></div>
        <div><dt>دیتابیس</dt><dd><?= e($report['database']) ?></dd></div>
        <div><dt>نسخه‌ی آپلودشده</dt><dd dir="ltr"><?= e($report['version']) ?></dd></div>
    </dl>

    <h2>افزونه‌ها</h2>
    <dl>
        <?php foreach ($report['extensions'] as $name => $extension): ?>
            <div>
                <dt dir="ltr"><?= e($name) ?> <small>(<?= e($extension['purpose']) ?>)</small></dt>
                <dd class="<?= $extension['loaded'] ? '' : 'missing' ?>"><?= $extension['loaded'] ? 'فعال' : 'غیرفعال' ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>

    <h2>اجازه‌ی نوشتن</h2>
    <dl>
        <?php foreach ($report['writable'] as $name => $ok): ?>
            <div><dt dir="ltr"><?= e($name) ?></dt><dd class="<?= $ok ? '' : 'missing' ?>"><?= $ok ? 'دارد' : 'ندارد' ?></dd></div>
        <?php endforeach; ?>
    </dl>

    <h2>محدودیت‌ها</h2>
    <dl>
        <?php foreach ($report['limits'] as $name => $value): ?>
            <div><dt dir="ltr"><?= e($name) ?></dt><dd dir="ltr"><?= e($value) ?></dd></div>
        <?php endforeach; ?>
    </dl>
</main>
</body>
</html>
