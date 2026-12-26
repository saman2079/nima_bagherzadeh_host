<?php
/** @var array $settings */
$content = $settings['content'];
$text = trim($settings['bio']) !== '' ? $settings['bio'] : $content['aboutFallback'];
$paragraphs = array_filter(array_map('trim', preg_split('/\n\s*\n/', $text)));
?>
<main class="mx-auto grid w-full max-w-6xl gap-12 px-6 py-16 md:grid-cols-[1fr_1.2fr] md:items-center">
    <div class="reveal">
        <?php partial('poster', ['tone' => 1, 'image' => $settings['hero']['photo'], 'alt' => '', 'class' => 'aspect-[4/5] rounded-3xl border border-white/10 shadow-[0_30px_80px_-30px_rgba(47,107,255,0.5)]']); ?>
    </div>
    <div class="reveal" style="--delay: 0.1s">
        <h1 class="text-4xl font-bold text-text"><?= e($content['aboutTitle']) ?></h1>
        <div class="mt-6 space-y-4 text-lg text-text/90">
            <?php foreach ($paragraphs as $paragraph): ?><p><?= e($paragraph) ?></p><?php endforeach; ?>
        </div>
        <?php partial('social', ['contact' => $settings['contact'], 'class' => 'mt-8', 'withLabels' => true]); ?>
    </div>
</main>
