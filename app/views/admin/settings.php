<?php
/** @var array $settings @var ?string $saved @var ?string $failed @var ?string $error */
$input = 'w-full rounded-xl border border-steel/40 bg-surface px-4 py-2.5 text-text outline-none transition focus:border-haze';
$ghost = 'inline-flex items-center justify-center rounded-xl border border-steel/50 px-4 py-2 text-sm text-text transition hover:border-haze';
$button = 'inline-flex items-center justify-center rounded-xl bg-accent px-5 py-2.5 font-medium text-bg transition hover:opacity-90';
$h2 = 'scroll-mt-4 border-t border-steel/30 pt-6 text-xl font-bold';
$content = $settings['content'];
$contact = $settings['contact'];
$hero = $settings['hero'];

$field = static function (string $label, string $name, string $value, string $extra = '') use ($input): void { ?>
    <label class="block space-y-1.5">
        <span class="text-sm text-muted"><?= e($label) ?></span>
        <input name="<?= e($name) ?>" value="<?= e($value) ?>" class="<?= $input ?>" <?= $extra ?>>
    </label>
<?php };
$area = static function (string $label, string $name, string $value, int $rows = 4) use ($input): void { ?>
    <label class="block space-y-1.5">
        <span class="text-sm text-muted"><?= e($label) ?></span>
        <textarea name="<?= e($name) ?>" rows="<?= $rows ?>" class="<?= $input ?>"><?= e($value) ?></textarea>
    </label>
<?php };
$message = static function (string $section) use ($saved, $failed, $error): void {
    if ($failed === $section) {
        echo '<p role="alert" class="text-sm text-red-300">' . e((string) $error) . '</p>';
    } elseif ($saved === $section) {
        echo '<p role="status" class="text-sm text-haze">ذخیره شد.</p>';
    }
};
?>
<main class="space-y-6">
    <h1 class="text-2xl font-bold">تنظیمات</h1>

    <h2 id="content" class="<?= $h2 ?>">متن‌های سایت</h2>
    <form method="post" action="/admin/settings/content" class="space-y-4">
        <?= csrf_field() ?>
        <p class="text-sm text-muted">همه‌ی متن‌های ثابت سایت. هر فیلد را خالی بگذاری، همان بخش خالی نمایش داده می‌شود.</p>
        <?php $field('نام برند (بالای سایت)', 'brandName', $content['brandName'], 'required'); ?>
        <h3 class="pt-2 font-semibold">صفحه‌ی اول</h3>
        <?php $field('برچسب انگلیسی بالای تیتر', 'heroEyebrow', $content['heroEyebrow'], 'dir="ltr"'); ?>
        <div class="grid gap-4 md:grid-cols-3">
            <?php $field('تیتر: قبل از بخش طلایی', 'heroBefore', $content['heroBefore']); ?>
            <?php $field('تیتر: بخش طلایی', 'heroHighlight', $content['heroHighlight']); ?>
            <?php $field('تیتر: بعد از بخش طلایی', 'heroAfter', $content['heroAfter']); ?>
        </div>
        <?php $area('زیرتیتر', 'heroSubtitle', $content['heroSubtitle']); ?>
        <div class="grid gap-4 md:grid-cols-2">
            <?php $field('دکمه‌ی اصلی', 'ctaPrimary', $content['ctaPrimary']); ?>
            <?php $field('لینک دوم', 'ctaSecondary', $content['ctaSecondary']); ?>
        </div>
        <label class="flex items-center gap-2">
            <input type="checkbox" name="showSteps" class="size-4 accent-[var(--accent)]" <?= $content['showSteps'] ? 'checked' : '' ?>>
            <span>نوار «سه مرحله‌ی تماشا» نمایش داده شود</span>
        </label>
        <?php foreach ($content['steps'] as $i => $step): ?>
            <div class="grid gap-4 md:grid-cols-2">
                <?php $field('مرحله ' . fa_digits($i + 1) . ': عنوان', "steps[$i][title]", $step['title']); ?>
                <?php $field('مرحله ' . fa_digits($i + 1) . ': توضیح', "steps[$i][text]", $step['text']); ?>
            </div>
        <?php endforeach; ?>
        <h3 class="pt-2 font-semibold">عنوان بخش‌ها</h3>
        <div class="grid gap-4 md:grid-cols-3">
            <?php $field('بخش کارها (خانه)', 'featuredTitle', $content['featuredTitle']); ?>
            <?php $field('بخش مقالات (خانه)', 'articlesTitle', $content['articlesTitle']); ?>
            <?php $field('عنوان صفحه‌ی درباره', 'aboutTitle', $content['aboutTitle']); ?>
        </div>
        <?php $area('متن «درباره» وقتی پایین‌تر چیزی ننوشته‌ای', 'aboutFallback', $content['aboutFallback']); ?>
        <h3 class="pt-2 font-semibold">پایین سایت</h3>
        <div class="grid gap-4 md:grid-cols-2">
            <?php $field('متن سمت راست', 'footerStart', $content['footerStart']); ?>
            <?php $field('متن سمت چپ', 'footerEnd', $content['footerEnd']); ?>
        </div>
        <?php $message('content'); ?>
        <button type="submit" class="<?= $button ?>">ذخیره</button>
    </form>

    <h2 id="hero" class="<?= $h2 ?>">عکس صفحه‌ی اول و نور</h2>
    <form method="post" action="/admin/settings/hero" class="space-y-4" data-hero-form>
        <?= csrf_field() ?>
        <p class="text-sm text-muted">عکس شخصی صفحه‌ی اول. بعد از آپلود، <b>روی صورت در پیش‌نمایش کلیک کن</b> تا نور مخروطی دقیقاً همان‌جا بیفتد.</p>
        <input id="photo" name="photo" value="<?= e((string) $hero['photo']) ?>" dir="ltr" placeholder="https://…/nima.jpg" class="<?= $input ?>">
        <button type="button" class="<?= $ghost ?>" data-upload="photo" data-accept="image/jpeg,image/png,image/webp">آپلود عکس</button>
        <input type="hidden" name="lightX" value="<?= e((string) $hero['lightX']) ?>">
        <input type="hidden" name="lightY" value="<?= e((string) $hero['lightY']) ?>">
        <div class="flex gap-2">
            <button type="button" class="<?= $ghost ?> aria-pressed:border-accent aria-pressed:text-accent" data-view="phone" aria-pressed="true">نمای گوشی</button>
            <button type="button" class="<?= $ghost ?> aria-pressed:border-accent aria-pressed:text-accent" data-view="desktop" aria-pressed="false">نمای دسکتاپ</button>
        </div>
        <div class="bg-black p-2" dir="ltr">
            <div class="relative mx-auto aspect-[4/5] max-w-xs cursor-crosshair touch-none overflow-hidden" data-hero-preview></div>
        </div>
        <div class="grid gap-4 md:grid-cols-2">
            <?php foreach ([
                'focusX' => ['جابه‌جایی افقی عکس', 0, 100, 1], 'focusY' => ['جابه‌جایی عمودی عکس', 0, 100, 1],
                'zoom' => ['بزرگ‌نمایی', 1, 2.5, 0.05], 'spread' => ['پهنای نور', 30, 120, 1],
            ] as $name => [$label, $min, $max, $step]): ?>
                <label class="block space-y-1">
                    <span class="text-sm text-muted"><?= $label ?></span>
                    <input type="range" name="<?= $name ?>" min="<?= $min ?>" max="<?= $max ?>" step="<?= $step ?>" value="<?= e((string) $hero[$name]) ?>" class="w-full accent-[var(--accent)]">
                </label>
            <?php endforeach; ?>
        </div>
        <div class="flex gap-4 text-sm">
            <span class="text-muted">نور از گوشه‌ی:</span>
            <label class="flex items-center gap-1"><input type="radio" name="side" value="right" <?= $hero['side'] !== 'left' ? 'checked' : '' ?>> بالا راست</label>
            <label class="flex items-center gap-1"><input type="radio" name="side" value="left" <?= $hero['side'] === 'left' ? 'checked' : '' ?>> بالا چپ</label>
        </div>
        <?php $message('hero'); ?>
        <button type="submit" class="<?= $button ?>">ذخیره</button>
    </form>

    <h2 id="contact" class="<?= $h2 ?>">شبکه‌های اجتماعی و تماس</h2>
    <form method="post" action="/admin/settings/contact" class="space-y-4">
        <?= csrf_field() ?>
        <p class="text-sm text-muted">هر کدام را که پر کنی، آیکونش پایین سایت و صفحه‌ی «درباره» نشان داده می‌شود.</p>
        <div class="grid gap-4 md:grid-cols-2">
            <?php foreach ([
                'instagram' => ['اینستاگرام', 'https://instagram.com/…'], 'telegram' => ['تلگرام', 'https://t.me/…'],
                'youtube' => ['یوتیوب', 'https://youtube.com/@…'], 'aparat' => ['آپارات', 'https://aparat.com/…'],
                'whatsapp' => ['واتساپ (لینک wa.me)', 'https://wa.me/98912…'], 'phone' => ['شماره تماس', '0912…'],
                'email' => ['ایمیل', 'name@example.com'],
            ] as $name => [$label, $placeholder]): ?>
                <?php $field($label, $name, $contact[$name], 'dir="ltr" placeholder="' . e($placeholder) . '"'); ?>
            <?php endforeach; ?>
        </div>
        <?php $message('contact'); ?>
        <button type="submit" class="<?= $button ?>">ذخیره</button>
    </form>

    <h2 id="profile" class="<?= $h2 ?>">درباره‌ی من (متن بلند)</h2>
    <form method="post" action="/admin/settings/profile" class="space-y-5">
        <?= csrf_field() ?>
        <?php $area('متن صفحه‌ی «درباره» (پاراگراف‌ها را با یک خط خالی جدا کن)', 'bio', $settings['bio'], 10); ?>
        <?php $message('profile'); ?>
        <button type="submit" class="<?= $button ?>">ذخیره</button>
    </form>

    <h2 id="cinematic" class="<?= $h2 ?>">پس‌زمینه‌ی سینمایی</h2>
    <form method="post" action="/admin/settings/cinematic" class="space-y-4">
        <?= csrf_field() ?>
        <div class="space-y-1.5">
            <label for="videoUrl" class="text-sm text-muted">ویدیوی کوتاه پس‌زمینه (mp4، ۱۰ تا ۲۰ ثانیه، بی‌صدا، سبک؛ خالی = فقط افکت نوری آبی)</label>
            <input id="videoUrl" name="videoUrl" value="<?= e((string) $settings['video']) ?>" dir="ltr" placeholder="https://…/loop.mp4" class="<?= $input ?>">
            <button type="button" class="<?= $ghost ?>" data-upload="videoUrl" data-accept="video/mp4,video/webm">آپلود ویدیو</button>
        </div>
        <?php $message('cinematic'); ?>
        <button type="submit" class="<?= $button ?>">ذخیره</button>
    </form>
</main>
