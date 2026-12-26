<?php /** @var array $posts */ ?>
<main class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">مقالات</h1>
        <a href="/admin/posts/new" class="inline-flex items-center justify-center rounded-xl bg-accent px-5 py-2.5 font-medium text-bg transition hover:opacity-90">مقاله‌ی جدید</a>
    </div>
    <?php if ($posts === []): ?><p class="text-muted">هنوز مقاله‌ای نیست.</p><?php endif; ?>
    <ul class="divide-y divide-steel/20 rounded-2xl border border-steel/30">
        <?php foreach ($posts as $post): $published = $post['status'] === 'PUBLISHED'; ?>
            <li>
                <a href="/admin/posts/<?= (int) $post['id'] ?>" class="flex items-center justify-between gap-4 px-5 py-4 transition hover:bg-card/40">
                    <span class="truncate"><?= e($post['title']) ?></span>
                    <span class="flex shrink-0 items-center gap-4 text-sm text-muted">
                        <span><?= fa_digits($post['videos']) ?> ویدیو</span>
                        <span class="<?= $published ? 'text-haze' : 'text-accent' ?>"><?= $published ? 'منتشر شده' : 'پیش‌نویس' ?></span>
                    </span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</main>
