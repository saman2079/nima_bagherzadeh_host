<?php /** @var array $videos */ ?>
<main class="space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">ویدیوها</h1>
        <a href="/admin/videos/new" class="inline-flex items-center justify-center rounded-xl bg-accent px-5 py-2.5 font-medium text-bg transition hover:opacity-90">ویدیوی جدید</a>
    </div>
    <?php if ($videos === []): ?><p class="text-muted">هنوز ویدیویی نیست.</p><?php endif; ?>
    <ul class="divide-y divide-steel/20 rounded-2xl border border-steel/30">
        <?php foreach ($videos as $video): ?>
            <li>
                <a href="/admin/videos/<?= e($video['id']) ?>" class="flex items-center justify-between gap-4 px-5 py-4 transition hover:bg-card/40">
                    <span class="truncate"><?= e($video['title']) ?></span>
                    <span class="flex shrink-0 items-center gap-4 text-sm text-muted">
                        <span><?= format_duration((int) $video['duration_sec']) ?></span>
                        <span><?= fa_digits($video['posts']) ?> مقاله</span>
                        <span class="<?= $video['is_published'] ? 'text-haze' : 'text-accent' ?>"><?= $video['is_published'] ? 'منتشر شده' : 'مخفی' ?></span>
                    </span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</main>
