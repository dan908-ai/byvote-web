<?php

use App\Support\DemoDatabase;

/*
 * Entry point Vercel (runtime vercel-php) untuk backend API.
 * Filesystem serverless hanya bisa ditulis di /tmp, jadi storage Laravel dipindah ke sana.
 *
 * Database:
 * - Ada DATABASE_URL / DB_URL (mis. Neon Postgres): data permanen. Saat cold start pertama,
 *   migrasi + data demo dijalankan otomatis (byvote:ensure-db).
 * - Tidak ada: pakai snapshot SQLite demo di /tmp (data bisa hilang saat instance didaur ulang).
 */

foreach (['/tmp/storage/framework/views', '/tmp/storage/framework/cache/data', '/tmp/storage/framework/sessions', '/tmp/storage/logs', '/tmp/storage/app'] as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

require __DIR__.'/../vendor/autoload.php';

$env = fn (string $k) => $_ENV[$k] ?? getenv($k) ?: null;
$hasUrl = $env('DB_URL') || $env('DATABASE_URL');
$driver = $env('DB_CONNECTION') ?: ($hasUrl ? 'pgsql' : 'sqlite');

if ($driver === 'sqlite') {
    $target = $env('DB_DATABASE') ?: '/tmp/byvote.sqlite';
    putenv('DB_CONNECTION=sqlite');
    putenv('DB_DATABASE='.$target);
    $_ENV['DB_CONNECTION'] = 'sqlite';
    $_ENV['DB_DATABASE'] = $target;
    DemoDatabase::prepare(__DIR__.'/../database/demo.sqlite', $target);
} else {
    $flag = '/tmp/byvote-db-ready-'.md5((string) $env('BYVOTE_RESEED_KEY'));
    if (! is_file($flag)) {
        $app = require __DIR__.'/../bootstrap/app.php';
        $app->make(Illuminate\Contracts\Console\Kernel::class)->call('byvote:ensure-db');
        @touch($flag);
        unset($app);
    }
}

// Entry ini ada di /api, jadi Symfony akan menganggap /api sebagai base path dan
// memotongnya dari URL. Samakan dengan entry public/index.php agar /api/... tetap utuh.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/../public/index.php';

require __DIR__.'/../public/index.php';
