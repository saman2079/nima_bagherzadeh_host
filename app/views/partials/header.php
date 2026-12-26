<?php
/** @var string $brand */
$links = [
    ['/', 'خانه', 'house'],
    ['/articles', 'مقالات', 'file-text'],
    ['/work', 'کارها', 'clapperboard'],
    ['/about', 'درباره', 'user'],
];
$path = request_path();
$isActive = static function (string $href) use ($path): bool {
    return $href === '/' ? $path === '/' : strpos($path, $href) === 0;
};
?>
<header class="sticky top-0 z-40 border-b border-white/[0.06] bg-bg">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-6">
        <a href="/" class="flex items-center gap-2 font-bold tracking-wide text-text">
            <span class="size-2 rounded-full bg-cyan shadow-[0_0_12px_3px_rgba(92,200,255,0.7)]"></span>
            <?= e($brand) ?>
        </a>
        <nav class="hidden gap-8 md:flex" aria-label="منوی اصلی">
            <?php foreach ($links as [$href, $label]): ?>
                <a href="<?= $href ?>" class="text-sm transition-colors hover:text-text <?= $isActive($href) ? 'text-accent' : 'text-muted' ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </nav>
    </div>
</header>

<!-- phone: floating app-style tab bar, detached from the bottom edge -->
<nav aria-label="منوی موبایل" class="glass fixed inset-x-4 bottom-4 z-40 mx-auto max-w-sm rounded-full bg-surface/90 px-2 py-1.5 md:hidden" style="margin-bottom: env(safe-area-inset-bottom)">
    <ul class="flex items-center justify-between">
        <?php foreach ($links as [$href, $label, $name]): $active = $isActive($href); ?>
            <li class="flex-1">
                <a href="<?= $href ?>" <?= $active ? 'aria-current="page"' : '' ?> class="flex flex-col items-center gap-0.5 rounded-full py-1.5 text-[11px] transition-colors <?= $active ? 'text-text' : 'text-muted' ?>">
                    <?= icon($name, $active ? 'size-5 scale-110 text-cyan drop-shadow-[0_0_8px_rgba(92,200,255,0.8)]' : 'size-5', $active ? 2.4 : 1.8) ?>
                    <?= $label ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>
