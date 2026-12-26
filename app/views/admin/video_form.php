<?php
/** @var ?string $id @var array $form @var ?string $error */
$input = 'w-full rounded-xl border border-steel/40 bg-surface px-4 py-2.5 text-text outline-none transition focus:border-haze';
$ghost = 'inline-flex items-center justify-center rounded-xl border border-steel/50 px-4 py-2 text-sm text-text transition hover:border-haze';
$providers = [
    'embed' => 'لینک پخش‌کننده (iframe، مثل آپارات/یوتیوب/ویمیو)',
    'file'  => 'فایل مستقیم (mp4 / webm)',
    'mock'  => 'نمونه (بدون ویدیو)',
];
?>
<main class="space-y-6">
    <h1 class="text-2xl font-bold"><?= $id === null ? 'ویدیوی جدید' : 'ویرایش ویدیو' ?></h1>
    <?php if ($error !== null): ?><p role="alert" class="text-sm text-red-300"><?= e($error) ?></p><?php endif; ?>

    <form method="post" action="/admin/videos/<?= $id === null ? 'new' : e($id) ?>" class="space-y-5" data-guard>
        <?= csrf_field() ?>
        <label class="block space-y-1.5">
            <span class="text-sm text-muted">عنوان</span>
            <input name="title" value="<?= e($form['title']) ?>" required class="<?= $input ?>">
        </label>
        <label class="block space-y-1.5">
            <span class="text-sm text-muted">توضیح کوتاه</span>
            <textarea name="description" rows="2" class="<?= $input ?>"><?= e($form['description']) ?></textarea>
        </label>
        <div class="grid gap-4 md:grid-cols-3">
            <label class="block space-y-1.5">
                <span class="text-sm text-muted">دقیقه</span>
                <input name="minutes" type="number" min="0" value="<?= (int) $form['minutes'] ?>" class="<?= $input ?>">
            </label>
            <label class="block space-y-1.5">
                <span class="text-sm text-muted">ثانیه</span>
                <input name="seconds" type="number" min="0" max="59" value="<?= (int) $form['seconds'] ?>" class="<?= $input ?>">
            </label>
            <label class="block space-y-1.5">
                <span class="text-sm text-muted">رنگ پوستر (۰ تا ۵)</span>
                <input name="tone" type="number" min="0" max="5" value="<?= (int) $form['tone'] ?>" class="<?= $input ?>">
            </label>
        </div>
        <label class="block space-y-1.5">
            <span class="text-sm text-muted">نوع منبع</span>
            <select name="provider" class="<?= $input ?>">
                <?php foreach ($providers as $value => $label): ?>
                    <option value="<?= $value ?>" <?= $form['provider'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="space-y-1.5">
            <label for="embed_url" class="text-sm text-muted">آدرس ویدیو / embed</label>
            <input id="embed_url" name="embed_url" value="<?= e($form['embed_url']) ?>" dir="ltr" placeholder="https://…" class="<?= $input ?>">
            <button type="button" class="<?= $ghost ?>" data-upload="embed_url" data-accept="video/mp4,video/webm" data-video>آپلود فایل ویدیو (mp4 / webm)</button>
        </div>

        <div class="space-y-3 rounded-xl border border-steel/30 p-4" data-qualities>
            <p class="text-sm text-muted">کیفیت‌های دیگر همین فیلم (اختیاری). فایل بالا «اصلی» حساب می‌شود؛ اگر نسخه‌های سبک‌تر (مثلاً 480p و 720p) هم آپلود کنی، بیننده می‌تواند کیفیت را عوض کند.</p>
            <input type="hidden" name="qualities" value="<?= e($form['qualities']) ?>">
            <div class="space-y-3" data-rows></div>
            <template>
                <div class="space-y-2 rounded-lg bg-white/[0.03] p-3" data-row>
                    <div class="flex gap-2">
                        <select class="<?= $input ?>" dir="ltr" data-label>
                            <?php foreach (['360p', '480p', '720p', '1080p', '2K', '4K'] as $label): ?><option><?= $label ?></option><?php endforeach; ?>
                        </select>
                        <input dir="ltr" placeholder="https://…" class="<?= $input ?>" data-url>
                        <button type="button" class="px-2 text-red-300" data-remove>حذف</button>
                    </div>
                    <button type="button" class="<?= $ghost ?>" data-upload data-accept="video/mp4,video/webm">آپلود این نسخه</button>
                </div>
            </template>
            <button type="button" class="text-sm text-haze hover:text-text" data-add>+ افزودن کیفیت</button>
        </div>

        <div class="space-y-1.5">
            <label for="poster_url" class="text-sm text-muted">آدرس پوستر (اختیاری)</label>
            <input id="poster_url" name="poster_url" value="<?= e($form['poster_url']) ?>" dir="ltr" placeholder="https://…" class="<?= $input ?>">
            <button type="button" class="<?= $ghost ?>" data-upload="poster_url" data-accept="image/jpeg,image/png,image/webp">آپلود تصویر پوستر</button>
            <img data-preview="poster_url" alt="" class="mt-2 h-24 rounded-lg object-cover" hidden>
        </div>
        <label class="flex items-center gap-2">
            <input type="checkbox" name="is_published" class="size-4 accent-[var(--accent)]" <?= $form['is_published'] ? 'checked' : '' ?>>
            <span>منتشر شده (در سایت نمایش داده شود)</span>
        </label>
        <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-accent px-5 py-2.5 font-medium text-bg transition hover:opacity-90">ذخیره</button>
    </form>

    <?php if ($id !== null): ?>
        <form method="post" action="/admin/videos/<?= e($id) ?>/delete" class="border-t border-steel/30 pt-6" data-confirm="این ویدیو حذف شود؟ از مقاله‌هایی که در آن‌ها هست هم برداشته می‌شود.">
            <?= csrf_field() ?>
            <button type="submit" class="inline-flex items-center justify-center rounded-xl border border-red-400/40 px-4 py-2 text-sm text-red-300 transition hover:bg-red-400/10">حذف ویدیو</button>
        </form>
    <?php endif; ?>
</main>
