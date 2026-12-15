<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Siapkan database Postgres (mis. Neon) tanpa perlu menjalankan artisan secara manual:
 * jalankan migrasi, lalu isi data + akun demo bila database masih kosong
 * atau bila BYVOTE_RESEED_KEY diganti. Dipanggil otomatis saat cold start di Vercel.
 */
#[Signature('byvote:ensure-db {--force-seed : Kosongkan lalu isi ulang data demo}')]
#[Description('Migrasi + seed data demo bila perlu (aman dijalankan berulang)')]
class EnsureDatabase extends Command
{
    private const LOCK = 7291001;

    public function handle(): int
    {
        $pg = DB::getDriverName() === 'pgsql';
        if ($pg) {
            // Cegah dua instance serverless menjalankan migrasi bersamaan.
            DB::select('SELECT pg_advisory_lock(?)', [self::LOCK]);
        }

        try {
            Artisan::call('migrate', ['--force' => true]);

            if (! Schema::hasTable('demo_meta')) {
                Schema::create('demo_meta', function ($t) {
                    $t->string('reseed_key')->nullable();
                    $t->unsignedBigInteger('seeded_at');
                });
            }

            $key = (string) config('byvote.reseed_key');
            $meta = DB::table('demo_meta')->first();
            $needsSeed = $this->option('force-seed') || User::count() === 0 || ($meta && $meta->reseed_key !== $key);

            if ($needsSeed) {
                Artisan::call('migrate:fresh', ['--force' => true, '--seed' => true]);
                Schema::create('demo_meta', function ($t) {
                    $t->string('reseed_key')->nullable();
                    $t->unsignedBigInteger('seeded_at');
                });
                DB::table('demo_meta')->insert(['reseed_key' => $key, 'seeded_at' => now()->timestamp]);
                $this->info('Data demo diisi ulang.');
            } elseif (! $meta) {
                DB::table('demo_meta')->insert(['reseed_key' => $key, 'seeded_at' => now()->timestamp]);
            }
        } finally {
            if ($pg) {
                DB::select('SELECT pg_advisory_unlock(?)', [self::LOCK]);
            }
        }

        $this->info('Database siap.');

        return self::SUCCESS;
    }
}
