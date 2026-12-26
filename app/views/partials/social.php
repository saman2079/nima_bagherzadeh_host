<?php
/** @var array $contact @var string $class */
$withLabels = $withLabels ?? false;
$labels = ['instagram' => 'اینستاگرام', 'telegram' => 'تلگرام', 'youtube' => 'یوتیوب', 'aparat' => 'آپارات', 'whatsapp' => 'واتساپ'];
$items = [];
foreach ($labels as $key => $label) {
    $href = safe_url($contact[$key]);
    if ($href !== null) {
        $items[] = [$key, $href, $label, $label];
    }
}
if ($contact['phone'] !== '') {
    $items[] = ['phone', 'tel:' . preg_replace('/[^\d+]/', '', $contact['phone']), $contact['phone'], $contact['phone']];
}
if ($contact['email'] !== '') {
    $items[] = ['mail', 'mailto:' . $contact['email'], $contact['email'], $contact['email']];
}
if ($items === []) {
    return;
}
?>
<ul class="flex flex-wrap items-center gap-3 <?= e($class) ?>">
    <?php foreach ($items as [$name, $href, $label, $title]): $isText = $name === 'phone' || $name === 'mail'; ?>
        <li>
            <a href="<?= e($href) ?>" <?= strpos($href, 'http') === 0 ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
               aria-label="<?= e($label) ?>" title="<?= e($title) ?>" <?= $isText ? 'dir="ltr"' : '' ?>
               class="glass flex items-center gap-2 rounded-full px-3.5 py-2 text-sm text-muted transition hover:border-cyan/50 hover:text-cyan">
                <?= icon($name) ?>
                <?php if ($withLabels || $isText): ?><span><?= e($label) ?></span><?php endif; ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
