<?php /** @var ?string $message @var bool $ok */ ?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>نصب</title>
    <style>
        body { margin: 0; padding: 2rem 1rem; background: #050c18; color: #eaf1fb; font: 16px/1.9 Tahoma, sans-serif; }
        main { max-width: 28rem; margin: 0 auto; }
        label { display: block; margin-block: 1rem .25rem; color: #94a7c2; }
        input, button { box-sizing: border-box; width: 100%; padding: .6rem; border-radius: .5rem; border: 1px solid #2f5c8f; background: #0d1a30; color: inherit; font: inherit; }
        button { margin-block-start: 1.5rem; background: #e0b070; color: #050c18; border: 0; cursor: pointer; }
        .ok { color: #5cc8ff; }
        .error { color: #e5484d; overflow-wrap: anywhere; }
    </style>
</head>
<body>
<main>
    <h1>نصب دیتابیس</h1>

    <?php if ($message !== null): ?>
        <p class="<?= $ok ? 'ok' : 'error' ?>"><?= e($message) ?></p>
    <?php endif; ?>

    <form method="post" action="/setup" enctype="multipart/form-data">
        <label for="setup_key">کلید نصب (از config.php)</label>
        <input id="setup_key" name="setup_key" type="password" required autocomplete="off" dir="ltr">

        <label for="email">ایمیل ادمین (برای ساخت حساب یا عوض کردن رمز؛ وگرنه خالی)</label>
        <input id="email" name="email" type="email" autocomplete="off" dir="ltr">

        <label for="password">رمز ادمین (۱۲ تا ۷۲ کاراکتر)</label>
        <input id="password" name="password" type="password" autocomplete="new-password" dir="ltr">

        <label for="content">فایل content.json (اختیاری؛ فقط روی دیتابیس خالی)</label>
        <input id="content" name="content" type="file" accept=".json,application/json">

        <button type="submit">اجرا</button>
    </form>
</main>
</body>
</html>
