<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

#[Signature('byvote:snapshot {path=database/demo.sqlite}')]
#[Description('Buat snapshot SQLite berisi skema + data demo untuk deploy serverless')]
class DemoSnapshot extends Command
{
    public function handle(): int
    {
        $path = base_path($this->argument('path'));
        @unlink($path);
        touch($path);

        Config::set('database.connections.snapshot', [
            'driver' => 'sqlite', 'database' => $path, 'prefix' => '', 'foreign_key_constraints' => true,
        ]);
        Config::set('database.default', 'snapshot');
        DB::purge('snapshot');

        Artisan::call('migrate', ['--database' => 'snapshot', '--force' => true, '--seed' => true], $this->output);

        DB::connection('snapshot')->statement('CREATE TABLE demo_meta (seeded_at INTEGER NOT NULL)');
        DB::connection('snapshot')->table('demo_meta')->insert(['seeded_at' => now()->timestamp]);
        DB::connection('snapshot')->statement('VACUUM');

        $this->info('Snapshot dibuat: '.$path.' ('.round(filesize($path) / 1024).' KB)');

        return self::SUCCESS;
    }
}
