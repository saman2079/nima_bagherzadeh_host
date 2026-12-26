<?php /** @var array $post @var array $videos */ ?>
<main class="mx-auto w-full max-w-3xl px-6 py-16">
    <a href="/articles" class="mb-6 inline-flex items-center gap-1 text-sm text-muted transition hover:text-cyan">→ همه‌ی مقالات</a>
    <header>
        <div class="flex flex-wrap gap-3">
            <?php foreach ($post['tags'] as $tag): ?><span class="text-sm text-haze"><?= e($tag) ?></span><?php endforeach; ?>
        </div>
        <h1 class="mt-4 text-3xl font-bold leading-snug text-text md:text-5xl"><?= e($post['title']) ?></h1>
        <p class="mt-4 text-sm text-muted"><?= format_date($post['date']) ?> · <?= fa_digits($post['reading_minutes']) ?> دقیقه مطالعه</p>
    </header>

    <?php partial('poster', ['tone' => (int) $post['tone'], 'image' => $post['cover_url'], 'alt' => $post['title'], 'class' => 'mt-10 aspect-[16/9] rounded-2xl']); ?>

    <article class="mt-10 text-lg text-text/90">
        <div class="rich"><?= rich_text($post['body']) ?></div>
    </article>

    <?php if ($videos !== []): ?>
        <section class="mt-16" aria-labelledby="series-title">
            <h2 id="series-title" class="text-2xl font-bold text-text">ویدیوهای این مقاله</h2>
            <div class="mt-6 space-y-8">
                <?php foreach ($videos as $i => $video): ?>
                    <div>
                        <p class="mb-3 text-sm text-haze">قسمت <?= fa_digits($i + 1) ?> از <?= fa_digits(count($videos)) ?></p>
                        <?php partial('video_player', ['video' => $video, 'postSlug' => $post['slug']]); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>
