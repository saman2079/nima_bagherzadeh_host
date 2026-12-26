<?php

declare(strict_types=1);

// Chunked upload: the browser sends a file in pieces smaller than any PHP or Nginx limit of the
// host. Parts wait in app/storage/tmp; a finished file is checked and moved to public/uploads.

const UPLOAD_MAX_BYTES = 500 * 1024 * 1024;
const UPLOAD_CHUNK_MAX_BYTES = 1024 * 1024;
const UPLOAD_TYPES = [
    'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
    'video/mp4' => 'mp4', 'video/x-m4v' => 'mp4', 'video/webm' => 'webm',
];

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo to_json($data);
}

function handle_upload(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !is_admin()
        || !csrf_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        json_response(['error' => 'دوباره وارد پنل شو.'], 401);
        return;
    }
    session_write_close(); // do not block other admin requests while writing

    $id = (string) ($_GET['id'] ?? '');
    $offset = filter_var($_GET['offset'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $total = filter_var($_GET['total'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $chunk = (string) file_get_contents('php://input', false, null, 0, UPLOAD_CHUNK_MAX_BYTES + 1);

    if (!preg_match('/^[a-f0-9]{32}$/', $id) || $offset === false || $total === false
        || $chunk === '' || strlen($chunk) > UPLOAD_CHUNK_MAX_BYTES || $offset + strlen($chunk) > $total) {
        json_response(['error' => 'درخواست آپلود نامعتبر است.'], 400);
        return;
    }
    if ($total > UPLOAD_MAX_BYTES) {
        json_response(['error' => 'حداکثر حجم فایل ۵۰۰ مگابایت است.'], 413);
        return;
    }

    $tmp = storage_dir('tmp');
    if ($offset === 0) {
        remove_stale_parts($tmp);
    }

    $part = "$tmp/$id.part";
    $handle = fopen($part, 'c+b');
    if ($handle === false || !flock($handle, LOCK_EX)) {
        throw new RuntimeException('Cannot open the upload part file.');
    }

    // A retried chunk: tell the browser where to continue.
    $size = fstat($handle)['size'];
    if ($size !== $offset) {
        fclose($handle);
        json_response(['size' => $size], 409);
        return;
    }

    fseek($handle, $offset);
    if (fwrite($handle, $chunk) !== strlen($chunk) || !fflush($handle)) {
        ftruncate($handle, $offset);
        fclose($handle);
        json_response(['error' => 'ذخیره نشد؛ شاید فضای هاست پر است.'], 507);
        return;
    }
    fclose($handle);

    if ($offset + strlen($chunk) < $total) {
        json_response(['size' => $offset + strlen($chunk)]);
        return;
    }

    // The type comes from the content, never from the name the browser sent.
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($part);
    if (!isset(UPLOAD_TYPES[$mime])) {
        unlink($part);
        json_response(['error' => 'فقط jpg، png، webp، mp4 و webm قبول است.'], 415);
        return;
    }

    $name = bin2hex(random_bytes(12)) . '.' . UPLOAD_TYPES[$mime];
    if (!is_dir(PUBLIC_DIR . '/uploads')) {
        mkdir(PUBLIC_DIR . '/uploads', 0755, true);
    }
    if (!rename($part, PUBLIC_DIR . "/uploads/$name")) {
        throw new RuntimeException('Cannot move the upload into place.');
    }
    chmod(PUBLIC_DIR . "/uploads/$name", 0644);

    json_response(['url' => "/uploads/$name"]);
}

function remove_stale_parts(string $dir): void
{
    foreach (glob("$dir/*.part") ?: [] as $file) {
        if (filemtime($file) < time() - 86400) {
            @unlink($file); // another request may have removed it already
        }
    }
}
