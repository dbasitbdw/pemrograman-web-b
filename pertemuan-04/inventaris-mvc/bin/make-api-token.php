#!/usr/bin/env php
<?php

if (PHP_SAPI !== 'cli') {
    exit("CLI only\n");
}

require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/core/helpers.php';

spl_autoload_register(function (string $class): void {
    foreach (['core', 'controllers', 'models'] as $directory) {
        $filename = $class === 'Model' && $directory === 'core' ? 'Models' : $class;
        $file = ROOT_PATH . '/app/' . $directory . '/' . $filename . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

$username = $argv[1] ?? '';
$name = $argv[2] ?? 'cli';

if ($username === '') {
    fwrite(STDERR, "Pemakaian: php bin/make-api-token.php <username> [nama-token]\n");
    exit(1);
}

$user = (new User())->findByUsername($username);
if (!$user) {
    fwrite(STDERR, "Pengguna aktif tidak ditemukan.\n");
    exit(1);
}

echo (new ApiToken())->issue((int) $user['id'], $name) . "\n";
