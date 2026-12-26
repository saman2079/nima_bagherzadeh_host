<?php /** @var array $settings */ ?>
<footer class="mt-24 border-t border-white/[0.06] py-10 pb-28 md:pb-10">
    <div class="mx-auto flex max-w-6xl flex-col items-center gap-5 px-6 text-sm text-muted">
        <?php partial('social', ['contact' => $settings['contact'], 'class' => 'justify-center']); ?>
        <div class="flex w-full flex-col items-center justify-between gap-3 md:flex-row">
            <p><?= e($settings['content']['footerStart']) ?></p>
            <p><?= e($settings['content']['footerEnd']) ?></p>
        </div>
    </div>
</footer>
