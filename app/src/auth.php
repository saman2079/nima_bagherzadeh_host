<?php

declare(strict_types=1);

// Admin login with PHP sessions. The account is created on /setup.

const SESSION_LIFETIME = 7 * 24 * 3600;
const LOGIN_MAX_FAILURES = 8;
const LOGIN_WINDOW = 15 * 60;

/** A folder under app/storage (outside the web root), created on first use. */
function storage_dir(string $name): string
{
    $dir = __DIR__ . '/../storage/' . $name;
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException("Cannot create storage folder: $name");
    }

    return $dir;
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $https = ($_SERVER['HTTPS'] ?? '') === 'on'
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
        || ($_SERVER['SERVER_PORT'] ?? '') === '443';

    // Our own folder: the shared one of the host may be cleaned after 24 minutes.
    ini_set('session.gc_maxlifetime', (string) SESSION_LIFETIME);
    ini_set('session.gc_probability', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_save_path(storage_dir('sessions'));
    session_name('nima_admin');
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function is_admin(): bool
{
    start_session();
    if (!isset($_SESSION['admin_id']) || time() - (int) $_SESSION['login_at'] > SESSION_LIFETIME) {
        return false;
    }

    // Changing the password signs every other session out.
    $statement = db()->prepare('SELECT password_hash FROM admins WHERE id = ?');
    $statement->execute([$_SESSION['admin_id']]);
    $hash = $statement->fetchColumn();

    return is_string($hash) && hash_equals($_SESSION['fingerprint'], hash('sha256', $hash));
}

/** Returns an error message, or null after a successful login. */
function login(string $email, string $password): ?string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $since = gmdate('Y-m-d H:i:s', time() - LOGIN_WINDOW);

    db()->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')->execute([$since]);
    $count = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ?');
    $count->execute([$ip]);
    if ((int) $count->fetchColumn() >= LOGIN_MAX_FAILURES) {
        return 'تلاش ناموفق زیاد بود. چند دقیقه‌ی دیگر دوباره امتحان کن.';
    }

    $statement = db()->prepare('SELECT id, password_hash FROM admins WHERE email = ?');
    $statement->execute([$email]);
    $admin = $statement->fetch();

    if ($admin === false || !password_verify($password, $admin['password_hash'])) {
        db()->prepare('INSERT INTO login_attempts (ip, attempted_at) VALUES (?, ?)')
            ->execute([$ip, gmdate('Y-m-d H:i:s')]);
        usleep(800000);
        return 'ایمیل یا رمز عبور درست نیست.';
    }

    session_regenerate_id(true);
    $_SESSION = [
        'admin_id'    => (int) $admin['id'],
        'login_at'    => time(),
        'fingerprint' => hash('sha256', $admin['password_hash']),
    ];

    return null;
}

function logout(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

/** Create the admin, or set a new password for an existing e-mail. */
function save_admin(string $email, string $password): void
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('ایمیل ادمین معتبر نیست.');
    }
    if (strlen($password) < 12 || strlen($password) > 72) {
        throw new InvalidArgumentException('رمز ادمین باید ۱۲ تا ۷۲ کاراکتر باشد.');
    }

    db()->prepare(
        'INSERT INTO admins (email, password_hash) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash)'
    )->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
}

function csrf_token(): string
{
    start_session();

    return $_SESSION['csrf'] ?? ($_SESSION['csrf'] = bin2hex(random_bytes(32)));
}

function csrf_valid($given): bool
{
    return is_string($given) && hash_equals(csrf_token(), $given);
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}
