<?php /** @var array $videos */ ?>
<main class="mx-auto w-full max-w-6xl px-6 py-16">
    <div class="reveal">
        <p class="text-xs tracking-[0.3em] text-cyan">FILMS</p>
        <h1 class="mt-2 text-4xl font-bold text-text">کارها</h1>
        <p class="mt-3 text-muted">فیلم‌های کوتاه، پشت‌صحنه‌ها و ویدیوهای آموزشی.</p>
    </div>
    <?php if ($videos === []): ?><p class="mt-16 text-center text-muted">هنوز ویدیویی منتشر نشده؛ به‌زودی.</p><?php endif; ?>
    <div class="mt-10 grid gap-6 md:grid-cols-2">
        <?php foreach ($videos as $i => $video): ?>
            <div class="reveal" style="--delay: <?= min($i, 8) * 0.06 ?>s"><?php partial('video_player', ['video' => $video]); ?></div>
        <?php endforeach; ?>
    </div>
</main>
