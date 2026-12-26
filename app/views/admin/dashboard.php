<?php /** @var array $stats */ ?>
<main class="space-y-8">
    <h1 class="text-2xl font-bold">داشبورد</h1>
    <div class="grid gap-4 sm:grid-cols-3">
        <?php foreach ($stats as $label => $value): ?>
            <div class="rounded-2xl border border-steel/30 bg-card/50 p-5">
                <p class="text-3xl font-bold text-accent"><?= fa_digits($value) ?></p>
                <p class="mt-1 text-sm text-muted"><?= e($label) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="flex flex-wrap gap-3">
        <a href="/admin/posts/new" class="inline-flex items-center justify-center rounded-xl bg-accent px-5 py-2.5 font-medium text-bg transition hover:opacity-90">مقاله‌ی جدید</a>
        <a href="/admin/videos/new" class="inline-flex items-center justify-center rounded-xl border border-steel/50 px-4 py-2 text-sm text-text transition hover:border-haze">ویدیوی جدید</a>
    </div>
</main>
