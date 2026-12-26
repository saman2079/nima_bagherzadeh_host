<?php
/** @var array $video */
$embed = safe_url($video['embed_url']);
$hall = '/watch/' . rawurlencode($video['id']) . (isset($postSlug) ? '?from=' . rawurlencode($postSlug) : '');
?>
<div class="glass sheen lift overflow-hidden rounded-3xl" data-player>
    <div class="relative aspect-video" data-frame>
        <?php partial('poster', [
            'tone' => (int) $video['tone'], 'image' => $video['poster_url'], 'alt' => $video['title'], 'class' => 'absolute inset-0',
            'inside' => static function () use ($video, $hall): void { ?>
                <a href="<?= e($hall) ?>" aria-label="ورود به سالن سینما: <?= e($video['title']) ?>" class="group absolute inset-0 flex items-center justify-center">
                    <span class="flex h-16 w-16 items-center justify-center rounded-full border border-white/25 bg-white/10 text-text shadow-[0_0_30px_rgba(92,200,255,0.35)] transition group-hover:scale-110 group-hover:border-accent group-hover:text-accent">
                        <?= icon('play', 'size-6') ?>
                    </span>
                </a>
                <span class="pointer-events-none absolute bottom-3 start-3 rounded-md bg-bg/70 px-2 py-0.5 text-xs text-text backdrop-blur"><?= format_duration((int) $video['duration_sec']) ?></span>
            <?php },
        ]); ?>
    </div>
    <div class="p-4">
        <h3 class="font-semibold text-text"><?= e($video['title']) ?></h3>
        <p class="mt-1 text-sm text-muted"><?= e($video['description']) ?></p>
        <div class="mt-3 flex flex-wrap gap-3 text-sm">
            <a href="<?= e($hall) ?>" class="text-accent hover:underline">تماشا در سالن سینما</a>
            <?php if ($embed !== null): ?>
                <button type="button" class="flex items-center gap-1 text-muted hover:text-text" data-quick
                        data-src="<?= e($embed) ?>" data-kind="<?= $video['provider'] === 'file' ? 'file' : 'embed' ?>" data-title="<?= e($video['title']) ?>">
                    <?= icon('zap', 'size-3.5', 2) ?> <span>پخش سریع کنار متن</span>
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>
