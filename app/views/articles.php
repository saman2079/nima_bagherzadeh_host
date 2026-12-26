<?php /** @var array $posts */ ?>
<main class="mx-auto w-full max-w-6xl px-6 py-16">
    <div class="reveal">
        <p class="text-xs tracking-[0.3em] text-cyan">JOURNAL</p>
        <h1 class="mt-2 text-4xl font-bold text-text">مقالات</h1>
        <p class="mt-3 text-muted">یادداشت‌ها، آموزش‌ها و پشت‌صحنه‌ها.</p>
    </div>
    <?php if ($posts === []): ?><p class="mt-16 text-center text-muted">هنوز مقاله‌ای منتشر نشده؛ به‌زودی.</p><?php endif; ?>
    <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($posts as $i => $post): ?>
            <div class="reveal" style="--delay: <?= min($i, 8) * 0.06 ?>s"><?php partial('post_card', ['post' => $post]); ?></div>
        <?php endforeach; ?>
    </div>
</main>
