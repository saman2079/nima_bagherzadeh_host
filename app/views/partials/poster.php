<?php
// Gradient placeholder shown until a real poster/cover image exists.
/** @var int $tone @var ?string $image @var string $alt @var string $class @var ?callable $inside */
$tones = [
    'linear-gradient(135deg, #12306a 0%, #050c18 72%)',
    'linear-gradient(160deg, #2f5c8f 0%, #0f2240 45%, #050c18 100%)',
    'linear-gradient(120deg, #0d1a30 0%, #123a78 55%, #5cc8ff 150%)',
    'linear-gradient(200deg, rgba(224,176,112,0.30) 0%, #0f2240 42%, #050c18 100%)',
];
$src = safe_url($image);
?>
<div class="overflow-hidden <?= e($class) ?> <?= strpos($class, 'absolute') === false ? 'relative' : '' ?>" style="background: <?= $tones[$tone % count($tones)] ?>">
    <?php if ($src !== null): ?>
        <img src="<?= e($src) ?>" alt="<?= e($alt) ?>" class="absolute inset-0 h-full w-full object-cover">
    <?php endif; ?>
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_30%_20%,rgba(92,200,255,0.22),transparent_60%)]"></div>
    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-bg/70 via-transparent to-transparent"></div>
    <?php if (isset($inside)) { $inside(); } ?>
</div>
