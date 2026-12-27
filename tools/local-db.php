<?php

declare(strict_types=1);

// Used by tools/local.mjs on a developer's computer only; this folder is never uploaded.
if (PHP_SAPI !== 'cli') {
    exit;
}

$src = __DIR__ . '/../app/src/';
foreach (['http', 'view', 'format', 'richtext', 'content', 'db', 'import', 'setup', 'auth', 'input'] as $file) {
    require $src . $file . '.php';
}

$config = app_config()['db'];
try {
    $server = new PDO('mysql:host=' . $config['host'], $config['user'], $config['password']);
} catch (PDOException $error) {
    fwrite(STDERR, "Cannot reach MySQL. Is it started in XAMPP? ({$error->getMessage()})\n");
    exit(1);
}
$server->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $config['name']) . '` CHARACTER SET utf8mb4');

create_tables(db());
save_admin('admin@example.com', 'local-admin-1234');

try {
    import_content(db(), (string) file_get_contents($argv[1]));
    echo "Content imported.\n";
} catch (InvalidArgumentException $error) {
    // Already imported on an earlier run: keep what is there, including your own edits.
    echo "The database already has content, left as it is.\n";
}
