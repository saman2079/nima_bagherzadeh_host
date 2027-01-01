<?php
// Controls of the 3D hall (markup of components/video/Cinema3D.tsx). The scene is js-src/cinema3d.js.
/** @var array $video @var ?array $article */
$embed = safe_url($video['embed_url']);
$isFile = $video['provider'] === 'file' && $embed !== null;
$qualities = [];
foreach ((array) json_decode((string) ($video['qualities'] ?? ''), true) as $quality) {
    if (is_array($quality) && is_string($quality['label'] ?? null) && safe_url($quality['url'] ?? null) !== null) {
        $qualities[] = ['label' => $quality['label'], 'url' => $quality['url']];
    }
}
$config = [
    'id' => $video['id'], 'url' => $isFile ? $embed : null, 'qualities' => $isFile ? $qualities : [],
    'model' => asset('models/hall.glb'),
];
$button = 'rounded-full bg-bg/75 transition hover:text-accent';
?>
<div data-hall3d hidden data-script="<?= e(asset('js/cinema3d.js')) ?>" data-config="<?= e(json_encode($config)) ?>" class="fixed inset-0 z-50 overflow-hidden bg-black text-text">
    <div data-mount class="absolute inset-0"></div>
    <div class="pointer-events-none absolute inset-0 z-[5] [background:radial-gradient(ellipse_at_center,transparent_55%,rgba(0,0,0,0.55)_100%)]"></div>
    <div data-loading class="pointer-events-none absolute inset-0 z-[6] flex flex-col items-center justify-center gap-3 bg-black/70 text-sm text-muted">
        <p>در حال آماده‌سازی سالن…</p>
        <p dir="ltr" data-percent class="text-accent"></p>
    </div>

    <div class="absolute inset-x-0 top-0 z-10 flex items-center justify-between gap-2 p-4">
        <a href="/work" class="flex items-center gap-2 <?= $button ?> px-4 py-2 text-sm">
            <?= icon('arrow-right', 'size-4', 2) ?> خروج از سالن
        </a>
        <div class="flex items-center gap-2">
            <button type="button" data-act="skip" class="flex items-center gap-1.5 <?= $button ?> px-3 py-2 text-sm">
                <?= icon('skip-forward', 'size-4', 2) ?> رد کردن مقدمه
            </button>
            <button type="button" data-act="focus" aria-label="فقط تصویر" title="فقط تصویر" class="<?= $button ?> p-2.5"><?= icon('scan', 'size-4', 2) ?></button>
            <button type="button" data-act="recenter" hidden aria-label="سمت پرده" title="سمت پرده" class="<?= $button ?> p-2.5"><?= icon('crosshair', 'size-4', 2) ?></button>
            <button type="button" data-act="lights" aria-label="چراغ‌های سالن" title="روشن/خاموش کردن چراغ‌ها (یا روی چراغ سقف بزن)" class="<?= $button ?> p-2.5"><?= icon('lightbulb', 'size-4', 2) ?></button>
            <button type="button" data-act="effects" aria-label="جلوه‌های گرافیکی" title="جلوه‌های گرافیکی (سایه و بازتاب)" class="<?= $button ?> p-2.5 text-accent"><?= icon('sparkles', 'size-4', 2) ?></button>
            <button type="button" data-act="fullscreen" aria-label="تمام‌صفحه" class="<?= $button ?> p-2.5"><?= icon('maximize', 'size-4', 2) ?></button>
        </div>
    </div>

    <button type="button" data-act="unmute" data-unmute hidden class="absolute left-1/2 top-20 z-20 -translate-x-1/2 whitespace-nowrap rounded-full bg-accent px-5 py-2.5 text-sm font-medium text-bg">
        برای شنیدن صدا بزن
    </button>

    <div data-flash hidden dir="ltr" class="pointer-events-none absolute top-1/2 z-10 -translate-y-1/2 rounded-full bg-black/55 px-5 py-3 text-lg font-bold tabular-nums"></div>

    <div data-ended hidden class="absolute inset-x-0 bottom-0 z-20 flex flex-col items-center gap-3 bg-gradient-to-t from-black/75 to-transparent p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] pt-16">
        <p class="text-sm text-muted">فیلم تمام شد</p>
        <div class="flex flex-wrap items-center justify-center gap-3">
            <button type="button" data-act="replay" class="flex items-center gap-2 rounded-full bg-accent px-5 py-2.5 font-medium text-bg">
                <?= icon('rotate-ccw', 'size-4', 2) ?> پخش دوباره
            </button>
            <?php if ($article !== null): ?>
                <a href="/articles/<?= e($article['slug']) ?>" class="flex items-center gap-2 rounded-full bg-bg/80 px-5 py-2.5 hover:text-accent">
                    <?= icon('book-open', 'size-4', 2) ?> خواندن مقاله
                </a>
            <?php endif; ?>
            <a href="/work" class="rounded-full bg-bg/80 px-5 py-2.5 hover:text-accent">خروج از سالن</a>
        </div>
    </div>

    <div data-sheet hidden class="absolute inset-0 z-30 bg-black/50">
        <div class="absolute inset-x-0 bottom-0 max-h-[70%] overflow-y-auto rounded-t-3xl bg-surface p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))]">
            <h2 class="text-lg font-bold"><?= e($video['title']) ?></h2>
            <p class="mt-2 leading-8 text-muted"><?= e($video['description']) ?></p>
            <?php if ($article !== null): ?>
                <a href="/articles/<?= e($article['slug']) ?>" class="mt-4 inline-flex items-center gap-2 rounded-full bg-accent px-5 py-2.5 font-medium text-bg">
                    <?= icon('book-open', 'size-4', 2) ?> خواندن مقاله کامل
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div data-bar class="absolute inset-x-0 bottom-0 z-10 bg-gradient-to-t from-black/70 to-transparent px-4 pb-[max(0.4rem,env(safe-area-inset-bottom))] pt-10 transition-opacity duration-500">
        <p class="truncate text-xs text-muted"><?= e($video['title']) ?><span data-count class="ms-2 text-accent/80"></span></p>
        <?php if ($isFile): ?>
            <div class="mt-3 space-y-2" dir="ltr">
                <div class="flex items-center gap-2 text-xs text-muted">
                    <span data-current class="w-10 text-end tabular-nums">0:00</span>
                    <input type="range" data-progress min="0" max="1000" value="0" aria-label="پیشرفت" class="h-1 flex-1 accent-[var(--accent)]">
                    <span data-duration class="w-10 tabular-nums">0:00</span>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" data-act="back" aria-label="۱۰ ثانیه عقب" class="<?= $button ?> p-2"><?= icon('rewind', 'size-4', 2) ?></button>
                    <button type="button" data-act="toggle" aria-label="پخش و توقف" class="<?= $button ?> p-2.5">
                        <span data-when="paused" hidden><?= icon('play', 'size-4', 2) ?></span>
                        <span data-when="playing"><?= icon('pause', 'size-4', 2) ?></span>
                    </button>
                    <button type="button" data-act="forward" aria-label="۱۰ ثانیه جلو" class="<?= $button ?> p-2"><?= icon('fast-forward', 'size-4', 2) ?></button>
                    <button type="button" data-act="speed" aria-label="سرعت" class="<?= $button ?> px-3 py-1.5 text-xs tabular-nums">1x</button>
                    <?php if ($qualities !== []): ?>
                        <select data-quality aria-label="کیفیت ویدیو" class="rounded-full bg-bg/75 px-2.5 py-1.5 text-xs">
                            <option value="auto">خودکار</option>
                            <?php foreach ($qualities as $quality): ?>
                                <option value="<?= e($quality['url']) ?>"><?= e($quality['label']) ?></option>
                            <?php endforeach; ?>
                            <option value="<?= e($embed) ?>">اصلی</option>
                        </select>
                    <?php endif; ?>
                    <span class="flex-1"></span>
                    <button type="button" data-act="info" aria-label="توضیحات" class="<?= $button ?> p-2"><?= icon('info', 'size-4', 2) ?></button>
                    <button type="button" data-act="sound" aria-pressed="true" title="افکت صدای سالن سینما" class="flex items-center gap-1.5 rounded-full bg-accent px-3 py-1.5 text-xs text-bg">
                        <?= icon('speaker', 'size-3.5', 2) ?> <span data-sound-label>صدای سینما روشن</span>
                    </button>
                    <input type="range" data-volume min="0" max="100" value="100" aria-label="بلندی صدا" class="hidden h-1 w-24 accent-[var(--accent)] sm:block">
                    <button type="button" data-act="mute" aria-label="بی‌صدا" class="<?= $button ?> p-2">
                        <span data-when="audible"><?= icon('volume', 'size-4', 2) ?></span>
                        <span data-when="muted" hidden><?= icon('volume-x', 'size-4', 2) ?></span>
                    </button>
                </div>
            </div>
        <?php else: ?>
            <p class="mt-2 text-xs text-muted">این ویدیو نمونه است؛ تصویر روی پرده فقط یک نمایش آزمایشی از بازتاب نور است.</p>
        <?php endif; ?>
    </div>
</div>
