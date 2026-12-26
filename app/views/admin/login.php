<?php
/** @var ?string $error */
$field = 'w-full rounded-xl border border-steel/40 bg-surface px-4 py-3 text-text outline-none transition focus:border-haze';
?>
<main class="flex min-h-[80dvh] items-center justify-center">
    <div class="w-full max-w-sm space-y-6 rounded-2xl border border-steel/30 bg-card/60 p-8 shadow-2xl shadow-black/30">
        <h1 class="text-xl font-semibold">ورود به پنل مدیریت</h1>
        <form method="post" action="/admin/login" class="space-y-4">
            <?= csrf_field() ?>
            <label class="block space-y-1.5">
                <span class="text-sm text-muted">ایمیل</span>
                <input name="email" type="email" autocomplete="username" required dir="ltr" class="<?= $field ?>">
            </label>
            <label class="block space-y-1.5">
                <span class="text-sm text-muted">رمز عبور</span>
                <input name="password" type="password" autocomplete="current-password" required dir="ltr" class="<?= $field ?>">
            </label>
            <?php if ($error !== null): ?><p role="alert" class="text-sm text-red-300"><?= e($error) ?></p><?php endif; ?>
            <button type="submit" class="w-full rounded-xl bg-accent px-4 py-3 font-medium text-bg transition hover:opacity-90">ورود</button>
        </form>
    </div>
</main>
