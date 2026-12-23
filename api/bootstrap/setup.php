<?php

// A second setup must preserve the key used for existing sessions and encrypted values.
chdir(dirname(__DIR__));
if (! file_exists('.env')) {
    copy('.env.example', '.env');
}
if (! file_exists('database/database.sqlite')) {
    touch('database/database.sqlite');
}
if (! preg_match('/^APP_KEY=.+$/m', file_get_contents('.env'))) {
    passthru(escapeshellarg(PHP_BINARY).' artisan key:generate', $status);
    exit($status);
}
