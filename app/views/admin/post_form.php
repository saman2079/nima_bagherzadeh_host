<?php
/** @var ?int $id @var array $form @var array $videos @var ?string $error */
$input = 'w-full rounded-xl border border-steel/40 bg-surface px-4 py-2.5 text-text outline-none transition focus:border-haze';
$ghost = 'inline-flex items-center justify-center rounded-xl border border-steel/50 px-4 py-2 text-sm text-text transition hover:border-haze';
$tools = [
    'bold' => ['B', 'پررنگ'], 'italic' => ['I', 'مورب'], 'strike' => ['S', 'خط‌خورده'], 'h2' => ['H2', 'عنوان بزرگ'],
    'h3' => ['H3', 'عنوان کوچک'], 'bullet' => ['• —', 'لیست'], 'ordered' => ['1.', 'لیست شماره‌دار'], 'quote' => ['❝', 'نقل‌قول'],
    'rule' => ['—', 'خط جداکننده'], 'link' => ['🔗', 'لینک'], 'image' => ['🖼', 'تصویر'], 'undo' => ['↶', 'بازگرداندن'], 'redo' => ['↷', 'تکرار'],
];
$videoList = array_map(static function (array $video): array {
    return ['id' => $video['id'], 'title' => $video['title']];
}, $videos);
?>
<main class="space-y-6">
    <h1 class="text-2xl font-bold"><?= $id === null ? 'مقاله‌ی جدید' : 'ویرایش مقاله' ?></h1>
    <?php if ($error !== null): ?><p role="alert" class="text-sm text-red-300"><?= e($error) ?></p><?php endif; ?>

    <form method="post" action="/admin/posts/<?= $id ?? 'new' ?>" class="space-y-6" data-guard>
        <?= csrf_field() ?>
        <label class="block space-y-1.5">
            <span class="text-sm text-muted">عنوان</span>
            <input name="title" value="<?= e($form['title']) ?>" required class="<?= $input ?>">
        </label>

        <div class="grid gap-4 md:grid-cols-2">
            <label class="block space-y-1.5">
                <span class="text-sm text-muted">نامک (آدرس مقاله، انگلیسی)</span>
                <input name="slug" value="<?= e($form['slug']) ?>" required dir="ltr" class="<?= $input ?>">
            </label>
            <label class="block space-y-1.5">
                <span class="text-sm text-muted">وضعیت</span>
                <select name="status" class="<?= $input ?>">
                    <option value="DRAFT">پیش‌نویس</option>
                    <option value="PUBLISHED" <?= $form['status'] === 'PUBLISHED' ? 'selected' : '' ?>>منتشر شده</option>
                </select>
            </label>
        </div>

        <label class="block space-y-1.5">
            <span class="text-sm text-muted">چکیده</span>
            <textarea name="excerpt" rows="2" class="<?= $input ?>"><?= e($form['excerpt']) ?></textarea>
        </label>

        <div class="grid gap-4 md:grid-cols-2">
            <div class="space-y-1.5">
                <label for="cover_url" class="text-sm text-muted">آدرس تصویر کاور (اختیاری)</label>
                <input id="cover_url" name="cover_url" value="<?= e($form['cover_url']) ?>" dir="ltr" placeholder="https://…" class="<?= $input ?>">
                <button type="button" class="<?= $ghost ?>" data-upload="cover_url" data-accept="image/jpeg,image/png,image/webp">آپلود کاور</button>
                <img data-preview="cover_url" alt="" class="mt-2 h-24 rounded-lg object-cover" hidden>
            </div>
            <label class="block space-y-1.5">
                <span class="text-sm text-muted">تگ‌ها (با ویرگول جدا کن)</span>
                <input name="tags" value="<?= e($form['tags']) ?>" class="<?= $input ?>">
            </label>
        </div>

        <label class="block space-y-1.5">
            <span class="text-sm text-muted">رنگ پیش‌فرض کاور (۰ تا ۵)</span>
            <input name="tone" type="number" min="0" max="5" value="<?= (int) $form['tone'] ?>" class="<?= $input ?> max-w-28">
        </label>

        <div class="space-y-1.5">
            <span class="text-sm text-muted">متن مقاله</span>
            <input type="hidden" name="body" value="<?= e($form['body']) ?>">
            <div class="rounded-xl border border-steel/40 bg-surface" data-editor>
                <div class="flex flex-wrap gap-1 border-b border-steel/30 p-2" dir="ltr">
                    <?php foreach ($tools as $command => [$symbol, $label]): ?>
                        <button type="button" data-cmd="<?= $command ?>" title="<?= $label ?>" aria-label="<?= $label ?>" class="min-w-9 rounded-lg p-2 text-muted transition hover:bg-card aria-pressed:bg-card aria-pressed:text-accent"><?= $symbol ?></button>
                    <?php endforeach; ?>
                </div>
                <div class="rich-editor p-4" data-editor-content></div>
            </div>
        </div>

        <section class="space-y-3 rounded-xl border border-steel/30 p-4" data-series data-videos="<?= e(to_json($videoList)) ?>">
            <h2 class="font-semibold">سری ویدیوهای مقاله</h2>
            <input type="hidden" name="video_ids" value="<?= e(to_json(array_values($form['video_ids']))) ?>">
            <ol class="space-y-2" data-chosen></ol>
            <div class="flex flex-wrap gap-2" data-available></div>
        </section>

        <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-accent px-5 py-2.5 font-medium text-bg transition hover:opacity-90">ذخیره</button>
    </form>

    <?php if ($id !== null): ?>
        <form method="post" action="/admin/posts/<?= $id ?>/delete" class="border-t border-steel/30 pt-6" data-confirm="این مقاله برای همیشه حذف شود؟">
            <?= csrf_field() ?>
            <button type="submit" class="inline-flex items-center justify-center rounded-xl border border-red-400/40 px-4 py-2 text-sm text-red-300 transition hover:bg-red-400/10">حذف مقاله</button>
        </form>
    <?php endif; ?>
    <script src="<?= e(asset('js/editor.js')) ?>" defer></script>
</main>
