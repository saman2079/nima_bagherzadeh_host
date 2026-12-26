<?php

declare(strict_types=1);

const SETUP_KEY_MIN_LENGTH = 16;
const SETUP_FILE_MAX_BYTES = 2 * 1024 * 1024;

/**
 * /setup: creates the tables, sets the admin account and runs the one-time import.
 * The page does not exist unless config.php holds a long enough setup_key.
 */
function handle_setup(): void
{
    $key = (string) (app_config()['setup_key'] ?? '');
    if (strlen($key) < SETUP_KEY_MIN_LENGTH) {
        render('404', [], 404);
        return;
    }

    header('Cache-Control: no-store');

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        render('setup', ['message' => null, 'ok' => false]);
        return;
    }

    $given = $_POST['setup_key'] ?? '';
    if (!is_string($given) || !hash_equals($key, $given)) {
        render('setup', ['message' => 'کلید نصب درست نیست.', 'ok' => false], 403);
        return;
    }

    // Only the holder of the key gets this far, so error details are shown to help.
    try {
        $json = uploaded_content();
        create_tables(db());
        $message = 'جدول‌ها آماده‌اند.';

        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        if ($email !== '') {
            save_admin($email, is_string($_POST['password'] ?? null) ? $_POST['password'] : '');
            $message .= ' حساب ادمین ذخیره شد.';
        }
        if ($json !== null) {
            $count = import_content(db(), $json);
            $message .= fa_digits(sprintf(' محتوا وارد شد: %d مقاله و %d ویدیو.', $count['posts'], $count['videos']));
        }
        render('setup', ['message' => $message, 'ok' => true]);
    } catch (Throwable $error) {
        // A refused input is shown on the page; only real failures belong in the log.
        if (!$error instanceof InvalidArgumentException) {
            error_log((string) $error);
        }
        render('setup', ['message' => $error->getMessage(), 'ok' => false], 500);
    }
}

/** Contents of the uploaded file, or null if none was chosen. */
function uploaded_content(): ?string
{
    $file = $_FILES['content'] ?? null;
    if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > SETUP_FILE_MAX_BYTES
        || !is_uploaded_file($file['tmp_name'])) {
        throw new InvalidArgumentException('فایل آپلود نشد (حداکثر ۲ مگابایت).');
    }

    return (string) file_get_contents($file['tmp_name']);
}
