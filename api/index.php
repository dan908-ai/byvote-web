<?php

use App\Support\DemoDatabase;

/*
 * Entry point Vercel (runtime vercel-php). Filesystem serverless hanya bisa ditulis di /tmp,
 * jadi storage Laravel dan database demo SQLite dipindah ke sana.
 */

foreach (['/tmp/storage/framework/views', '/tmp/storage/framework/cache/data', '/tmp/storage/framework/sessions', '/tmp/storage/logs', '/tmp/storage/app'] as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

require __DIR__.'/../vendor/autoload.php';

if (($_ENV['DB_CONNECTION'] ?? getenv('DB_CONNECTION')) === 'sqlite') {
    DemoDatabase::prepare(
        __DIR__.'/../database/demo.sqlite',
        getenv('DB_DATABASE') ?: '/tmp/byvote.sqlite'
    );
}

require __DIR__.'/../public/index.php';
