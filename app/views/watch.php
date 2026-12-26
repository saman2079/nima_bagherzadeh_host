<?php
// Cinema hall (port of components/video/CinemaTheater.tsx): the 2D hall below, or the 3D one
// (partials/hall3d.php) when the browser can draw it and the video is a file or a sample.
/** @var array $video @var ?array $article */
$embed = safe_url($video['embed_url']);
$isFile = $video['provider'] === 'file' && $embed !== null;
?>
<?php if (in_array($video['provider'], ['file', 'mock'], true)) {
    partial('hall3d', ['video' => $video, 'article' => $article]);
} ?>
<noscript><style>.theater-curtain, .theater-lights { display: none } .theater-caption { opacity: 1 !important }</style></noscript>
<div class="theater fixed inset-0 z-50 overflow-hidden bg-black text-text" data-theater data-stage="dark">
    <div class="theater-lights pointer-events-none absolute inset-0"></div>
    <div class="theater-beam pointer-events-none absolute inset-x-0 top-0 h-[85%]"></div>
    <canvas data-dust aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full"></canvas>

    <div class="absolute inset-x-0 top-[9%] mx-auto w-[min(92vw,1100px,115dvh)]">
        <div class="theater-screen relative aspect-video overflow-hidden rounded-md bg-black" data-screen>
            <?php if ($isFile): ?>
                <video src="<?= e($embed) ?>" controls playsinline preload="none" <?php if (safe_url($video['poster_url'])): ?>poster="<?= e($video['poster_url']) ?>"<?php endif; ?> class="absolute inset-0 h-full w-full bg-black"></video>
            <?php else: ?>
                <?php partial('poster', [
                    'tone' => (int) $video['tone'], 'image' => $video['poster_url'], 'alt' => $video['title'], 'class' => 'absolute inset-0',
                    'inside' => $embed !== null ? null : static function (): void { ?>
                        <p class="absolute inset-x-0 bottom-6 text-center text-sm text-muted">این ویدیو نمونه است؛ فایل واقعی از پنل اضافه می‌شود.</p>
                    <?php },
                ]); ?>
                <?php if ($embed !== null): ?>
                    <!-- Inserted by theater.js once the curtains are open. -->
                    <template data-embed><iframe src="<?= e($embed) ?>" title="<?= e($video['title']) ?>" class="absolute inset-0 h-full w-full" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe></template>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <div class="theater-caption mt-6">
            <h1 class="text-xl font-bold md:text-2xl"><?= e($video['title']) ?></h1>
            <p class="mt-1 text-sm text-muted"><?= format_duration((int) $video['duration_sec']) ?> · <?= e($video['description']) ?></p>
        </div>
    </div>

    <div class="theater-curtain theater-curtain-start pointer-events-none absolute inset-y-0 start-0 w-1/2"></div>
    <div class="theater-curtain theater-curtain-end pointer-events-none absolute inset-y-0 end-0 w-1/2"></div>

    <div class="pointer-events-none absolute inset-x-0 bottom-0 h-[22%]" aria-hidden="true">
        <?php foreach ([0, 1] as $row): ?>
            <div class="absolute inset-x-0 flex justify-center gap-3" style="bottom: <?= $row * 38 - 14 ?>%; opacity: <?= 0.9 - $row * 0.2 ?>">
                <?php for ($i = 0; $i < 14; $i++): ?>
                    <span class="block h-16 w-14 rounded-t-3xl bg-[#05090f]" style="transform: scale(<?= 1 + $row * 0.25 ?>); box-shadow: 0 -2px 0 rgba(117,150,181,0.08)"></span>
                <?php endfor; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="absolute inset-x-0 top-0 z-10 flex items-center justify-between p-4">
        <a href="/work" class="flex items-center gap-2 rounded-full bg-bg/60 px-4 py-2 text-sm backdrop-blur transition hover:text-accent">
            <?= icon('arrow-right', 'size-4', 2) ?> خروج از سالن
        </a>
        <button type="button" data-fullscreen aria-label="تمام‌صفحه" class="rounded-full bg-bg/60 p-2.5 backdrop-blur transition hover:text-accent">
            <?= icon('maximize', 'size-4', 2) ?>
        </button>
    </div>
</div>
