<?php /** @var array $post */ ?>
<a href="/articles/<?= e($post['slug']) ?>" class="group glass sheen lift block overflow-hidden rounded-3xl">
    <?php partial('poster', ['tone' => (int) $post['tone'], 'image' => $post['cover_url'], 'alt' => $post['title'], 'class' => 'aspect-[16/9]']); ?>
    <div class="p-5">
        <div class="flex flex-wrap gap-2">
            <?php foreach ($post['tags'] as $tag): ?><span class="text-xs text-haze"><?= e($tag) ?></span><?php endforeach; ?>
        </div>
        <h3 class="mt-2 text-lg font-semibold text-text transition-colors group-hover:text-accent"><?= e($post['title']) ?></h3>
        <p class="mt-2 text-sm text-muted"><?= e($post['excerpt']) ?></p>
        <p class="mt-4 text-xs text-muted"><?= format_date($post['date']) ?> · <?= fa_digits($post['reading_minutes']) ?> دقیقه مطالعه</p>
    </div>
</a>
