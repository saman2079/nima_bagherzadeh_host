<?php
/** @var array $posts @var array $videos @var array $settings */
$c = $settings['content'];
$hero = $settings['hero'];
?>
<main class="pb-28 md:pb-0">
    <section class="relative isolate flex min-h-[88svh] items-end overflow-hidden">
        <div class="absolute inset-0 -z-20" style="background: radial-gradient(ellipse at 72% 18%, rgba(47,107,255,0.30), transparent 58%), linear-gradient(180deg, rgba(15,34,64,0.6) 0%, #050c18 85%)"></div>

        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
            <?php if ($hero['photo'] !== ''): ?>
                <div class="absolute inset-x-0 top-0 h-[66%] [-webkit-mask-image:linear-gradient(to_bottom,black_55%,transparent_100%)] [mask-image:linear-gradient(to_bottom,black_55%,transparent_100%)] md:inset-y-0 md:left-0 md:right-auto md:h-auto md:w-[58%] md:[-webkit-mask-image:radial-gradient(ellipse_85%_90%_at_45%_45%,black_50%,transparent_100%)] md:[mask-image:radial-gradient(ellipse_85%_90%_at_45%_45%,black_50%,transparent_100%)]">
                    <div class="relative h-full w-full overflow-hidden" data-hero="<?= e(to_json($hero)) ?>"></div>
                </div>
            <?php endif; ?>
            <div class="hero-grain absolute -inset-[10%]"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-bg from-35% via-bg/70 via-55% to-transparent md:bg-gradient-to-t md:from-bg md:from-10% md:via-transparent md:to-transparent"></div>
        </div>

        <div class="mx-auto w-full max-w-6xl px-8 pb-16 pt-[50svh] md:pb-24 md:pt-28">
            <div class="reveal">
                <p class="flex items-center gap-3 text-[11px] tracking-[0.28em] text-cyan"><span class="h-px w-8 bg-cyan/60"></span> <?= e($c['heroEyebrow']) ?></p>
            </div>
            <div class="reveal" style="--delay: 0.1s">
                <h1 class="mt-5 text-[2.25rem] font-extrabold leading-[1.3] text-text md:text-7xl md:leading-[1.2]">
                    <?= e($c['heroBefore']) ?>
                    <span class="bg-gradient-to-l from-accent via-[#f3d9a8] to-accent bg-clip-text text-transparent"><?= e($c['heroHighlight']) ?></span>
                    <br class="hidden md:block"> <?= e($c['heroAfter']) ?>
                </h1>
            </div>
            <div class="reveal" style="--delay: 0.2s">
                <p class="mt-5 max-w-md text-base text-muted md:text-lg"><?= e($c['heroSubtitle']) ?></p>
            </div>
            <div class="reveal mt-8 flex flex-wrap items-center gap-4" style="--delay: 0.3s">
                <a href="/work" class="btn-glow rounded-full bg-accent px-8 py-3.5 font-semibold text-bg"><?= e($c['ctaPrimary']) ?></a>
                <a href="/articles" class="px-2 py-3.5 text-text/90 transition hover:text-cyan"><?= e($c['ctaSecondary']) ?> ←</a>
            </div>
        </div>
    </section>

    <?php if ($c['showSteps']): ?>
        <section class="mx-auto w-full max-w-6xl px-6 pb-6 pt-12 md:pt-16">
            <div class="reveal">
                <ol class="glass divide-y divide-white/[0.06] rounded-3xl md:grid md:grid-cols-3 md:divide-x md:divide-y-0 md:divide-x-reverse">
                    <?php foreach ($c['steps'] as $i => $step): ?>
                        <li class="flex items-center gap-4 px-5 py-4">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-electric/20 text-sm font-bold text-cyan"><?= fa_digits($i + 1) ?></span>
                            <div>
                                <p class="text-[15px] font-semibold text-text"><?= e($step['title']) ?></p>
                                <p class="text-[13px] leading-6 text-muted"><?= e($step['text']) ?></p>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($videos !== []): ?>
        <section class="mx-auto max-w-6xl px-6 py-20">
            <div class="reveal flex items-end justify-between">
                <div><p class="text-xs tracking-[0.3em] text-cyan">FILMS</p><h2 class="mt-1 text-2xl font-bold text-text"><?= e($c['featuredTitle']) ?></h2></div>
                <a href="/work" class="text-sm text-haze hover:text-text">همه‌ی کارها</a>
            </div>
            <div class="mt-8 grid gap-6 md:grid-cols-3">
                <?php foreach ($videos as $i => $video): ?>
                    <div class="reveal" style="--delay: <?= $i * 0.08 ?>s"><?php partial('video_player', ['video' => $video]); ?></div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($posts !== []): ?>
        <section class="mx-auto max-w-6xl px-6 pb-8">
            <div class="reveal flex items-end justify-between">
                <div><p class="text-xs tracking-[0.3em] text-cyan">JOURNAL</p><h2 class="mt-1 text-2xl font-bold text-text"><?= e($c['articlesTitle']) ?></h2></div>
                <a href="/articles" class="text-sm text-haze hover:text-text">همه‌ی مقالات</a>
            </div>
            <div class="mt-8 grid gap-6 md:grid-cols-3">
                <?php foreach ($posts as $i => $post): ?>
                    <div class="reveal" style="--delay: <?= $i * 0.08 ?>s"><?php partial('post_card', ['post' => $post]); ?></div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>
